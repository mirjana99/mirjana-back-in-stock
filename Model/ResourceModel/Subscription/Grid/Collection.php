<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\ResourceModel\Subscription\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Admin grid collection with the product SKU joined in.
 */
class Collection extends SearchResult
{
    protected function _initSelect()
    {
        parent::_initSelect();

        $this->getSelect()->joinLeft(
            ['product' => $this->getTable('catalog_product_entity')],
            'product.entity_id = main_table.product_id',
            ['sku' => 'product.sku']
        );

        // Both tables have created_at, so qualify filters explicitly.
        $this->addFilterToMap('sku', 'product.sku');
        $this->addFilterToMap('created_at', 'main_table.created_at');
        $this->addFilterToMap('subscription_id', 'main_table.subscription_id');

        return $this;
    }
}
