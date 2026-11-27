<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Framework\Api\SearchResults;
use Mirjana\BackInStock\Api\Data\SubscriptionSearchResultsInterface;

class SubscriptionSearchResults extends SearchResults implements SubscriptionSearchResultsInterface
{
}
