<?php
declare(strict_types=1);

namespace CoinsnapOpencart;

// What the stored webhook setting says about the configured provider and store. Stored state only, no API call.
class WebhookState
{
    // The secret of the webhook registered for this provider and store; '' when there is none.
    public static function secret($stored, string $provider, string $storeId): string
    {
        $webhook = is_array($stored) ? $stored : json_decode((string) $stored, true);
        if (!is_array($webhook) || !is_string($webhook['secret'] ?? null)) {
            return '';
        }
        // Webhooks saved before 1.3.0 carry no provider or store; they keep working until the settings are saved again.
        if (isset($webhook['provider']) || isset($webhook['store_id'])) {
            if (($webhook['provider'] ?? '') !== $provider || (string) ($webhook['store_id'] ?? '') !== $storeId) {
                return '';
            }
        }
        return $webhook['secret'];
    }

    // Without a connected webhook the shop is never told about a payment, so none may start.
    public static function connected($stored, string $provider, string $storeId): bool
    {
        return self::secret($stored, $provider, $storeId) !== '';
    }
}
