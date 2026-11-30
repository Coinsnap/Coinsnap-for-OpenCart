<?php
// Run from the repository root: php tests/PaymentNeedsWebhookTest.php
// The storefront starts a payment only when the webhook of the configured provider and store is stored: without it
// the shop is never told that the invoice was paid and the order is never placed. Stored state only, no API call.
// Also: every API call goes to COINSNAP_SERVER_URL, and a Coinsnap payment makes no call to the rates service.
require __DIR__ . '/opencart-stubs.php';
require __DIR__ . '/../upload/catalog/controller/payment/coinsnap.php';

use Coinsnap\Http\CurlClient;
use Opencart\Catalog\Controller\Extension\Coinsnap\Payment\Coinsnap;

function pay(array $settings): array
{
    CurlClient::$calls = [];
    CurlClient::$routes = [
        ['POST', '#/invoices$#', 200, '{"id":"INV-1","checkoutLink":"https://pay.example/i/INV-1"}'],
        ['GET', '#coingecko#', 429, '{}'],
    ];
    $c = new Coinsnap();
    $c->services = [
        'config' => new FakeConfig($settings + ['payment_coinsnap_provider' => 'coinsnap', 'payment_coinsnap_store_id' => 'STORE-1', 'payment_coinsnap_api_key' => 'cs-key-1234']),
        'log' => new FakeLog(), 'response' => new FakeResponse(), 'language' => new FakeLanguage(),
        'session' => (function () { $s = new Quiet(); $s->data = ['order_id' => 7]; return $s; })(),
        'model_checkout_order' => new class { public function getOrder($id) { return ['order_id' => 7, 'payment_method' => ['code' => 'coinsnap.coinsnap'],
            'total' => 25.0, 'currency_code' => 'EUR', 'currency_value' => 1.0, 'email' => 'buyer@example.org', 'payment_firstname' => 'Ann', 'payment_lastname' => 'Buyer']; }
            public function getProducts($id) { return []; } public function getTotals($id) { return []; } },
        'currency' => new class { public function format($number, $code, $value, $format) { return $number; } },
        'cart' => new Quiet(),
    ];
    $c->doPayment();
    return ['output' => $c->response->output, 'redirect' => $c->response->redirect, 'calls' => CurlClient::$calls, 'log' => implode("\n", $c->log->lines)];
}
$stored = fn (array $w) => ['payment_coinsnap_webhook' => json_encode($w + ['id' => 'wh1', 'secret' => 'whsec', 'url' => 'https://shop.example/x'])];

$r = pay([]);
check('no stored webhook: the buyer gets the generic text', $r['output'] === 'The payment could not be started. Please try again later.' && $r['redirect'] === '', $r);
check('no stored webhook: no invoice and no other API call', $r['calls'] === [], $r['calls']);
check('no stored webhook: the log says why', strpos($r['log'], 'the webhook is not connected') !== false, $r['log']);

$r = pay($stored(['provider' => 'coinsnap', 'store_id' => 'OTHER-STORE']));
check('webhook of another store: refused, no API call', $r['redirect'] === '' && $r['calls'] === [], $r);
$r = pay($stored(['provider' => 'btcpay', 'store_id' => 'STORE-1']));
check('webhook of the other provider: refused, no API call', $r['redirect'] === '' && $r['calls'] === [], $r);
$r = pay(['payment_coinsnap_webhook' => json_encode(['id' => 'wh1', 'secret' => '', 'provider' => 'coinsnap', 'store_id' => 'STORE-1'])]);
check('stored webhook without a secret: refused', $r['redirect'] === '' && $r['calls'] === [], $r);

$r = pay($stored(['provider' => 'coinsnap', 'store_id' => 'STORE-1']));
check('webhook of this provider and store: the payment starts', $r['redirect'] === 'https://pay.example/i/INV-1', $r);
$r = pay($stored([]));
check('webhook stored before 1.3.0 (no provider or store): the payment still starts', $r['redirect'] === 'https://pay.example/i/INV-1', $r);

$hosts = array_unique(array_map(fn ($c) => parse_url($c[1], PHP_URL_HOST), $r['calls']));
check('every API call goes to COINSNAP_SERVER_URL', $hosts === ['api.coinsnap.test'], $hosts);
check('a Coinsnap payment makes no call to the rates service', !preg_grep('/coingecko/', array_column($r['calls'], 1)), array_column($r['calls'], 1));

echo "$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
