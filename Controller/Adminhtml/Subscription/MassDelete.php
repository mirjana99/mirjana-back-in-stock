<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Controller\Adminhtml\Subscription;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Ui\Component\MassAction\Filter;
use Mirjana\BackInStock\Api\SubscriptionRepositoryInterface;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\CollectionFactory;

class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mirjana_BackInStock::subscriptions';

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly SubscriptionRepositoryInterface $subscriptionRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());
        $deleted = 0;

        foreach ($collection as $subscription) {
            $this->subscriptionRepository->delete($subscription);
            $deleted++;
        }

        $this->messageManager->addSuccessMessage(__('A total of %1 alert(s) have been deleted.', $deleted));

        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        return $redirect->setPath('*/*/');
    }
}
