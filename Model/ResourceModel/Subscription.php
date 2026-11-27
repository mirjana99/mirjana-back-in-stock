<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model\ResourceModel;

use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;

class Subscription extends AbstractDb
{
    public const TABLE = 'mirjana_back_in_stock';

    protected function _construct(): void
    {
        $this->_init(self::TABLE, SubscriptionInterface::SUBSCRIPTION_ID);
    }

    /**
     * @return int[]
     */
    public function getPendingProductIds(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->distinct()
            ->from($this->getMainTable(), [SubscriptionInterface::PRODUCT_ID])
            ->where(SubscriptionInterface::STATUS . ' = ?', SubscriptionInterface::STATUS_PENDING);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Which of the given SKUs the customer has a pending alert for, in one query.
     *
     * @param string[] $skus
     * @return string[]
     */
    public function getSubscribedSkus(int $customerId, int $websiteId, array $skus): array
    {
        if (!$skus) {
            return [];
        }

        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(['main_table' => $this->getMainTable()], [])
            ->join(
                ['product' => $this->getTable('catalog_product_entity')],
                'product.entity_id = main_table.product_id',
                ['sku']
            )
            ->where('main_table.' . SubscriptionInterface::CUSTOMER_ID . ' = ?', $customerId)
            ->where('main_table.' . SubscriptionInterface::WEBSITE_ID . ' = ?', $websiteId)
            ->where('main_table.' . SubscriptionInterface::STATUS . ' = ?', SubscriptionInterface::STATUS_PENDING)
            ->where('product.sku IN (?)', $skus);

        return $connection->fetchCol($select);
    }

    public function countPendingByEmail(string $email): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['COUNT(*)'])
            ->where(SubscriptionInterface::EMAIL . ' = ?', $email)
            ->where(SubscriptionInterface::STATUS . ' = ?', SubscriptionInterface::STATUS_PENDING);

        return (int)$connection->fetchOne($select);
    }

    /**
     * @param int[] $ids
     */
    public function markNotified(array $ids, string $notifiedAt): void
    {
        if (!$ids) {
            return;
        }
        $this->getConnection()->update(
            $this->getMainTable(),
            [
                SubscriptionInterface::STATUS => SubscriptionInterface::STATUS_NOTIFIED,
                SubscriptionInterface::NOTIFIED_AT => $notifiedAt,
            ],
            [SubscriptionInterface::SUBSCRIPTION_ID . ' IN (?)' => $ids]
        );
    }

    /**
     * Counts a failed send; after $maxAttempts the alert is marked failed and leaves the queue.
     *
     * @param int[] $ids
     */
    public function registerFailedAttempts(array $ids, int $maxAttempts): void
    {
        if (!$ids) {
            return;
        }
        // Status is set first: MySQL evaluates single-table UPDATE assignments left to right.
        $this->getConnection()->update(
            $this->getMainTable(),
            [
                SubscriptionInterface::STATUS => new Expression(sprintf(
                    'IF(%1$s + 1 >= %2$d, %3$d, %4$s)',
                    SubscriptionInterface::ATTEMPTS,
                    $maxAttempts,
                    SubscriptionInterface::STATUS_FAILED,
                    SubscriptionInterface::STATUS
                )),
                SubscriptionInterface::ATTEMPTS => new Expression(SubscriptionInterface::ATTEMPTS . ' + 1'),
            ],
            [SubscriptionInterface::SUBSCRIPTION_ID . ' IN (?)' => $ids]
        );
    }

    /**
     * @return int Number of deleted rows
     */
    public function deleteNotifiedBefore(string $date): int
    {
        return $this->getConnection()->delete(
            $this->getMainTable(),
            [
                SubscriptionInterface::STATUS . ' = ?' => SubscriptionInterface::STATUS_NOTIFIED,
                SubscriptionInterface::NOTIFIED_AT . ' < ?' => $date,
            ]
        );
    }

    /**
     * Pending alerts for products that never came back, and failed ones.
     *
     * @return int Number of deleted rows
     */
    public function deleteUnsentBefore(string $date): int
    {
        return $this->getConnection()->delete(
            $this->getMainTable(),
            [
                SubscriptionInterface::STATUS . ' IN (?)' => [
                    SubscriptionInterface::STATUS_PENDING,
                    SubscriptionInterface::STATUS_FAILED,
                ],
                SubscriptionInterface::CREATED_AT . ' < ?' => $date,
            ]
        );
    }
}
