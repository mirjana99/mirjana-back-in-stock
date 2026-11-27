<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Test\Unit\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Api\SubscriptionRepositoryInterface;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\Collection;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\CollectionFactory;
use Mirjana\BackInStock\Model\StockChecker;
use Mirjana\BackInStock\Model\Subscription;
use Mirjana\BackInStock\Model\SubscriptionFactory;
use Mirjana\BackInStock\Model\SubscriptionManagement;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SubscriptionManagementTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $productRepository;
    private StockChecker&MockObject $stockChecker;
    private SubscriptionRepositoryInterface&MockObject $subscriptionRepository;
    private SubscriptionFactory&MockObject $subscriptionFactory;
    private Collection&MockObject $collection;
    private SubscriptionResource&MockObject $subscriptionResource;
    private Config&MockObject $config;
    private SubscriptionManagement $management;

    protected function setUp(): void
    {
        $this->productRepository = $this->createMock(ProductRepositoryInterface::class);
        $this->stockChecker = $this->createMock(StockChecker::class);
        $this->subscriptionRepository = $this->createMock(SubscriptionRepositoryInterface::class);
        $this->subscriptionFactory = $this->createMock(SubscriptionFactory::class);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->collection = $this->createMock(Collection::class);
        $this->collection->method('addFieldToFilter')->willReturnSelf();
        $this->collection->method('setPageSize')->willReturnSelf();
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($this->collection);

        $this->subscriptionResource = $this->createMock(SubscriptionResource::class);
        $this->config = $this->createMock(Config::class);
        $this->config->method('getMaxPerEmail')->willReturn(20);

        $random = $this->createMock(Random::class);
        $random->method('getUniqueHash')->willReturn('token123');

        $this->management = new SubscriptionManagement(
            $this->productRepository,
            $storeManager,
            $this->stockChecker,
            $this->subscriptionRepository,
            $this->subscriptionFactory,
            $collectionFactory,
            $this->subscriptionResource,
            $this->config,
            $random
        );
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->productRepository->expects($this->never())->method('get');

        $this->management->subscribe('SKU-1', 'not-an-email', 1);
    }

    public function testUnknownSkuIsRejected(): void
    {
        $this->productRepository->method('get')->willThrowException(new NoSuchEntityException());

        $this->expectException(LocalizedException::class);
        $this->management->subscribe('MISSING', 'jane@example.com', 1);
    }

    public function testDisabledProductIsRejected(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct(2));
        $this->stockChecker->expects($this->never())->method('isInStock');

        $this->expectException(LocalizedException::class);
        $this->management->subscribe('SKU-1', 'jane@example.com', 1);
    }

    public function testProductFromOtherWebsiteIsRejected(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct(1, [2]));

        $this->expectException(LocalizedException::class);
        $this->management->subscribe('SKU-1', 'jane@example.com', 1);
    }

    public function testMaxPerEmailIsEnforced(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct());
        $this->stockChecker->method('isInStock')->willReturn(false);
        $empty = $this->createMock(Subscription::class);
        $empty->method('getId')->willReturn(null);
        $this->collection->method('getFirstItem')->willReturn($empty);
        $this->subscriptionResource->method('countPendingByEmail')->willReturn(20);

        $this->subscriptionRepository->expects($this->never())->method('save');
        $this->expectException(LocalizedException::class);
        $this->management->subscribe('SKU-1', 'jane@example.com', 1);
    }

    public function testGuestAlertIsAttachedToCustomerWithSameEmail(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct());
        $this->stockChecker->method('isInStock')->willReturn(false);

        $guestAlert = $this->createMock(Subscription::class);
        $guestAlert->method('getId')->willReturn(7);
        $guestAlert->method('getCustomerId')->willReturn(null);
        $guestAlert->expects($this->once())->method('setCustomerId')->with(5)->willReturnSelf();
        $this->collection->method('getFirstItem')->willReturn($guestAlert);

        $this->subscriptionRepository->expects($this->once())->method('save')->with($guestAlert);

        $this->assertSame($guestAlert, $this->management->subscribe('SKU-1', 'jane@example.com', 1, 5));
    }

    public function testCustomerAlertIsNeverReassigned(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct());
        $this->stockChecker->method('isInStock')->willReturn(false);

        $customerAlert = $this->createMock(Subscription::class);
        $customerAlert->method('getId')->willReturn(7);
        $customerAlert->method('getCustomerId')->willReturn(5);
        $customerAlert->expects($this->never())->method('setCustomerId');
        $this->collection->method('getFirstItem')->willReturn($customerAlert);

        $this->subscriptionRepository->expects($this->never())->method('save');

        $this->management->subscribe('SKU-1', 'jane@example.com', 1, 9);
    }

    public function testCompositeProductIsRejected(): void
    {
        $product = $this->simpleProduct(1, [1], true);
        $this->productRepository->method('get')->willReturn($product);
        $this->stockChecker->expects($this->never())->method('isInStock');

        $this->expectExceptionMessage('Please choose a specific product option before subscribing.');
        $this->management->subscribe('CONFIGURABLE', 'jane@example.com', 1);
    }

    /**
     * @dataProvider maliciousEmails
     */
    public function testMaliciousEmailIsRejected(string $email): void
    {
        $this->productRepository->expects($this->never())->method('get');

        $this->expectExceptionMessage('Please enter a valid email address.');
        $this->management->subscribe('SKU-1', $email, 1);
    }

    public static function maliciousEmails(): array
    {
        return [
            'header injection' => ["jane@example.com\r\nBcc: victim@example.com"],
            'script tag' => ['<script>alert(1)</script>@example.com'],
            'sql' => ["jane'--@example.com OR 1=1"],
            'too long' => [str_repeat('a', 250) . '@example.com'],
        ];
    }

    public function testInStockProductIsRejected(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct());
        $this->stockChecker->method('isInStock')->willReturn(true);

        $this->expectException(LocalizedException::class);
        $this->management->subscribe('SKU-1', 'jane@example.com', 1);
    }

    public function testExistingPendingSubscriptionIsReturned(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct());
        $this->stockChecker->method('isInStock')->willReturn(false);

        $existing = $this->createMock(Subscription::class);
        $existing->method('getId')->willReturn(7);
        $this->collection->method('getFirstItem')->willReturn($existing);

        $this->subscriptionRepository->expects($this->never())->method('save');

        $this->assertSame($existing, $this->management->subscribe('SKU-1', 'Jane@Example.com ', 1));
    }

    public function testNewSubscriptionIsSaved(): void
    {
        $this->productRepository->method('get')->willReturn($this->simpleProduct());
        $this->stockChecker->method('isInStock')->willReturn(false);

        $empty = $this->createMock(Subscription::class);
        $empty->method('getId')->willReturn(null);
        $this->collection->method('getFirstItem')->willReturn($empty);

        $new = $this->createMock(Subscription::class);
        $new->method('setProductId')->willReturnSelf();
        $new->method('setCustomerId')->willReturnSelf();
        $new->method('setStoreId')->willReturnSelf();
        $new->method('setWebsiteId')->willReturnSelf();
        $new->method('setStatus')->with(SubscriptionInterface::STATUS_PENDING)->willReturnSelf();
        $new->method('setToken')->with('token123')->willReturnSelf();
        $new->expects($this->once())->method('setEmail')->with('jane@example.com')->willReturnSelf();
        $this->subscriptionFactory->method('create')->willReturn($new);

        $this->subscriptionRepository->expects($this->once())->method('save')->with($new)->willReturn($new);

        $this->assertSame($new, $this->management->subscribe('SKU-1', 'Jane@Example.com', 1, 5));
    }

    private function simpleProduct(
        int $status = 1,
        array $websiteIds = [1],
        bool $composite = false
    ): Product&MockObject {
        $product = $this->createMock(Product::class);
        $product->method('getStatus')->willReturn($status);
        $product->method('getWebsiteIds')->willReturn($websiteIds);
        $product->method('isComposite')->willReturn($composite);
        $product->method('getId')->willReturn(42);
        return $product;
    }
}
