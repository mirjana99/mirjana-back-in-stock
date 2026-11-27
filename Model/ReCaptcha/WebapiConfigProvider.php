<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\ReCaptcha;

use Magento\Authorization\Model\UserContextInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\Data\ValidationConfigInterface;
use Magento\ReCaptchaWebapiApi\Api\Data\EndpointInterface;
use Magento\ReCaptchaWebapiApi\Api\WebapiValidationConfigProviderInterface;
use Mirjana\BackInStock\Model\Resolver\Subscribe;

/**
 * Hooks subscribeBackInStock into Magento's native GraphQL reCAPTCHA check.
 * The token is sent in the X-ReCaptcha header. Logged-in customers are skipped.
 */
class WebapiConfigProvider implements WebapiValidationConfigProviderInterface
{
    public const CAPTCHA_ID = 'back_in_stock_subscribe';

    public function __construct(
        private readonly IsCaptchaEnabledInterface $isCaptchaEnabled,
        private readonly ValidationConfigResolverInterface $configResolver,
        private readonly UserContextInterface $userContext
    ) {
    }

    public function getConfigFor(EndpointInterface $endpoint): ?ValidationConfigInterface
    {
        if ($endpoint->getServiceClass() !== Subscribe::class || $endpoint->getServiceMethod() !== 'resolve') {
            return null;
        }

        if ($this->userContext->getUserType() === UserContextInterface::USER_TYPE_CUSTOMER) {
            return null;
        }

        if (!$this->isCaptchaEnabled->isCaptchaEnabledFor(self::CAPTCHA_ID)) {
            return null;
        }

        return $this->configResolver->get(self::CAPTCHA_ID);
    }
}
