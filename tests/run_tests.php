<?php
declare(strict_types=1);

/**
 * Lightweight smoke test suite (no external dependencies required).
 * Run: php tests/run_tests.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('CLI only.');
}

require_once __DIR__ . '/../functions/dbconn.php';
require_once __DIR__ . '/../functions/csrf.php';
require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/../process/operations/scan_service.php';

use InOut\Koha\MysqlPatronProvider;

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "Running In Out Management System tests...\n\n";

$today = date('Y-m-d');
$provider = new MysqlPatronProvider($koha);

// 1. Valid patron lookup
$p1 = $provider->findActiveByCard('USN001', $today);
assertTrue($p1 !== null && str_contains($p1->fullName, 'Aarav Sharma'), 'Valid patron USN001 fetched via single-JOIN');

// 2. Apostrophe patron name (SQL safety)
$p3 = $provider->findActiveByCard('USN003', $today);
assertTrue($p3 !== null && str_contains($p3->fullName, "O'Brien"), "Apostrophe patron name (O'Brien) handled safely");

// 3. Expiring soon warning
$p5 = $provider->findActiveByCard('USN005', $today);
assertTrue($p5 !== null && str_contains((string)$p5->getWarning($today), 'expires in'), 'Expiring-soon warning triggered for USN005');

// 4. Restricted / debarred warning
$p6 = $provider->findActiveByCard('USN006', $today);
assertTrue($p6 !== null && str_contains((string)$p6->getWarning($today), 'restricted'), 'Restricted warning triggered for USN006');

// 5. Expired patron rejected
$p7 = $provider->findActiveByCard('USN007', $today);
assertTrue($p7 === null, 'Expired patron USN007 rejected');

// 6. Full scan lifecycle with isolated test cleanup
$testCard = 'USN001';
$testLoc  = 'Main Library';
$conn->query("DELETE FROM `tmp2` WHERE `usn` = 'USN001'");
$conn->query("DELETE FROM `inout` WHERE `cardnumber` = 'USN001' AND `date` = '{$today}' AND `status` = 'IN'");

$inScan = process_barcode_scan($conn, $koha, $testCard, $testLoc, $testLoc, '20:30:00');
assertTrue($inScan['msg'] === '1' && $inScan['d_status'] === 'IN', 'Barcode scan checks patron IN');

$coolScan = process_barcode_scan($conn, $koha, $testCard, $testLoc, $testLoc, '20:30:00');
assertTrue($coolScan['msg'] === '2', 'Immediate repeat scan triggers 10s cooldown');

// Clear cooldown to test checkout
$conn->query("DELETE FROM `tmp2` WHERE `usn` = 'USN001'");
$outScan = process_barcode_scan($conn, $koha, $testCard, $testLoc, $testLoc, '20:30:00');
assertTrue($outScan['msg'] === '4' && $outScan['d_status'] === 'OUT', 'Subsequent scan checks patron OUT with duration');

// Cleanup test rows
$conn->query("DELETE FROM `tmp2` WHERE `usn` = 'USN001'");
$conn->query("DELETE FROM `inout` WHERE `cardnumber` = 'USN001' AND `date` = '{$today}' AND `sl` > 10");

// 7. Invalid card scan
$badScan = process_barcode_scan($conn, $koha, 'NONEXISTENT999', $testLoc, $testLoc, '20:30:00');
assertTrue($badScan['msg'] === '3', 'Invalid card returns msg=3');

// 8. CSRF token check
$tok = csrf_token();
$_POST['csrf_token'] = $tok;
assertTrue(strlen($tok) === 64 && csrf_verify(), 'CSRF token generates and verifies cleanly');

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
