<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Block\Email;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Sales\Api\OrderRepositoryInterface;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;

/**
 * Root block of the `eu_warranty_email_notice` layout handle, used from order
 * confirmation email templates via:
 *
 * {{layout handle="eu_warranty_email_notice" order_id=$order_id area="frontend"}}
 */
class Notice extends Template
{
    public function __construct(
        Context $context,
        private readonly WarrantyNoticeResolverInterface $noticeResolver,
        private readonly OrderRepositoryInterface $orderRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getNotice(): ?WarrantyNoticeDataInterface
    {
        $notice = $this->noticeResolver->resolve($this->getOrderStoreId());

        return $notice !== null && $notice->isShownInEmail() ? $notice : null;
    }

    private function getOrderStoreId(): ?int
    {
        $orderId = $this->getData('order_id');

        if (!$orderId) {
            return null;
        }

        try {
            return (int) $this->orderRepository->get((int) $orderId)->getStoreId();
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    protected function _toHtml(): string
    {
        return $this->getNotice() !== null ? parent::_toHtml() : '';
    }
}
