<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\StoreManagerInterface;
use Mirjana\BackInStock\Api\Data\SubscriptionInterface;
use Psr\Log\LoggerInterface;

class Notifier
{
    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly StateInterface $inlineTranslation,
        private readonly Emulation $emulation,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config,
        private readonly ImageHelper $imageHelper,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Sends alerts for one store with a single emulation.
     *
     * @param SubscriptionInterface[] $subscriptions
     * @return int[] Ids of subscriptions that were sent
     */
    public function notifyStore(int $storeId, array $subscriptions): array
    {
        $sent = [];
        $products = [];

        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        $this->inlineTranslation->suspend();

        try {
            $store = $this->storeManager->getStore($storeId);
            $template = $this->config->getEmailTemplate($storeId);
            $identity = $this->config->getEmailIdentity($storeId);

            foreach ($subscriptions as $subscription) {
                try {
                    $productId = $subscription->getProductId();
                    $products[$productId] ??= $this->productRepository->getById($productId, false, $storeId);
                    $this->send($subscription, $products[$productId], $store, $template, $identity, $storeId);
                    $sent[] = (int)$subscription->getSubscriptionId();
                } catch (\Throwable $e) {
                    // Stays pending and is retried on the next run.
                    $this->logger->error(
                        'Back in stock alert failed for subscription ' . $subscription->getSubscriptionId(),
                        ['exception' => $e]
                    );
                }
            }
        } finally {
            $this->inlineTranslation->resume();
            $this->emulation->stopEnvironmentEmulation();
        }

        return $sent;
    }

    private function send(
        SubscriptionInterface $subscription,
        ProductInterface $product,
        $store,
        string $template,
        string $identity,
        int $storeId
    ): void {
        // Resolve everything that can fail before touching the shared builder.
        $recipient = $this->getRecipient($subscription);
        $vars = [
            'product_name' => $product->getName(),
            'product_url' => $product->getProductUrl(),
            'product_image_url' => $this->imageHelper->init($product, 'product_page_image_medium')->getUrl(),
            'store' => $store,
        ];

        $this->transportBuilder
            ->setTemplateIdentifier($template)
            ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
            ->setTemplateVars($vars)
            ->setFromByScope($identity, $storeId)
            ->addTo($recipient)
            ->getTransport()
            ->sendMessage();
    }

    /**
     * Customers may change their email after subscribing, so use the current account email.
     */
    private function getRecipient(SubscriptionInterface $subscription): string
    {
        $customerId = $subscription->getCustomerId();
        if ($customerId === null) {
            return $subscription->getEmail();
        }
        return (string)$this->customerRepository->getById($customerId)->getEmail();
    }
}
