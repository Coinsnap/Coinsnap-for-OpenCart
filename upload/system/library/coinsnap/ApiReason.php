<?php
declare(strict_types=1);

namespace CoinsnapOpencart;

// The reason the payment server gave for refusing a request, as short plain text for the log and the admin page.
class ApiReason
{
    public const MAX_LENGTH = 200;

    // '' when the error carries no answer from the server (for example a connection error).
    public static function of(\Throwable $e): string
    {
        if (!$e instanceof \Coinsnap\Exception\RequestException) {
            return '';
        }
        $body = json_decode($e->getResponseBody(), true);
        $message = is_array($body) ? ($body['message'] ?? $body['error'] ?? '') : '';
        if (!is_string($message)) {
            return '';
        }
        // One line of text: no markup, no control characters.
        $message = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', strip_tags($message)));
        if (strlen($message) > self::MAX_LENGTH) {
            $message = substr($message, 0, self::MAX_LENGTH - 3) . '...';
        }
        return $message;
    }
}
