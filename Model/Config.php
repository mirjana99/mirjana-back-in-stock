<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH_ENABLED = 'catalog/back_in_stock/enabled';
    private const XML_PATH_ALLOW_GUESTS = 'catalog/back_in_stock/allow_guests';
    private const XML_PATH_GUEST_RATE_LIMIT = 'catalog/back_in_stock/guest_rate_limit';
    private const XML_PATH_MAX_PER_EMAIL = 'catalog/back_in_stock/max_per_email';
    private const XML_PATH_CLEANUP_DAYS = 'catalog/back_in_stock/cleanup_days';
    private const XML_PATH_PENDING_LIFETIME_DAYS = 'catalog/back_in_stock/pending_lifetime_days';
    private const XML_PATH_EMAIL_IDENTITY = 'catalog/back_in_stock/email_identity';
    private const XML_PATH_EMAIL_TEMPLATE = 'catalog/back_in_stock/email_template';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isGuestAllowed(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ALLOW_GUESTS, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Max guest subscriptions per IP per hour, 0 = unlimited.
     */
    public function getGuestRateLimit(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(
            self::XML_PATH_GUEST_RATE_LIMIT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Max pending subscriptions per email, 0 = unlimited.
     */
    public function getMaxPerEmail(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(
            self::XML_PATH_MAX_PER_EMAIL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getCleanupDays(): int
    {
        return (int)$this->scopeConfig->getValue(self::XML_PATH_CLEANUP_DAYS);
    }

    public function getPendingLifetimeDays(): int
    {
        return (int)$this->scopeConfig->getValue(self::XML_PATH_PENDING_LIFETIME_DAYS);
    }

    public function getEmailIdentity(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_EMAIL_IDENTITY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getEmailTemplate(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_EMAIL_TEMPLATE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
