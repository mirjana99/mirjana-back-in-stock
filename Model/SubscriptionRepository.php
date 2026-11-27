<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionSearchResultsInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionSearchResultsInterfaceFactory;
use Mirjana\BackInStock\Api\SubscriptionRepositoryInterface;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\CollectionFactory;

class SubscriptionRepository implements SubscriptionRepositoryInterface
{
    public function __construct(
        private readonly SubscriptionResource $resource,
        private readonly SubscriptionFactory $subscriptionFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly SubscriptionSearchResultsInterfaceFactory $searchResultsFactory
    ) {
    }

    public function save(SubscriptionInterface $subscription): SubscriptionInterface
    {
        try {
            $this->resource->save($subscription);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the subscription: %1', $e->getMessage()), $e);
        }
        return $subscription;
    }

    public function getById(int $subscriptionId): SubscriptionInterface
    {
        $subscription = $this->subscriptionFactory->create();
        $this->resource->load($subscription, $subscriptionId);
        if (!$subscription->getId()) {
            throw new NoSuchEntityException(__('Subscription with id "%1" does not exist.', $subscriptionId));
        }
        return $subscription;
    }

    public function getByToken(string $token): SubscriptionInterface
    {
        $subscription = $this->subscriptionFactory->create();
        $this->resource->load($subscription, $token, SubscriptionInterface::TOKEN);
        if (!$subscription->getId()) {
            throw new NoSuchEntityException(__('Subscription does not exist.'));
        }
        return $subscription;
    }

    public function getList(SearchCriteriaInterface $searchCriteria): SubscriptionSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    public function delete(SubscriptionInterface $subscription): bool
    {
        try {
            $this->resource->delete($subscription);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the subscription: %1', $e->getMessage()), $e);
        }
        return true;
    }
}
