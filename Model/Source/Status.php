<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;

class Status implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => SubscriptionInterface::STATUS_PENDING, 'label' => __('Pending')],
            ['value' => SubscriptionInterface::STATUS_NOTIFIED, 'label' => __('Notified')],
            ['value' => SubscriptionInterface::STATUS_FAILED, 'label' => __('Failed')],
        ];
    }
}
