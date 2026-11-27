<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Cron;

use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\Notifier;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;
use Mirjana\BackInStock\Model\ResourceModel\Subscription\CollectionFactory;
use Mirjana\BackInStock\Model\StockChecker;

class SendAlerts
{
    private const PRODUCT_CHUNK = 1000;
    // Caps emails per run so a popular product doesn't flood the mail server.
    private const MAX_EMAILS_PER_RUN = 1000;
    // After this many failed sends (e.g. invalid address) the alert stops blocking the queue.
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly SubscriptionResource $subscriptionResource,
        private readonly CollectionFactory $collectionFactory,
        private readonly StockChecker $stockChecker,
        private readonly Notifier $notifier,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly DateTime $dateTime
    ) {
    }

    public function execute(): void
    {
        $storeIds = $this->getEnabledStoreIds();
        if (!$storeIds) {
            return;
        }

        $remaining = self::MAX_EMAILS_PER_RUN;

        foreach (array_chunk($this->subscriptionResource->getPendingProductIds(), self::PRODUCT_CHUNK) as $chunk) {
            $inStock = $this->stockChecker->filterInStock($chunk);
            if (!$inStock) {
                continue;
            }

            $collection = $this->collectionFactory->create()
                ->addFieldToFilter(SubscriptionInterface::PRODUCT_ID, ['in' => $inStock])
                ->addFieldToFilter(SubscriptionInterface::STORE_ID, ['in' => $storeIds])
                ->addFieldToFilter(SubscriptionInterface::STATUS, SubscriptionInterface::STATUS_PENDING)
                ->setOrder(SubscriptionInterface::SUBSCRIPTION_ID, 'ASC')
                ->setPageSize($remaining);

            $byStore = [];
            foreach ($collection as $subscription) {
                $byStore[$subscription->getStoreId()][] = $subscription;
            }

            foreach ($byStore as $storeId => $subscriptions) {
                $sent = $this->notifier->notifyStore($storeId, $subscriptions);
                $this->subscriptionResource->markNotified($sent, $this->dateTime->gmtDate());

                // If nothing went out, the mail server is the likely problem, not the addresses.
                if ($sent) {
                    $all = array_map(static fn($s) => (int)$s->getSubscriptionId(), $subscriptions);
                    $this->subscriptionResource->registerFailedAttempts(
                        array_values(array_diff($all, $sent)),
                        self::MAX_ATTEMPTS
                    );
                }
            }

            $remaining -= $collection->count();
            if ($remaining <= 0) {
                return;
            }
        }
    }

    /**
     * @return int[]
     */
    private function getEnabledStoreIds(): array
    {
        $ids = [];
        foreach ($this->storeManager->getStores() as $store) {
            if ($this->config->isEnabled((int)$store->getId())) {
                $ids[] = (int)$store->getId();
            }
        }
        return $ids;
    }
}
