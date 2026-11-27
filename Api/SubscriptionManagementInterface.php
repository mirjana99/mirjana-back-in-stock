<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Api;

use Mirjana\BackInStock\Api\Data\SubscriptionInterface;

interface SubscriptionManagementInterface
{
    /**
     * Returns the existing pending subscription if one already exists.
     *
     * @param string $sku
     * @param string $email
     * @param int $storeId
     * @param int|null $customerId
     * @return \Mirjana\BackInStock\Api\Data\SubscriptionInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function subscribe(string $sku, string $email, int $storeId, ?int $customerId = null): SubscriptionInterface;

    /**
     * @param int $subscriptionId
     * @param int $customerId
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function unsubscribeForCustomer(int $subscriptionId, int $customerId): bool;

    /**
     * @param string $token
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function unsubscribeByToken(string $token): bool;
}
