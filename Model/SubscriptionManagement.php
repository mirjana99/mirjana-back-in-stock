<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Api\SubscriptionManagementInterface;
use Mirjana\BackInStock\Api\SubscriptionRepositoryInterface;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\CollectionFactory;

class SubscriptionManagement implements SubscriptionManagementInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly StockChecker $stockChecker,
        private readonly SubscriptionRepositoryInterface $subscriptionRepository,
        private readonly SubscriptionFactory $subscriptionFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SubscriptionResource $subscriptionResource,
        private readonly Config $config,
        private readonly Random $random
    ) {
    }

    public function subscribe(string $sku, string $email, int $storeId, ?int $customerId = null): SubscriptionInterface
    {
        $email = mb_strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new LocalizedException(__('Please enter a valid email address.'));
        }

        $websiteId = (int)$this->storeManager->getStore($storeId)->getWebsiteId();

        try {
            $product = $this->productRepository->get(trim($sku), false, $storeId);
        } catch (NoSuchEntityException) {
            $product = null;
        }

        // One generic message for missing, disabled and other-website products,
        // so the API can't be used to discover hidden SKUs.
        if ($product === null
            || (int)$product->getStatus() !== Status::STATUS_ENABLED
            || !in_array($websiteId, array_map('intval', $product->getWebsiteIds()), true)
        ) {
            throw new LocalizedException(__('This product is not available for stock alerts.'));
        }

        // Stock is tracked on child products, so configurable/bundle/grouped need a specific option.
        if ($product->isComposite()) {
            throw new LocalizedException(__('Please choose a specific product option before subscribing.'));
        }

        $productId = (int)$product->getId();

        if ($this->stockChecker->isInStock($productId, $websiteId)) {
            throw new LocalizedException(__('This product is already in stock.'));
        }

        $existing = $this->findPending($productId, $email, $websiteId);
        if ($existing !== null) {
            // A guest alert with the customer's email becomes theirs, so it shows up in their account.
            if ($customerId !== null && $existing->getCustomerId() === null) {
                $existing->setCustomerId($customerId);
                $this->subscriptionRepository->save($existing);
            }
            return $existing;
        }

        $maxPerEmail = $this->config->getMaxPerEmail($storeId);
        if ($maxPerEmail > 0 && $this->subscriptionResource->countPendingByEmail($email) >= $maxPerEmail) {
            throw new LocalizedException(__('You have reached the maximum number of stock alerts.'));
        }

        $subscription = $this->subscriptionFactory->create();
        $subscription->setProductId($productId)
            ->setEmail($email)
            ->setCustomerId($customerId)
            ->setStoreId($storeId)
            ->setWebsiteId($websiteId)
            ->setStatus(SubscriptionInterface::STATUS_PENDING)
            ->setToken($this->random->getUniqueHash());

        return $this->subscriptionRepository->save($subscription);
    }

    public function unsubscribeForCustomer(int $subscriptionId, int $customerId): bool
    {
        $subscription = $this->subscriptionRepository->getById($subscriptionId);
        // Same message as "not found" so other customers' ids can't be probed.
        if ($subscription->getCustomerId() !== $customerId) {
            throw new NoSuchEntityException(__('Subscription with id "%1" does not exist.', $subscriptionId));
        }
        return $this->subscriptionRepository->delete($subscription);
    }

    public function unsubscribeByToken(string $token): bool
    {
        return $this->subscriptionRepository->delete($this->subscriptionRepository->getByToken($token));
    }

    private function findPending(int $productId, string $email, int $websiteId): ?SubscriptionInterface
    {
        $collection = $this->collectionFactory->create()
            ->addFieldToFilter(SubscriptionInterface::PRODUCT_ID, $productId)
            ->addFieldToFilter(SubscriptionInterface::EMAIL, $email)
            ->addFieldToFilter(SubscriptionInterface::WEBSITE_ID, $websiteId)
            ->addFieldToFilter(SubscriptionInterface::STATUS, SubscriptionInterface::STATUS_PENDING)
            ->setPageSize(1);

        $item = $collection->getFirstItem();
        return $item->getId() ? $item : null;
    }
}
