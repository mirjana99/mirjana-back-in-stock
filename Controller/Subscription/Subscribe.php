<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Controller\Subscription;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\ReCaptchaUi\Model\CaptchaResponseResolverInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\ValidatorInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Api\SubscriptionManagementInterface;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\RateLimiter;
use Mirjana\BackInStock\Model\ReCaptcha\WebapiConfigProvider;

/**
 * AJAX endpoint for the Luma product page form. Form key is checked by Magento's CSRF validator.
 */
class Subscribe implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly CustomerSession $customerSession,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly SubscriptionManagementInterface $subscriptionManagement,
        private readonly Config $config,
        private readonly RateLimiter $rateLimiter,
        private readonly RemoteAddress $remoteAddress,
        private readonly IsCaptchaEnabledInterface $isCaptchaEnabled,
        private readonly CaptchaResponseResolverInterface $captchaResponseResolver,
        private readonly ValidationConfigResolverInterface $captchaConfigResolver,
        private readonly ValidatorInterface $captchaValidator
    ) {
    }

    public function execute(): Json
    {
        $storeId = (int)$this->storeManager->getStore()->getId();

        try {
            if (!$this->config->isEnabled($storeId)) {
                throw new LocalizedException(__('Back in stock alerts are disabled.'));
            }

            try {
                $sku = $this->productRepository->getById((int)$this->request->getParam('product_id'))->getSku();
            } catch (NoSuchEntityException) {
                throw new LocalizedException(__('This product is not available for stock alerts.'));
            }

            $customerId = null;
            if ($this->customerSession->isLoggedIn()) {
                $customerId = (int)$this->customerSession->getCustomerId();
                $email = (string)$this->customerSession->getCustomer()->getEmail();
            } else {
                if (!$this->config->isGuestAllowed($storeId)) {
                    throw new LocalizedException(__('Please sign in to subscribe to stock alerts.'));
                }
                $email = trim((string)$this->request->getParam('email'));
                if ($email === '') {
                    throw new LocalizedException(__('Please enter a valid email address.'));
                }
                $this->assertCaptcha();
                $ip = (string)$this->remoteAddress->getRemoteAddress();
                if (!$this->rateLimiter->hit('guest|' . $ip, $this->config->getGuestRateLimit($storeId))) {
                    throw new LocalizedException(__('Too many requests. Please try again later.'));
                }
            }

            $this->subscriptionManagement->subscribe((string)$sku, $email, $storeId, $customerId);
            $result = [
                'success' => true,
                'message' => __('We will email you when this product is back in stock.')->render(),
            ];
        } catch (LocalizedException $e) {
            $result = ['success' => false, 'message' => $e->getMessage()];
        }

        return $this->jsonFactory->create()->setData($result);
    }

    /**
     * Same config key as the GraphQL check, so one admin setting covers both entry points.
     *
     * @throws LocalizedException
     */
    private function assertCaptcha(): void
    {
        $key = WebapiConfigProvider::CAPTCHA_ID;
        if (!$this->isCaptchaEnabled->isCaptchaEnabledFor($key)) {
            return;
        }

        try {
            $token = $this->captchaResponseResolver->resolve($this->request);
        } catch (InputException) {
            throw new LocalizedException(__('reCAPTCHA verification failed. Please try again.'));
        }

        if (!$this->captchaValidator->isValid($token, $this->captchaConfigResolver->get($key))->isValid()) {
            throw new LocalizedException(__('reCAPTCHA verification failed. Please try again.'));
        }
    }
}
