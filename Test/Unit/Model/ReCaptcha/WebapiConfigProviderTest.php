<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Test\Unit\Model\ReCaptcha;

use Magento\Authorization\Model\UserContextInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\Data\ValidationConfigInterface;
use Magento\ReCaptchaWebapiApi\Api\Data\EndpointInterface;
use Mirjana\BackInStock\Model\ReCaptcha\WebapiConfigProvider;
use Mirjana\BackInStock\Model\Resolver\Subscribe;
use Mirjana\BackInStock\Model\Resolver\Unsubscribe;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WebapiConfigProviderTest extends TestCase
{
    private IsCaptchaEnabledInterface&MockObject $isEnabled;
    private ValidationConfigResolverInterface&MockObject $configResolver;
    private UserContextInterface&MockObject $userContext;
    private WebapiConfigProvider $provider;

    protected function setUp(): void
    {
        $this->isEnabled = $this->createMock(IsCaptchaEnabledInterface::class);
        $this->configResolver = $this->createMock(ValidationConfigResolverInterface::class);
        $this->userContext = $this->createMock(UserContextInterface::class);
        $this->provider = new WebapiConfigProvider($this->isEnabled, $this->configResolver, $this->userContext);
    }

    public function testOtherEndpointsAreIgnored(): void
    {
        $this->isEnabled->expects($this->never())->method('isCaptchaEnabledFor');
        $this->assertNull($this->provider->getConfigFor($this->endpoint(Unsubscribe::class)));
    }

    public function testLoggedInCustomerIsSkipped(): void
    {
        $this->userContext->method('getUserType')->willReturn(UserContextInterface::USER_TYPE_CUSTOMER);
        $this->isEnabled->expects($this->never())->method('isCaptchaEnabledFor');

        $this->assertNull($this->provider->getConfigFor($this->endpoint(Subscribe::class)));
    }

    public function testGuestWithCaptchaDisabledIsSkipped(): void
    {
        $this->userContext->method('getUserType')->willReturn(UserContextInterface::USER_TYPE_GUEST);
        $this->isEnabled->method('isCaptchaEnabledFor')->willReturn(false);

        $this->assertNull($this->provider->getConfigFor($this->endpoint(Subscribe::class)));
    }

    public function testGuestWithCaptchaEnabledGetsConfig(): void
    {
        $config = $this->createMock(ValidationConfigInterface::class);
        $this->userContext->method('getUserType')->willReturn(UserContextInterface::USER_TYPE_GUEST);
        $this->isEnabled->method('isCaptchaEnabledFor')
            ->with(WebapiConfigProvider::CAPTCHA_ID)
            ->willReturn(true);
        $this->configResolver->method('get')->with(WebapiConfigProvider::CAPTCHA_ID)->willReturn($config);

        $this->assertSame($config, $this->provider->getConfigFor($this->endpoint(Subscribe::class)));
    }

    private function endpoint(string $class): EndpointInterface&MockObject
    {
        $endpoint = $this->createMock(EndpointInterface::class);
        $endpoint->method('getServiceClass')->willReturn($class);
        $endpoint->method('getServiceMethod')->willReturn('resolve');
        return $endpoint;
    }
}
