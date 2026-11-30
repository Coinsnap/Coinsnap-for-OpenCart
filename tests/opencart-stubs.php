<?php
// Stand-ins for the OpenCart classes the two controllers touch, and a fake HTTP client in place of the library's
// cURL client. Included by the controller tests; no OpenCart installation, no network.
declare(strict_types=1);

namespace Coinsnap\Http {
    foreach (['ResponseInterface', 'ClientInterface', 'Response'] as $file) {
        require_once __DIR__ . '/../upload/library/Http/' . $file . '.php';
    }
    // Loaded before the library's autoloader could load the real one: every API call is answered and recorded here.
    class CurlClient implements ClientInterface
    {
        /** @var array<int, array{0:string,1:string,2:int,3:string}> method, URL pattern, status, body */
        public static array $routes = [];
        public static array $calls = [];
        public function setCurlOptions(array $options) {}
        public function request(string $method, string $url, array $headers = [], string $body = ''): ResponseInterface
        {
            self::$calls[] = [$method, $url, $body];
            foreach (self::$routes as [$m, $pattern, $status, $responseBody]) {
                if ($m === $method && preg_match($pattern, $url)) {
                    return new Response($status, $responseBody, []);
                }
            }
            return new Response(404, '{}', []);
        }
    }
}

namespace Opencart\System\Engine {
    // Every service ($this->config, $this->log, ...) is whatever the test put into $services; unknown ones do nothing.
    class Controller
    {
        public array $services = [];
        public function __get($name) { return $this->services[$name] ?? ($this->services[$name] = new \Quiet()); }
    }
}

namespace {
    error_reporting(E_ALL & ~E_DEPRECATED);
    class Quiet
    {
        public array $data = [];
        public function __call($name, $args) { return null; }
        public function __get($name) { return null; }
    }
    class FakeConfig
    {
        public function __construct(public array $values) {}
        public function get($key) { return $this->values[$key] ?? null; }
    }
    class FakeLog
    {
        public array $lines = [];
        public function write($line) { $this->lines[] = (string) $line; }
    }
    class FakeLanguage
    {
        public function __construct(private array $texts = []) {}
        public function load($route) {}
        public function get($key) { return $this->texts[$key] ?? $key; }
    }
    class FakeResponse
    {
        public string $output = '';
        public string $redirect = '';
        public function addHeader($header) {}
        public function setOutput($output) { $this->output = (string) $output; }
        public function redirect($url) { $this->redirect = (string) $url; }
    }

    // DIR_EXTENSION . 'coinsnap/' must be the repository's upload/ folder.
    $extensions = sys_get_temp_dir() . '/coinsnap-oc-test-' . getmypid();
    @mkdir($extensions);
    @symlink(dirname(__DIR__) . '/upload', $extensions . '/coinsnap');
    register_shutdown_function(function () use ($extensions) { @unlink($extensions . '/coinsnap'); @rmdir($extensions); });
    define('DIR_EXTENSION', $extensions . '/');
    define('HTTP_SERVER', 'https://shop.example/');
    define('HTTP_CATALOG', 'https://shop.example/');
    define('VERSION', '4.0.2.3');
    // Not the real API host: every call of the extension must go where this constant says.
    define('COINSNAP_SERVER_URL', 'https://api.coinsnap.test');

    $pass = 0;
    $fail = 0;
    function check(string $name, bool $ok, $detail = null): void
    {
        global $pass, $fail;
        $ok ? $pass++ : $fail++;
        if (!$ok) {
            echo "FAIL: $name" . ($detail === null ? '' : ' -- got ' . json_encode($detail)) . "\n";
        }
    }
}
