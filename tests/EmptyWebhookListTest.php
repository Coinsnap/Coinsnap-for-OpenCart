<?php
// Run from the repository root: php tests/EmptyWebhookListTest.php
// Coinsnap answers GET /stores/{id}/webhooks for a store without webhooks with
// HTTP 400 {"message":"No webhooks found."}. That is an empty list, so the first webhook can be
// registered; every other error answer must still be an error.
if (PHP_SAPI !== 'cli') {
    exit;
}
define('COINSNAP_SERVER_PATH', 'stores');
require __DIR__ . '/../upload/library/loader.php';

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

class FixedAnswerHttpClient implements \Coinsnap\Http\ClientInterface
{
    private $status;
    private $body;

    public function __construct(int $status, string $body)
    {
        $this->status = $status;
        $this->body = $body;
    }

    public function request(string $method, string $url, array $headers = [], string $body = ''): \Coinsnap\Http\ResponseInterface
    {
        return new \Coinsnap\Http\Response($this->status, $this->body, []);
    }
}

// The list, or the thrown error's HTTP status as a string.
function listWebhooks(int $status, string $body)
{
    $client = new \Coinsnap\Client\Webhook('https://app.coinsnap.io', 'key', new FixedAnswerHttpClient($status, $body));
    try {
        return $client->getWebhooks('store');
    } catch (\Throwable $e) {
        return 'threw ' . $e->getCode();
    }
}

check('400 "No webhooks found." is an empty list', listWebhooks(400, '{"message":"No webhooks found."}') === []);

$list = listWebhooks(200, '[{"id":"7","enabled":true,"url":"https://shop.example/hook","events":["New"]}]');
check('200 list is still parsed', is_array($list) && count($list) === 1 && $list[0]->getData()['id'] === '7');

check('401 is still an error', listWebhooks(401, '{"message":"Unauthorized"}') === 'threw 401');
check('403 is still an error', listWebhooks(403, '{"message":"Forbidden"}') === 'threw 403');
check('429 is still an error', listWebhooks(429, '{"message":"Too many requests"}') === 'threw 429');
check('500 is still an error', listWebhooks(500, '{"error":"An error occurred while trying to get webhooks."}') === 'threw 500');
check('another 400 is still an error', listWebhooks(400, '{"message":"Store ID is required."}') === 'threw 400');
check('400 without JSON is still an error', listWebhooks(400, 'No webhooks found.') === 'threw 400');
check('500 with the same message is still an error', listWebhooks(500, '{"message":"No webhooks found."}') === 'threw 500');

echo "EmptyWebhookListTest: $pass passed, $fail failed (PHP " . PHP_VERSION . ")\n";
exit($fail === 0 ? 0 : 1);
