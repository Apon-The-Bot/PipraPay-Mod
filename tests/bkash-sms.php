<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
define('PipraPay_INIT', true);
require __DIR__ . '/../pp-content/pp-include/pp-functions.php';

$tail = ' Fee Tk 1.50. Balance Tk 5,000.00. TrxID TEST123456 at 15/12/2026 11:53';
$prefix = 'You have received payment ';
$cases = [
    ['Tk 1,000.00 from 010****0000.', '010****0000'],
    ['Tk 1,000.00 .', '--'],
    ['Tk 1,000.00. Ref .', '--'],
    ['of Tk 1,000.00.', '--'],
    ['of Tk 1,000.00. Ref Order12.', '--'],
    ['of Tk 1,000.00. Ref .', '--'],
];
foreach ($cases as [$body, $sender]) {
    $sms = MFSMessageVerified('bkash', $prefix . $body . $tail);
    foreach (['type'=>'Merchant', 'amount'=>'1000.00', 'fee'=>'1.50', 'balance'=>'5000.00',
              'sender'=>$sender, 'trxid'=>'TEST123456', 'datetime'=>'15/12/2026 11:53'] as $field=>$expected) {
        if (($sms[$field] ?? null) !== $expected) throw new RuntimeException("$body failed: $field");
    }
}
$named = 'You have received Tk 1,000.00 from Test Traders_01800000000 01800000000. Ref .' . $tail;
$parsed = MFSMessageVerified('bkash', $named);
foreach (['type'=>'Merchant', 'amount'=>'1000.00', 'fee'=>'1.50', 'balance'=>'5000.00',
          'sender'=>'01800000000', 'trxid'=>'TEST123456', 'datetime'=>'15/12/2026 11:53'] as $field=>$expected) {
    if (($parsed[$field] ?? null) !== $expected) throw new RuntimeException("Named sender failed: $field");
}
if (MFSMessageVerified('bkash', 'You have received Tk 1,000.00 from 01800000000.' . $tail)['sender'] !== '01800000000') {
    throw new RuntimeException('Legacy bKash sender changed');
}
if (MFSMessageVerified('nagad', $named) !== false) throw new RuntimeException('Wrong provider for named sender');

$good = $prefix . 'of Tk 1,000.00.' . $tail;
foreach ([
    str_replace('_01800000000 ', '_01700000000 ', $named),
    str_replace('_01800000000 ', '_', $named),
    str_replace('01800000000', '123', $named),
    str_replace('received Tk', 'sent Tk', $named),
    str_replace('TEST123456', '', $named),
    str_replace('1,000.00', '0.00', $named),
    'Payment Reversal: ' . $named,
    $named . ' reversed',
    'Payment of Tk 1,000.00 is successful.' . $tail,
    'Payment Reversal of Tk 1,000.00 is successful. Balance Tk 0.00. TrxID TEST123456 at 15/12/2026 11:53',
    str_replace('TEST123456','TEST12345',$good),
    str_replace('TEST123456','TEST1234567',$good),
    'You have received Tk 1,000.00.' . $tail,
    'Cancelled: ' . $good,
    $good . ' reversed',
    str_replace('1,000.00','1,00.00',$good),
    str_replace('1,000.00','0.00',$good),
    str_replace('TEST123456','',$good),
    str_replace(' Fee Tk 1.50.', '', $good),
    str_replace('Balance Tk 5,000.00.', '', $good),
] as $bad) {
    if (MFSMessageVerified('bkash', $bad) !== false) throw new RuntimeException("Unexpected match: $bad");
}
if (MFSMessageVerified('nagad', $good) !== false) throw new RuntimeException('Wrong provider');
echo "bKash SMS cases passed\n";
