<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Theme\Block\Html\Title;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\Config;

/**
 * Standalone Warranty Notice page at /eu-warranty. Linked to manually from the footer
 * (e.g. via the CMS editor) - there is no automatic footer link.
 */
class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly WarrantyNoticeResolverInterface $noticeResolver,
        private readonly PageFactory $resultPageFactory,
        private readonly ResultFactory $resultFactory,
        private readonly Config $config,
    ) {
    }

    public function execute(): ResultInterface
    {
        $notice = $this->noticeResolver->resolve();

        if (!$notice->isPageEnabled()) {
            /** @var Forward $result */
            $result = $this->resultFactory->create(ResultFactory::TYPE_FORWARD);
            $result->forward('noroute');

            return $result;
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set($this->config->getPageMetaTitle() ?: (string) __('Legal Guarantee'));

        $titleBlock = $resultPage->getLayout()->getBlock('page.main.title');

        if ($titleBlock instanceof Title) {
            $titleBlock->setPageTitle($this->config->getPageHeading() ?: (string) __('Legal Guarantee'));
        }

        return $resultPage;
    }
}
