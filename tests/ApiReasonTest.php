<?php
// Run from the repository root: php tests/ApiReasonTest.php
// The admin page shows the merchant why the payment server refused the webhook, as short plain text.
if (PHP_SAPI !== 'cli') {
    exit;
}
define('COINSNAP_SERVER_PATH', 'stores');
require __DIR__ . '/../upload/library/loader.php';
require __DIR__ . '/../upload/system/library/coinsnap/ApiReason.php';

use CoinsnapOpencart\ApiReason;

$pass = 0;
$fail = 0;
function check($name, $cond)
{
    global $pass, $fail;
    if ($cond) {
        ++$pass;
    } else {
        ++$fail;
        echo "FAIL: $name\n";
    }
}
function refusal(int $status, string $body): \Throwable
{
    return new \Coinsnap\Exception\RequestException('POST', 'https://app.coinsnap.io/api/v1/stores/s/webhooks', $status, $body);
}

check('message of a 400', ApiReason::of(refusal(400, '{"message":"Webhook URL must be a valid HTTPS URL"}')) === 'Webhook URL must be a valid HTTPS URL');
check('message of a 403', ApiReason::of(refusal(403, '{"message":"This store has reached its webhook limit. Please contact support to raise it."}')) === 'This store has reached its webhook limit. Please contact support to raise it.');
check('error field of a 500', ApiReason::of(refusal(500, '{"error":"An error occurred while trying to get webhooks."}')) === 'An error occurred while trying to get webhooks.');
check('no JSON gives no reason', ApiReason::of(refusal(502, '<html>Bad gateway</html>')) === '');
check('non-string message gives no reason', ApiReason::of(refusal(400, '{"message":{"a":1}}')) === '');
check('connection error gives no reason', ApiReason::of(new \Coinsnap\Exception\ConnectException('timeout', 28)) === '');
check('other errors give no reason', ApiReason::of(new \TypeError('x')) === '');

$long = ApiReason::of(refusal(400, json_encode(['message' => str_repeat('a', 500)])));
check('capped at 200 characters', strlen($long) === 200 && substr($long, -3) === '...');

$markup = ApiReason::of(refusal(400, json_encode(['message' => "<script>alert(1)</script>Bad\r\nURL"])));
check('markup and line breaks removed', $markup === 'alert(1)Bad URL');

echo "ApiReasonTest: $pass passed, $fail failed (PHP " . PHP_VERSION . ")\n";
exit($fail === 0 ? 0 : 1);
