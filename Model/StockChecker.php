<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Uses the legacy stock (default stock). For MSI multi-source setups,
 * swap this class for one based on IsProductSalableInterface.
 */
class StockChecker
{
    public function __construct(
        private readonly StockRegistryInterface $stockRegistry,
        private readonly StockConfigurationInterface $stockConfiguration,
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    public function isInStock(int $productId, int $websiteId): bool
    {
        return (bool)$this->stockRegistry->getStockItem($productId, $websiteId)->getIsInStock();
    }

    /**
     * Returns the subset of ids that are in stock, using a single query.
     *
     * @param int[] $productIds
     * @return int[]
     */
    public function filterInStock(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('cataloginventory_stock_item'), ['product_id'])
            ->where('product_id IN (?)', $productIds)
            ->where('is_in_stock = ?', 1)
            ->where('website_id = ?', $this->stockConfiguration->getDefaultScopeId());

        return array_map('intval', $connection->fetchCol($select));
    }
}
