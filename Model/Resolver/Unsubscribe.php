<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Mirjana\BackInStock\Api\SubscriptionManagementInterface;

class Unsubscribe implements ResolverInterface
{
    public function __construct(
        private readonly SubscriptionManagementInterface $subscriptionManagement
    ) {
    }

    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $id = isset($args['input']['id']) ? (int)$args['input']['id'] : null;
        $token = trim((string)($args['input']['token'] ?? ''));

        if (($id === null) === ($token === '')) {
            throw new GraphQlInputException(__('Provide either "id" or "token".'));
        }

        try {
            if ($id !== null) {
                if (!$context->getExtensionAttributes()->getIsCustomer()) {
                    throw new GraphQlAuthorizationException(__('The current customer isn\'t authorized.'));
                }
                return $this->subscriptionManagement->unsubscribeForCustomer($id, (int)$context->getUserId());
            }
            return $this->subscriptionManagement->unsubscribeByToken($token);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        } catch (GraphQlAuthorizationException $e) {
            throw $e;
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }
    }
}
