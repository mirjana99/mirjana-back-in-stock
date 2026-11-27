<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Api\Data;

interface SubscriptionInterface
{
    public const SUBSCRIPTION_ID = 'subscription_id';
    public const PRODUCT_ID = 'product_id';
    public const CUSTOMER_ID = 'customer_id';
    public const EMAIL = 'email';
    public const STORE_ID = 'store_id';
    public const WEBSITE_ID = 'website_id';
    public const STATUS = 'status';
    public const TOKEN = 'token';
    public const CREATED_AT = 'created_at';
    public const NOTIFIED_AT = 'notified_at';
    public const ATTEMPTS = 'attempts';

    public const STATUS_PENDING = 0;
    public const STATUS_NOTIFIED = 1;
    public const STATUS_FAILED = 2;

    /**
     * @return int|null
     */
    public function getSubscriptionId(): ?int;

    /**
     * @param int $id
     * @return $this
     */
    public function setSubscriptionId(int $id): self;

    /**
     * @return int
     */
    public function getProductId(): int;

    /**
     * @param int $productId
     * @return $this
     */
    public function setProductId(int $productId): self;

    /**
     * @return int|null
     */
    public function getCustomerId(): ?int;

    /**
     * @param int|null $customerId
     * @return $this
     */
    public function setCustomerId(?int $customerId): self;

    /**
     * @return string
     */
    public function getEmail(): string;

    /**
     * @param string $email
     * @return $this
     */
    public function setEmail(string $email): self;

    /**
     * @return int
     */
    public function getStoreId(): int;

    /**
     * @param int $storeId
     * @return $this
     */
    public function setStoreId(int $storeId): self;

    /**
     * @return int
     */
    public function getWebsiteId(): int;

    /**
     * @param int $websiteId
     * @return $this
     */
    public function setWebsiteId(int $websiteId): self;

    /**
     * @return int
     */
    public function getStatus(): int;

    /**
     * @param int $status
     * @return $this
     */
    public function setStatus(int $status): self;

    /**
     * @return string
     */
    public function getToken(): string;

    /**
     * @param string $token
     * @return $this
     */
    public function setToken(string $token): self;

    /**
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * @return string|null
     */
    public function getNotifiedAt(): ?string;

    /**
     * @param string|null $notifiedAt
     * @return $this
     */
    public function setNotifiedAt(?string $notifiedAt): self;
}
