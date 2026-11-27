<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\Resolver;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Mirjana\BackInStock\Api\SubscriptionManagementInterface;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\RateLimiter;

class Subscribe implements ResolverInterface
{
    public function __construct(
        private readonly SubscriptionManagementInterface $subscriptionManagement,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly SubscriptionFormatter $formatter,
        private readonly Config $config,
        private readonly RateLimiter $rateLimiter,
        private readonly RemoteAddress $remoteAddress
    ) {
    }

    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        if (!$this->config->isEnabled($storeId)) {
            throw new GraphQlInputException(__('Back in stock alerts are disabled.'));
        }

        $sku = trim((string)($args['input']['sku'] ?? ''));
        if ($sku === '') {
            throw new GraphQlInputException(__('"sku" is required.'));
        }

        $customerId = null;
        if ($context->getExtensionAttributes()->getIsCustomer()) {
            // Logged-in customers always use their account email.
            $customerId = (int)$context->getUserId();
            $email = $this->customerRepository->getById($customerId)->getEmail();
        } else {
            if (!$this->config->isGuestAllowed($storeId)) {
                throw new GraphQlAuthorizationException(__('Please sign in to subscribe to stock alerts.'));
            }
            $email = trim((string)($args['input']['email'] ?? ''));
            if ($email === '') {
                throw new GraphQlInputException(__('"email" is required for guests.'));
            }
            $ip = (string)$this->remoteAddress->getRemoteAddress();
            if (!$this->rateLimiter->hit('guest|' . $ip, $this->config->getGuestRateLimit($storeId))) {
                throw new GraphQlInputException(__('Too many requests. Please try again later.'));
            }
        }

        try {
            $subscription = $this->subscriptionManagement->subscribe($sku, $email, $storeId, $customerId);
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }

        return $this->formatter->format($subscription);
    }
}
