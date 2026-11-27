<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\ViewModel;

use Magento\Catalog\Model\Product;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Model\Config;

/**
 * Output must not depend on the logged-in customer: product pages are full-page cached.
 * Customer-specific behaviour lives in the JS component.
 */
class ProductNotify implements ArgumentInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    public function canShow(?Product $product): bool
    {
        return $product !== null
            && $this->config->isEnabled($this->getStoreId())
            && !$product->isComposite()
            && !$product->isSalable();
    }

    public function isGuestAllowed(): bool
    {
        return $this->config->isGuestAllowed($this->getStoreId());
    }

    public function getPostUrl(): string
    {
        return $this->urlBuilder->getUrl('backinstock/subscription/subscribe');
    }

    public function getLoginUrl(): string
    {
        return $this->urlBuilder->getUrl('customer/account/login');
    }

    private function getStoreId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }
}
