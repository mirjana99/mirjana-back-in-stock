<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionSearchResultsInterface;

interface SubscriptionRepositoryInterface
{
    /**
     * @param \Mirjana\BackInStock\Api\Data\SubscriptionInterface $subscription
     * @return \Mirjana\BackInStock\Api\Data\SubscriptionInterface
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function save(SubscriptionInterface $subscription): SubscriptionInterface;

    /**
     * @param int $subscriptionId
     * @return \Mirjana\BackInStock\Api\Data\SubscriptionInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getById(int $subscriptionId): SubscriptionInterface;

    /**
     * @param string $token
     * @return \Mirjana\BackInStock\Api\Data\SubscriptionInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getByToken(string $token): SubscriptionInterface;

    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Mirjana\BackInStock\Api\Data\SubscriptionSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SubscriptionSearchResultsInterface;

    /**
     * @param \Mirjana\BackInStock\Api\Data\SubscriptionInterface $subscription
     * @return bool
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function delete(SubscriptionInterface $subscription): bool;
}
