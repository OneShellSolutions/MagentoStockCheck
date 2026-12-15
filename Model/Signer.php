<?php
declare(strict_types=1);

namespace OneShell\StockCheck\Model;

/**
 * Signs popup links with HMAC-SHA256 so the secret key never leaves this server.
 *
 * Signed text: "{account}\n{sku}\n{expires}" (expires = unix seconds).
 * Must stay in step with OneShell's server (VendorIntegrationService StockCheckSigner).
 */
class Signer
{
    /** OneShell rejects links that live longer than this. */
    public const MAX_TTL_SECONDS = 3600;

    public function sign(string $secret, string $account, string $sku, int $expires): string
    {
        return hash_hmac('sha256', $account . "\n" . $sku . "\n" . $expires, $secret);
    }

    /**
     * Full popup URL for one product.
     */
    public function popupUrl(
        string $apiUrl,
        string $secret,
        string $account,
        string $sku,
        int $ttlSeconds,
        string $productName = '',
        ?int $now = null
    ): string {
        $ttl = max(60, min(self::MAX_TTL_SECONDS, $ttlSeconds));
        $expires = ($now ?? time()) + $ttl;
        $query = [
            'account' => $account,
            'sku' => $sku,
            'expires' => $expires,
            'sig' => $this->sign($secret, $account, $sku, $expires),
        ];
        if ($productName !== '') {
            $query['name'] = mb_substr($productName, 0, 120);
        }
        return rtrim($apiUrl, '/') . '/v1/vendor/stockcheck/popup?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
