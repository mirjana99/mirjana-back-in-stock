<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Test\Api;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\CacheInterface;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Mirjana\BackInStock\Model\RateLimiter;

/**
 * End-to-end tests for the Back In Stock GraphQL API.
 * Guest rate limit is off by default here so tests don't depend on each other.
 */
#[
    Config('catalog/back_in_stock/guest_rate_limit', 0),
    DataFixture(
        ProductFixture::class,
        ['extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]]],
        'out_of_stock'
    ),
    DataFixture(ProductFixture::class, as: 'in_stock'),
]
class BackInStockGraphQlTest extends GraphQlAbstract
{
    private DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtures = DataFixtureStorageManager::getStorage();
        Bootstrap::getObjectManager()->get(CacheInterface::class)->clean([RateLimiter::CACHE_TAG]);
    }

    public function testGuestCanSubscribe(): void
    {
        $sku = $this->fixtures->get('out_of_stock')->getSku();

        $result = $this->subscribe($sku, 'guest@example.com')['subscribeBackInStock'];

        $this->assertSame($sku, $result['sku']);
        $this->assertSame('guest@example.com', $result['email']);
        $this->assertSame('PENDING', $result['status']);
    }

    public function testSubscribingTwiceReturnsSameSubscription(): void
    {
        $sku = $this->fixtures->get('out_of_stock')->getSku();

        $first = $this->subscribe($sku, 'twice@example.com')['subscribeBackInStock'];
        $second = $this->subscribe($sku, 'Twice@Example.com')['subscribeBackInStock'];

        $this->assertSame($first['id'], $second['id']);
    }

    public function testInStockProductIsRejected(): void
    {
        $this->expectExceptionMessage('This product is already in stock.');
        $this->subscribe($this->fixtures->get('in_stock')->getSku(), 'guest@example.com');
    }

    public function testUnknownSkuIsRejected(): void
    {
        $this->expectExceptionMessage('This product is not available for stock alerts.');
        $this->subscribe('does-not-exist-' . uniqid(), 'guest@example.com');
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->expectExceptionMessage('Please enter a valid email address.');
        $this->subscribe($this->fixtures->get('out_of_stock')->getSku(), 'not-an-email');
    }

    #[Config('catalog/back_in_stock/allow_guests', 0)]
    public function testGuestIsRejectedWhenGuestsAreDisabled(): void
    {
        $this->expectExceptionMessage('Please sign in to subscribe to stock alerts.');
        $this->subscribe($this->fixtures->get('out_of_stock')->getSku(), 'guest@example.com');
    }

    #[Config('catalog/back_in_stock/guest_rate_limit', 1)]
    public function testGuestRateLimit(): void
    {
        $sku = $this->fixtures->get('out_of_stock')->getSku();
        $this->subscribe($sku, 'first@example.com');

        $this->expectExceptionMessage('Too many requests. Please try again later.');
        $this->subscribe($sku, 'second@example.com');
    }

    #[
        Config('catalog/back_in_stock/max_per_email', 1),
        DataFixture(
            ProductFixture::class,
            ['extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]]],
            'second_out_of_stock'
        ),
    ]
    public function testMaxAlertsPerEmail(): void
    {
        $second = $this->fixtures->get('second_out_of_stock')->getSku();
        $this->subscribe($this->fixtures->get('out_of_stock')->getSku(), 'limit@example.com');

        $this->expectExceptionMessage('You have reached the maximum number of stock alerts.');
        $this->subscribe($second, 'limit@example.com');
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testCustomerFlow(): void
    {
        $sku = $this->fixtures->get('out_of_stock')->getSku();
        $otherSku = $this->fixtures->get('in_stock')->getSku();
        $customerEmail = $this->fixtures->get('customer')->getEmail();
        $headers = $this->customerHeaders($customerEmail);

        // Account email wins over the one sent in input.
        $subscription = $this->subscribe($sku, 'ignored@example.com', $headers)['subscribeBackInStock'];
        $this->assertSame($customerEmail, $subscription['email']);

        $list = $this->graphQlQuery(
            '{ customerBackInStockSubscriptions { total_count items { id sku } } }',
            [],
            '',
            $headers
        )['customerBackInStockSubscriptions'];
        $this->assertSame(1, $list['total_count']);
        $this->assertSame($sku, $list['items'][0]['sku']);

        $status = $this->status([$sku, $otherSku], $headers);
        $this->assertSame([
            ['sku' => $sku, 'subscribed' => true],
            ['sku' => $otherSku, 'subscribed' => false],
        ], $status);

        $removed = $this->graphQlMutation(
            'mutation($id: Int) { unsubscribeBackInStock(input: { id: $id }) }',
            ['id' => $subscription['id']],
            '',
            $headers
        );
        $this->assertTrue($removed['unsubscribeBackInStock']);

        $this->assertFalse($this->status([$sku], $headers)[0]['subscribed']);
    }

    public function testListRequiresCustomer(): void
    {
        $this->expectExceptionMessage('The current customer isn\'t authorized.');
        $this->graphQlQuery('{ customerBackInStockSubscriptions { total_count } }');
    }

    public function testStatusIsFalseForGuests(): void
    {
        $sku = $this->fixtures->get('out_of_stock')->getSku();
        $this->subscribe($sku, 'guest@example.com');

        $this->assertSame([['sku' => $sku, 'subscribed' => false]], $this->status([$sku]));
    }

    public function testGuestCannotUnsubscribeById(): void
    {
        $id = $this->subscribe($this->fixtures->get('out_of_stock')->getSku(), 'guest@example.com')
            ['subscribeBackInStock']['id'];

        $this->expectExceptionMessage('The current customer isn\'t authorized.');
        $this->graphQlMutation(
            'mutation($id: Int) { unsubscribeBackInStock(input: { id: $id }) }',
            ['id' => $id]
        );
    }

    private function subscribe(string $sku, string $email, array $headers = []): array
    {
        return $this->graphQlMutation(
            'mutation($sku: String!, $email: String) {
                subscribeBackInStock(input: { sku: $sku, email: $email }) { id sku email status }
            }',
            ['sku' => $sku, 'email' => $email],
            '',
            $headers
        );
    }

    private function status(array $skus, array $headers = []): array
    {
        return $this->graphQlQuery(
            'query($skus: [String!]!) { backInStockStatus(skus: $skus) { sku subscribed } }',
            ['skus' => $skus],
            '',
            $headers
        )['backInStockStatus'];
    }

    private function customerHeaders(string $email): array
    {
        $token = Bootstrap::getObjectManager()
            ->get(CustomerTokenServiceInterface::class)
            ->createCustomerAccessToken($email, 'password');

        return ['Authorization' => 'Bearer ' . $token];
    }
}
