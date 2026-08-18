<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;

class Notice extends Template
{
    public function __construct(
        Context $context,
        private readonly WarrantyNoticeResolverInterface $noticeResolver,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getNotice(): ?WarrantyNoticeDataInterface
    {
        return $this->noticeResolver->resolve();
    }
}
