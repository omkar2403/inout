<?php
require_once __DIR__ . '/../../src/autoload.php';

use InOut\Koha\MysqlPatronProvider;
use InOut\Koha\PatronProviderInterface;

/**
 * Core barcode check-in / check-out service using PatronProviderInterface,
 * prepared statements, and AUTO_INCREMENT primary keys.
 */
function process_barcode_scan(
    mysqli $conn,
    mysqli $koha,
    string $rawCard,
    string $loc,
    string $locname,
    string $libtime,
    ?PatronProviderInterface $provider = null
): array {
    $usn   = strtoupper(trim($rawCard));
    $date  = date('Y-m-d');
    $time  = date('H:i:s');
    $time1 = date('g:i A', strtotime($time));

    // Purge cooldown rows older than 10 seconds
    $conn->query("DELETE FROM `tmp2` WHERE `time` < DATE_SUB(NOW(), INTERVAL 10 SECOND)");

    $resultData = [
        'usn'      => $usn,
        'e_name'   => null,
        'd_status' => null,
        'e_img'    => null,
        'msg'      => null,
        'date'     => null,
        'time'     => $time,
        'time1'    => '-',
        'otime'    => ['00:00:00'],
        'warning'  => null,
    ];

    if ($usn === '') {
        return $resultData;
    }

    $patronProvider = $provider ?? new MysqlPatronProvider($koha);
    $patron = $patronProvider->findActiveByCard($usn, $date);

    if (!$patron) {
        $resultData['msg'] = '3';
        return $resultData;
    }

    $resultData['warning'] = $patron->getWarning($date);
    $imgData    = $patron->imageData;
    $catDesc    = $patron->categoryDesc;
    $branchName = $patron->branchName;
    $fullName   = $patron->fullName;
    $sex        = $patron->sex;
    $sort1      = $patron->sort1;
    $sort2      = $patron->sort2;
    $email      = $patron->email;
    $mobile     = $patron->mobile;

    // Check cooldown table
    $coolStmt = $conn->prepare("SELECT `usn` FROM `tmp2` WHERE `usn` = ? LIMIT 1");
    $coolStmt->bind_param("s", $usn);
    $coolStmt->execute();
    $inCooldown = $coolStmt->get_result()->num_rows > 0;

    // Check if patron has an active IN record today
    $inStmt = $conn->prepare("SELECT `sl`, `loc` FROM `inout` WHERE `cardnumber` = ? AND `date` = ? AND `status` = 'IN' ORDER BY `sl` DESC LIMIT 1");
    $inStmt->bind_param("ss", $usn, $date);
    $inStmt->execute();
    $activeRow = $inStmt->get_result()->fetch_assoc();

    if ($activeRow) {
        if ($inCooldown) {
            $resultData['msg'] = '2';
            return $resultData;
        }

        // Close existing session
        $updStmt = $conn->prepare("UPDATE `inout` SET `exit` = ?, `status` = 'OUT' WHERE `sl` = ?");
        $activeSl = (int)$activeRow['sl'];
        $updStmt->bind_param("si", $time, $activeSl);
        $updStmt->execute();

        if ($activeRow['loc'] !== $locname && $activeRow['loc'] !== $loc) {
            $status = 'IN';
            $insStmt = $conn->prepare("
                INSERT INTO `inout`
                    (`cardnumber`, `name`, `gender`, `date`, `entry`, `exit`, `status`, `loc`, `cc`, `branch`, `sort1`, `sort2`, `email`, `mob`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insStmt->bind_param("ssssssssssssss", $usn, $fullName, $sex, $date, $time, $libtime, $status, $loc, $catDesc, $branchName, $sort1, $sort2, $email, $mobile);
            $insStmt->execute();

            $resultData['e_name']   = $fullName;
            $resultData['d_status'] = 'IN';
            $resultData['msg']      = '1';
            $resultData['e_img']    = $imgData;
            $resultData['date']     = $date;
            $resultData['time1']    = $time1;
        } else {
            $durStmt = $conn->prepare("SELECT SUBTIME(`exit`, `entry`) FROM `inout` WHERE `sl` = ?");
            $durStmt->bind_param("i", $activeSl);
            $durStmt->execute();
            $durRow = $durStmt->get_result()->fetch_row();

            $resultData['e_name']   = $fullName;
            $resultData['d_status'] = 'OUT';
            $resultData['msg']      = '4';
            $resultData['e_img']    = $imgData;
            $resultData['date']     = $date;
            $resultData['time1']    = $time1;
            $resultData['otime']    = [$durRow[0] ?? '00:00:00'];
        }

        $tmpIns = $conn->prepare("INSERT INTO `tmp2` (`usn`, `time`) VALUES (?, CURRENT_TIMESTAMP)");
        $tmpIns->bind_param("s", $usn);
        $tmpIns->execute();
    } else {
        if ($inCooldown) {
            $resultData['msg'] = '5';
            return $resultData;
        }

        $status = 'IN';
        $insStmt = $conn->prepare("
            INSERT INTO `inout`
                (`cardnumber`, `name`, `gender`, `date`, `entry`, `exit`, `status`, `loc`, `cc`, `branch`, `sort1`, `sort2`, `email`, `mob`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insStmt->bind_param("ssssssssssssss", $usn, $fullName, $sex, $date, $time, $libtime, $status, $loc, $catDesc, $branchName, $sort1, $sort2, $email, $mobile);
        $insStmt->execute();

        $tmpIns = $conn->prepare("INSERT INTO `tmp2` (`usn`, `time`) VALUES (?, CURRENT_TIMESTAMP)");
        $tmpIns->bind_param("s", $usn);
        $tmpIns->execute();

        $resultData['e_name']   = $fullName;
        $resultData['d_status'] = 'IN';
        $resultData['msg']      = '1';
        $resultData['e_img']    = $imgData;
        $resultData['date']     = $date;
        $resultData['time1']    = $time1;
    }

    return $resultData;
}
