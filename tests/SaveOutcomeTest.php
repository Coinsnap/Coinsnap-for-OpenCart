<?php
// Run from the repository root: php tests/SaveOutcomeTest.php
// Saving the settings ends with one clear outcome. When the webhook is not connected the merchant gets no success
// message next to the error, but "saved, but the webhook is not connected: <the server's reason>; payments are
// refused until it is", and the stored webhook no longer counts as connected.
require __DIR__ . '/opencart-stubs.php';
require __DIR__ . '/../upload/admin/controller/payment/coinsnap.php';
require_once __DIR__ . '/../upload/system/library/coinsnap/WebhookState.php';

use Coinsnap\Http\CurlClient;
use CoinsnapOpencart\WebhookState;
use Opencart\Admin\Controller\Extension\Coinsnap\Payment\Coinsnap;

class FakeSettings
{
    public array $values = ['config_currency' => 'EUR'];
    public function getValue($key) { return $this->values[$key] ?? null; }
    public function editSetting($code, array $data) { foreach ($data as $k => $v) { $this->values[$k] = $v; } }
    public function editValue($code, $key, $value) { $this->values[$key] = $value; }
}
function save(array $routes, ?string $storedWebhook = null): array
{
    CurlClient::$calls = [];
    CurlClient::$routes = $routes;
    $settings = new FakeSettings();
    if ($storedWebhook !== null) {
        $settings->values['payment_coinsnap_webhook'] = $storedWebhook;
    }
    $request = new Quiet();
    $c = new Coinsnap();
    $c->services = [
        'request' => (object) ['server' => ['REQUEST_METHOD' => 'POST'], 'post' => ['payment_coinsnap_method_name' => 'Bitcoin', 'payment_coinsnap_provider' => 'coinsnap',
            'payment_coinsnap_store_id' => 'STORE-1', 'payment_coinsnap_api_key' => 'cs-key-1234', 'payment_coinsnap_btcpay_server_url' => '',
            'payment_coinsnap_btcpay_store_id' => '', 'payment_coinsnap_btcpay_api_key' => '']],
        'user' => new class { public function hasPermission($a, $b) { return true; } },
        'config' => new FakeConfig(['payment_coinsnap_webhook' => $storedWebhook]),
        'model_setting_setting' => $settings, 'log' => new FakeLog(), 'response' => new FakeResponse(),
        'language' => new FakeLanguage(['text_success' => 'Coinsnap configuration is saved.',
            'text_saved_not_connected' => 'The settings are saved, but the webhook is not connected%s Payments are refused until it is connected. Save again to retry.',
            'text_saved_not_checked' => 'The settings are saved, but the webhook could not be checked%s Save again to retry.']),
    ];
    $c->save();
    return ['json' => json_decode($c->response->output, true), 'stored' => (string) $settings->getValue('payment_coinsnap_webhook'),
        'connected' => WebhookState::connected($settings->getValue('payment_coinsnap_webhook'), 'coinsnap', 'STORE-1'), 'log' => implode("\n", $c->log->lines)];
}
$emptyList = ['GET', '#/webhooks$#', 400, '{"message":"No webhooks found."}'];
$created = ['POST', '#/webhooks$#', 200, '{"id":"wh-new","secret":"fresh-secret","url":"https://shop.example/index.php?route=extension/coinsnap/payment/coinsnap.webhook"}'];

$r = save([$emptyList, $created]);
check('webhook registered: one success message, no error', isset($r['json']['success']) && !isset($r['json']['error']) && $r['connected'], $r);

$r = save([$emptyList, ['POST', '#/webhooks$#', 403, '{"message":"This store has reached its webhook limit. Please contact support to raise it."}']]);
check('webhook refused: no success message', !isset($r['json']['success']), $r['json']);
check('webhook refused: "saved, but not connected", the reason, and that payments are refused',
    ($r['json']['error'] ?? '') === 'The settings are saved, but the webhook is not connected: This store has reached its webhook limit. Please contact support to raise it. Payments are refused until it is connected. Save again to retry.', $r['json']);
check('webhook refused: not connected', !$r['connected']);

$old = json_encode(['id' => 'old', 'secret' => 'old-secret', 'url' => 'u']);
$r = save([$emptyList, ['POST', '#/webhooks$#', 400, '{"message":"<b>Webhook URL</b> must be a valid HTTPS URL"}']], $old);
check('webhook refused: a webhook record the server no longer has does not count as connected', !$r['connected'] && strpos($r['stored'], 'old-secret') === false, $r['stored']);
check('webhook refused: the reason is plain text', strpos($r['json']['error'] ?? '<', '<') === false && strpos($r['json']['error'], 'Webhook URL must be a valid HTTPS URL') !== false, $r['json']);

$mine = json_encode(['id' => 'wh1', 'secret' => 'whsec', 'url' => 'u', 'provider' => 'coinsnap', 'store_id' => 'STORE-1']);
$r = save([['GET', '#/webhooks$#', 500, '{"error":"An error occurred while trying to get webhooks."}']], $mine);
check('webhook check failed (server error): no success message, the stored webhook stays', !isset($r['json']['success']) && $r['connected']
    && strpos($r['json']['error'] ?? '', 'the webhook could not be checked') !== false, $r['json']);
$r = save([['GET', '#/webhooks$#', 500, '{}']]);
check('webhook check failed and none stored: "not connected"', !isset($r['json']['success']) && strpos($r['json']['error'] ?? '', 'the webhook is not connected') !== false, $r['json']);

echo "$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
