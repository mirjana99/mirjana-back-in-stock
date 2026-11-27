<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Test\Unit\Model\Resolver;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Api\SubscriptionManagementInterface;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\RateLimiter;
use Mirjana\BackInStock\Model\Resolver\Subscribe;
use Mirjana\BackInStock\Model\Resolver\SubscriptionFormatter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SubscribeTest extends TestCase
{
    private SubscriptionManagementInterface&MockObject $management;
    private CustomerRepositoryInterface&MockObject $customerRepository;
    private Config&MockObject $config;
    private RateLimiter&MockObject $rateLimiter;
    private Subscribe $resolver;

    protected function setUp(): void
    {
        $this->management = $this->createMock(SubscriptionManagementInterface::class);
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->config = $this->createMock(Config::class);
        $this->config->method('isEnabled')->willReturn(true);
        $this->rateLimiter = $this->createMock(RateLimiter::class);

        $formatter = $this->createMock(SubscriptionFormatter::class);
        $formatter->method('format')->willReturn(['id' => 1]);

        $remoteAddress = $this->createMock(RemoteAddress::class);
        $remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');

        $this->resolver = new Subscribe(
            $this->management,
            $this->customerRepository,
            $formatter,
            $this->config,
            $this->rateLimiter,
            $remoteAddress
        );
    }

    public function testGuestIsBlockedWhenGuestsAreDisabled(): void
    {
        $this->config->method('isGuestAllowed')->willReturn(false);
        $this->management->expects($this->never())->method('subscribe');

        $this->expectException(GraphQlAuthorizationException::class);
        $this->resolve($this->context(false), ['sku' => 'SKU-1', 'email' => 'jane@example.com']);
    }

    public function testGuestIsBlockedWhenRateLimitIsHit(): void
    {
        $this->config->method('isGuestAllowed')->willReturn(true);
        $this->config->method('getGuestRateLimit')->willReturn(10);
        $this->rateLimiter->method('hit')->with('guest|1.2.3.4', 10)->willReturn(false);
        $this->management->expects($this->never())->method('subscribe');

        $this->expectException(GraphQlInputException::class);
        $this->resolve($this->context(false), ['sku' => 'SKU-1', 'email' => 'jane@example.com']);
    }

    public function testCustomerUsesAccountEmailAndSkipsRateLimit(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getEmail')->willReturn('account@example.com');
        $this->customerRepository->method('getById')->with(5)->willReturn($customer);
        $this->rateLimiter->expects($this->never())->method('hit');

        $this->management->expects($this->once())
            ->method('subscribe')
            ->with('SKU-1', 'account@example.com', 1, 5)
            ->willReturn($this->createMock(SubscriptionInterface::class));

        $this->resolve($this->context(true, 5), ['sku' => 'SKU-1', 'email' => 'other@example.com']);
    }

    private function resolve(object $context, array $input): mixed
    {
        return $this->resolver->resolve(
            $this->createMock(Field::class),
            $context,
            $this->createMock(ResolveInfo::class),
            null,
            ['input' => $input]
        );
    }

    /**
     * Plain object instead of the generated ContextExtensionInterface mock.
     */
    private function context(bool $isCustomer, int $userId = 0): object
    {
        $store = new class {
            public function getId(): int
            {
                return 1;
            }
        };

        $extension = new class($store, $isCustomer) {
            public function __construct(private object $store, private bool $isCustomer)
            {
            }

            public function getStore(): object
            {
                return $this->store;
            }

            public function getIsCustomer(): bool
            {
                return $this->isCustomer;
            }
        };

        return new class($extension, $userId) {
            public function __construct(private object $extension, private int $userId)
            {
            }

            public function getExtensionAttributes(): object
            {
                return $this->extension;
            }

            public function getUserId(): int
            {
                return $this->userId;
            }
        };
    }
}
