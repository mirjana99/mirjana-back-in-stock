<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Controller\Adminhtml\Subscription;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mirjana_BackInStock::subscriptions';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Page
    {
        $page = $this->pageFactory->create();
        $page->setActiveMenu('Mirjana_BackInStock::subscriptions');
        $page->getConfig()->getTitle()->prepend(__('Back In Stock Alerts'));
        return $page;
    }
}
