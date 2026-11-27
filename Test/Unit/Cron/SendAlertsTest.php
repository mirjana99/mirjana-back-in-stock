<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Test\Unit\Cron;

use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Cron\SendAlerts;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\Notifier;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\Collection;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\CollectionFactory;
use Mirjana\BackInStock\Model\StockChecker;
use Mirjana\BackInStock\Model\Subscription;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SendAlertsTest extends TestCase
{
    private SubscriptionResource&MockObject $resource;
    private Notifier&MockObject $notifier;
    private StockChecker&MockObject $stockChecker;
    private Collection&MockObject $collection;
    private SendAlerts $cron;

    protected function setUp(): void
    {
        $this->resource = $this->createMock(SubscriptionResource::class);
        $this->notifier = $this->createMock(Notifier::class);
        $this->stockChecker = $this->createMock(StockChecker::class);

        $this->collection = $this->createMock(Collection::class);
        $this->collection->method('addFieldToFilter')->willReturnSelf();
        $this->collection->method('setOrder')->willReturnSelf();
        $this->collection->method('setPageSize')->willReturnSelf();
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($this->collection);

        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(true);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn([$store]);

        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2026-01-01 00:00:00');

        $this->cron = new SendAlerts(
            $this->resource,
            $collectionFactory,
            $this->stockChecker,
            $this->notifier,
            $config,
            $storeManager,
            $dateTime
        );
    }

    public function testOutOfStockProductsAreSkipped(): void
    {
        $this->resource->method('getPendingProductIds')->willReturn([10]);
        $this->stockChecker->method('filterInStock')->willReturn([]);
        $this->notifier->expects($this->never())->method('notifyStore');

        $this->cron->execute();
    }

    public function testFailedSendsAreCountedWhenOthersSucceed(): void
    {
        $this->givenInStockSubscriptions([1, 2, 3]);
        $this->notifier->method('notifyStore')->willReturn([1, 3]);

        $this->resource->expects($this->once())->method('markNotified')->with([1, 3]);
        $this->resource->expects($this->once())->method('registerFailedAttempts')->with([2], 5);

        $this->cron->execute();
    }

    public function testNothingIsCountedWhenWholeBatchFails(): void
    {
        $this->givenInStockSubscriptions([1, 2]);
        $this->notifier->method('notifyStore')->willReturn([]);

        $this->resource->expects($this->never())->method('registerFailedAttempts');

        $this->cron->execute();
    }

    /**
     * @param int[] $ids
     */
    private function givenInStockSubscriptions(array $ids): void
    {
        $this->resource->method('getPendingProductIds')->willReturn([10]);
        $this->stockChecker->method('filterInStock')->willReturn([10]);

        $items = [];
        foreach ($ids as $id) {
            $subscription = $this->createMock(Subscription::class);
            $subscription->method('getSubscriptionId')->willReturn($id);
            $subscription->method('getStoreId')->willReturn(1);
            $items[] = $subscription;
        }
        $this->collection->method('getIterator')->willReturn(new \ArrayIterator($items));
        $this->collection->method('count')->willReturn(count($items));
    }
}
