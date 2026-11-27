<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Cron;

use Magento\Framework\Stdlib\DateTime\DateTime;
use Mirjana\BackInStock\Model\Config;
use Mirjana\BackInStock\Model\ResourceModel\Subscription as SubscriptionResource;

class Cleanup
{
    public function __construct(
        private readonly SubscriptionResource $subscriptionResource,
        private readonly Config $config,
        private readonly DateTime $dateTime
    ) {
    }

    public function execute(): void
    {
        $sentDays = $this->config->getCleanupDays();
        if ($sentDays > 0) {
            $this->subscriptionResource->deleteNotifiedBefore($this->daysAgo($sentDays));
        }

        $unsentDays = $this->config->getPendingLifetimeDays();
        if ($unsentDays > 0) {
            $this->subscriptionResource->deleteUnsentBefore($this->daysAgo($unsentDays));
        }
    }

    private function daysAgo(int $days): string
    {
        return $this->dateTime->gmtDate(null, strtotime("-{$days} days"));
    }
}
