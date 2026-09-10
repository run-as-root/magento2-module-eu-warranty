<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Plugin;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\OrderSender;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\EmailDisplayMode;
use RunAsRoot\EuWarranty\Model\Email\PendingPdfAttachment;

/**
 * Marks the Warranty Notice PDF as pending for attachment for the duration of a single
 * order confirmation send only (including any "send copy to" recipients), so
 * {@see AttachPendingPdfToTransport} can pick it up once the mail transport is actually
 * built.
 */
class AddWarrantyNoticePdfToOrderEmail
{
    public function __construct(
        private readonly WarrantyNoticeResolverInterface $resolver,
        private readonly PendingPdfAttachment $pendingPdfAttachment,
    ) {
    }

    /**
     * @param OrderSender $subject
     * @param callable $proceed
     * @param Order $order
     * @param bool $forceSyncMode
     * @return bool
     */
    public function aroundSend(OrderSender $subject, callable $proceed, Order $order, $forceSyncMode = false)
    {
        $notice = $this->resolver->resolve((int) $order->getStoreId());

        $isPdfMode = $notice->isEmailEnabled() && $notice->getEmailDisplayMode() === EmailDisplayMode::PDF;

        if ($isPdfMode && $notice->getPdfFilePath() !== '') {
            $fileName = sprintf('%s.pdf', $notice->getPdfFileName());
            $this->pendingPdfAttachment->set($notice->getPdfFilePath(), $fileName);
        }

        try {
            return $proceed($order, $forceSyncMode);
        } finally {
            $this->pendingPdfAttachment->clear();
        }
    }
}
