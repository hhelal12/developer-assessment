<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const PATH = 'supplier_products/api/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'enabled', ScopeInterface::SCOPE_STORE);
    }

    public function getUrl(): string
    {
        return $this->getValue('url');
    }

    public function getToken(): string
    {
        return $this->getValue('token');
    }

    public function getPrivateKey(): string
    {
        return $this->getValue('private_key');
    }

    private function getValue(string $field): string
    {
        return trim((string) $this->scopeConfig->getValue(self::PATH . $field, ScopeInterface::SCOPE_STORE));
    }
}