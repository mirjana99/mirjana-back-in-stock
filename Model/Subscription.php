<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Framework\Model\AbstractModel;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;

class Subscription extends AbstractModel implements SubscriptionInterface
{
    protected $_eventPrefix = 'mirjana_back_in_stock_subscription';

    protected function _construct(): void
    {
        $this->_init(SubscriptionResource::class);
    }

    public function getSubscriptionId(): ?int
    {
        $id = $this->getData(self::SUBSCRIPTION_ID);
        return $id === null ? null : (int)$id;
    }

    public function setSubscriptionId(int $id): SubscriptionInterface
    {
        return $this->setData(self::SUBSCRIPTION_ID, $id);
    }

    public function getProductId(): int
    {
        return (int)$this->getData(self::PRODUCT_ID);
    }

    public function setProductId(int $productId): SubscriptionInterface
    {
        return $this->setData(self::PRODUCT_ID, $productId);
    }

    public function getCustomerId(): ?int
    {
        $id = $this->getData(self::CUSTOMER_ID);
        return $id === null ? null : (int)$id;
    }

    public function setCustomerId(?int $customerId): SubscriptionInterface
    {
        return $this->setData(self::CUSTOMER_ID, $customerId);
    }

    public function getEmail(): string
    {
        return (string)$this->getData(self::EMAIL);
    }

    public function setEmail(string $email): SubscriptionInterface
    {
        return $this->setData(self::EMAIL, $email);
    }

    public function getStoreId(): int
    {
        return (int)$this->getData(self::STORE_ID);
    }

    public function setStoreId(int $storeId): SubscriptionInterface
    {
        return $this->setData(self::STORE_ID, $storeId);
    }

    public function getWebsiteId(): int
    {
        return (int)$this->getData(self::WEBSITE_ID);
    }

    public function setWebsiteId(int $websiteId): SubscriptionInterface
    {
        return $this->setData(self::WEBSITE_ID, $websiteId);
    }

    public function getStatus(): int
    {
        return (int)$this->getData(self::STATUS);
    }

    public function setStatus(int $status): SubscriptionInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getToken(): string
    {
        return (string)$this->getData(self::TOKEN);
    }

    public function setToken(string $token): SubscriptionInterface
    {
        return $this->setData(self::TOKEN, $token);
    }

    public function getCreatedAt(): ?string
    {
        return $this->getData(self::CREATED_AT);
    }

    public function getNotifiedAt(): ?string
    {
        return $this->getData(self::NOTIFIED_AT);
    }

    public function setNotifiedAt(?string $notifiedAt): SubscriptionInterface
    {
        return $this->setData(self::NOTIFIED_AT, $notifiedAt);
    }
}
