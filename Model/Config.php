<?php
declare(strict_types=1);

namespace OneShell\StockCheck\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads Stores > Configuration > OneShell > Stock Check.
 */
class Config
{
    private const PATH = 'oneshell_stockcheck/general/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'enabled', ScopeInterface::SCOPE_STORE)
            && $this->getAccountId() !== ''
            && $this->getSecretKey() !== '';
    }

    public function getAccountId(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::PATH . 'account_id', ScopeInterface::SCOPE_STORE));
    }

    public function getSecretKey(): string
    {
        $stored = (string) $this->scopeConfig->getValue(self::PATH . 'secret_key', ScopeInterface::SCOPE_STORE);
        return $stored === '' ? '' : trim((string) $this->encryptor->decrypt($stored));
    }

    public function getApiUrl(): string
    {
        $url = trim((string) $this->scopeConfig->getValue(self::PATH . 'api_url', ScopeInterface::SCOPE_STORE));
        return rtrim($url !== '' ? $url : 'https://api.oneshell.in', '/');
    }

    /** scheme://host[:port] of the API, used to trust messages from the popup iframe. */
    public function getApiOrigin(): string
    {
        $parts = parse_url($this->getApiUrl());
        $origin = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
        return isset($parts['port']) ? $origin . ':' . $parts['port'] : $origin;
    }

    public function getButtonLabel(): string
    {
        $label = trim((string) $this->scopeConfig->getValue(self::PATH . 'button_label', ScopeInterface::SCOPE_STORE));
        return $label !== '' ? $label : 'Check availability';
    }

    public function getLinkTtlSeconds(): int
    {
        $minutes = (int) $this->scopeConfig->getValue(self::PATH . 'link_ttl', ScopeInterface::SCOPE_STORE);
        return max(5, min(60, $minutes ?: 30)) * 60;
    }
}
