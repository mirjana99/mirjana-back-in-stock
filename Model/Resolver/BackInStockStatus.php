<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;

class BackInStockStatus implements ResolverInterface
{
    private const MAX_SKUS = 50;

    public function __construct(
        private readonly SubscriptionResource $subscriptionResource
    ) {
    }

    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $skus = array_values(array_unique(array_filter(array_map('trim', $args['skus'] ?? []))));
        if (count($skus) > self::MAX_SKUS) {
            throw new GraphQlInputException(__('A maximum of %1 SKUs is allowed.', self::MAX_SKUS));
        }

        $subscribed = [];
        if ($context->getExtensionAttributes()->getIsCustomer()) {
            $websiteId = (int)$context->getExtensionAttributes()->getStore()->getWebsiteId();
            $found = $this->subscriptionResource->getSubscribedSkus((int)$context->getUserId(), $websiteId, $skus);
            // SKU comparison in MySQL is case-insensitive, so match the same way here.
            $subscribed = array_flip(array_map('mb_strtolower', $found));
        }

        return array_map(
            static fn(string $sku): array => [
                'sku' => $sku,
                'subscribed' => isset($subscribed[mb_strtolower($sku)]),
            ],
            $skus
        );
    }
}
