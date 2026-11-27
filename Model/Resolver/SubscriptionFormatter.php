<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\Resolver;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;

class SubscriptionFormatter
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function format(SubscriptionInterface $subscription): array
    {
        $sku = null;
        $name = null;
        try {
            // Repository caches loaded products, so repeated SKUs in a list stay cheap.
            $product = $this->productRepository->getById(
                $subscription->getProductId(),
                false,
                $subscription->getStoreId()
            );
            $sku = $product->getSku();
            $name = $product->getName();
        } catch (NoSuchEntityException) {
            // Product removed; return the subscription without product data.
        }

        return [
            'id' => $subscription->getSubscriptionId(),
            'sku' => $sku,
            'product_name' => $name,
            'email' => $subscription->getEmail(),
            'status' => match ($subscription->getStatus()) {
                SubscriptionInterface::STATUS_NOTIFIED => 'NOTIFIED',
                SubscriptionInterface::STATUS_FAILED => 'FAILED',
                default => 'PENDING',
            },
            'created_at' => $subscription->getCreatedAt(),
            'notified_at' => $subscription->getNotifiedAt(),
        ];
    }
}
