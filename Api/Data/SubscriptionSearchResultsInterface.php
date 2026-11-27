<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface SubscriptionSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \Mirjana\BackInStock\Api\Data\SubscriptionInterface[]
     */
    public function getItems();

    /**
     * @param \Mirjana\BackInStock\Api\Data\SubscriptionInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
