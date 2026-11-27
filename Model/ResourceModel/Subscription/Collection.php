<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\ResourceModel\Subscription;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;
use Mirjana\BackInStock\Model\Subscription;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'subscription_id';

    protected function _construct(): void
    {
        $this->_init(Subscription::class, SubscriptionResource::class);
    }
}
