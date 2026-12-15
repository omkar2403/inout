<?php
/**
 * Core barcode check-in / check-out service using prepared statements.
 */
function process_barcode_scan(
    mysqli $conn,
    mysqli $koha,
    string $rawCard,
    string $loc,
    string $locname,
    string $libtime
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

    // Fetch patron data from Koha
    $stmt = $koha->prepare("
        SELECT
            TRIM(CONCAT_WS(' ', COALESCE(title, ''), COALESCE(firstname, ''), COALESCE(surname, ''))) AS fullname,
            borrowernumber,
            COALESCE(sex, '') AS sex,
            COALESCE(categorycode, '') AS categorycode,
            COALESCE(branchcode, '') AS branchcode,
            COALESCE(sort1, '') AS sort1,
            COALESCE(sort2, '') AS sort2,
            COALESCE(mobile, '') AS mobile,
            COALESCE(email, '') AS email,
            dateexpiry,
            debarred
        FROM borrowers
        WHERE cardnumber = ? AND dateexpiry > ?
        LIMIT 1
    ");
    $stmt->bind_param("ss", $usn, $date);
    $stmt->execute();
    $patron = $stmt->get_result()->fetch_assoc();

    if (!$patron) {
        $resultData['msg'] = '3';
        return $resultData;
    }

    // Optional patron status warnings (restricted or expiring within 7 days)
    if (!empty($patron['debarred'])) {
        $resultData['warning'] = 'Patron account is currently restricted in Koha.';
    } elseif (!empty($patron['dateexpiry'])) {
        $daysLeft = (int)((strtotime($patron['dateexpiry']) - strtotime($date)) / 86400);
        if ($daysLeft >= 0 && $daysLeft <= 7) {
            $resultData['warning'] = "Membership expires in {$daysLeft} day(s).";
        }
    }

    // Fetch patron image
    $imgData = null;
    $imgStmt = $koha->prepare("SELECT imagefile FROM patronimage WHERE borrowernumber = ? LIMIT 1");
    $borrowerNum = (int)$patron['borrowernumber'];
    $imgStmt->bind_param("i", $borrowerNum);
    $imgStmt->execute();
    $imgRow = $imgStmt->get_result()->fetch_row();
    if ($imgRow) {
        $imgData = $imgRow[0];
    }

    // Fetch category description
    $catDesc = '';
    if ($patron['categorycode'] !== '') {
        $catStmt = $koha->prepare("SELECT description FROM categories WHERE categorycode = ? LIMIT 1");
        $catStmt->bind_param("s", $patron['categorycode']);
        $catStmt->execute();
        $catRow = $catStmt->get_result()->fetch_row();
        if ($catRow) {
            $catDesc = (string)$catRow[0];
        }
    }

    // Fetch branch name
    $branchName = '';
    if ($patron['branchcode'] !== '') {
        $brStmt = $koha->prepare("SELECT branchname FROM branches WHERE branchcode = ? LIMIT 1");
        $brStmt->bind_param("s", $patron['branchcode']);
        $brStmt->execute();
        $brRow = $brStmt->get_result()->fetch_row();
        if ($brRow) {
            $branchName = (string)$brRow[0];
        }
    }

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
            // Auto-transfer to new location
            $newSl = getsl($conn, 'sl', 'inout');
            $status = 'IN';
            $insStmt = $conn->prepare("
                INSERT INTO `inout`
                    (`sl`, `cardnumber`, `name`, `gender`, `date`, `entry`, `exit`, `status`, `loc`, `cc`, `branch`, `sort1`, `sort2`, `email`, `mob`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insStmt->bind_param(
                "issssssssssssss",
                $newSl,
                $usn,
                $patron['fullname'],
                $patron['sex'],
                $date,
                $time,
                $libtime,
                $status,
                $loc,
                $catDesc,
                $branchName,
                $patron['sort1'],
                $patron['sort2'],
                $patron['email'],
                $patron['mobile']
            );
            $insStmt->execute();

            $resultData['e_name']   = $patron['fullname'];
            $resultData['d_status'] = 'IN';
            $resultData['msg']      = '1';
            $resultData['e_img']    = $imgData;
            $resultData['date']     = $date;
            $resultData['time1']    = $time1;
        } else {
            // Normal checkout at same location
            $durStmt = $conn->prepare("SELECT SUBTIME(`exit`, `entry`) FROM `inout` WHERE `sl` = ?");
            $durStmt->bind_param("i", $activeSl);
            $durStmt->execute();
            $durRow = $durStmt->get_result()->fetch_row();

            $resultData['e_name']   = $patron['fullname'];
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

        $newSl = getsl($conn, 'sl', 'inout');
        $status = 'IN';
        $insStmt = $conn->prepare("
            INSERT INTO `inout`
                (`sl`, `cardnumber`, `name`, `gender`, `date`, `entry`, `exit`, `status`, `loc`, `cc`, `branch`, `sort1`, `sort2`, `email`, `mob`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insStmt->bind_param(
            "issssssssssssss",
            $newSl,
            $usn,
            $patron['fullname'],
            $patron['sex'],
            $date,
            $time,
            $libtime,
            $status,
            $loc,
            $catDesc,
            $branchName,
            $patron['sort1'],
            $patron['sort2'],
            $patron['email'],
            $patron['mobile']
        );
        $insStmt->execute();

        $tmpIns = $conn->prepare("INSERT INTO `tmp2` (`usn`, `time`) VALUES (?, CURRENT_TIMESTAMP)");
        $tmpIns->bind_param("s", $usn);
        $tmpIns->execute();

        $resultData['e_name']   = $patron['fullname'];
        $resultData['d_status'] = 'IN';
        $resultData['msg']      = '1';
        $resultData['e_img']    = $imgData;
        $resultData['date']     = $date;
        $resultData['time1']    = $time1;
    }

    return $resultData;
}
