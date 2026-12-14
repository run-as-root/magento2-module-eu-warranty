<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\Data\OrderInterface;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\EmailDisplayMode;

/**
 * Adds a `warranty_notice` template variable to registered-customer and guest order
 * confirmation emails, for templates that reference it directly, e.g.:
 *
 * {{var warranty_notice.image_url}}
 * {{var warranty_notice.full_text_url}}
 *
 * Templates that use the `eu_warranty_email_notice` layout handle instead do not
 * depend on this observer, since the layout block resolves the Notice itself.
 */
class AddWarrantyNoticeToOrderEmailVars implements ObserverInterface
{
    public function __construct(
        private readonly WarrantyNoticeResolverInterface $resolver,
    ) {
    }

    public function execute(Observer $observer): void
    {
        $transportObject = $observer->getEvent()->getData('transportObject');

        if (!$transportObject instanceof DataObject) {
            return;
        }

        $order = $transportObject->getData('order');
        $storeId = $order instanceof OrderInterface ? (int) $order->getStoreId() : null;

        $notice = $this->resolver->resolve($storeId);

        // Magento resolves nested directives even when the outer {{depend}} is false.
        $enabled = $notice->isEmailEnabled();

        $transportObject->setData('warranty_notice', [
            'enabled' => $enabled,
            'html' => $enabled && $notice->getEmailDisplayMode() === EmailDisplayMode::HTML,
            'pdf' => $enabled && $notice->getEmailDisplayMode() === EmailDisplayMode::PDF,
            'image_url' => $enabled ? $notice->getEmailAssetUrl() : '',
            'full_text_url' => $enabled ? $notice->getFullTextUrl() : '',
        ]);
    }
}
