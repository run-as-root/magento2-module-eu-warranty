<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

use Magento\Store\Model\StoreManagerInterface;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterfaceFactory;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;

class WarrantyNoticeResolver implements WarrantyNoticeResolverInterface
{
    private const FULL_TEXT_URL_TEMPLATE
        = 'https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_%s.htm';

    /** @var array<int, WarrantyNoticeDataInterface|null> */
    private array $cache = [];

    public function __construct(
        private readonly Config $config,
        private readonly NoticeAssetLocator $assetLocator,
        private readonly StoreManagerInterface $storeManager,
        private readonly WarrantyNoticeDataInterfaceFactory $dataFactory
    ) {
    }

    public function resolve(?int $storeId = null): ?WarrantyNoticeDataInterface
    {
        $storeId ??= (int) $this->storeManager->getStore()->getId();

        if (!array_key_exists($storeId, $this->cache)) {
            $this->cache[$storeId] = $this->doResolve($storeId);
        }

        return $this->cache[$storeId];
    }

    private function doResolve(int $storeId): ?WarrantyNoticeDataInterface
    {
        if (!$this->config->isEnabled($storeId)) {
            return null;
        }

        $language = $this->config->getLanguage($storeId);

        if ($language === '') {
            return null;
        }

        $fullTextUrl = sprintf(self::FULL_TEXT_URL_TEMPLATE, $language);

        $frontendAssetUrl = $this->assetLocator->getFrontendAssetUrl($language, $storeId);

        if ($frontendAssetUrl === null) {
            return null;
        }

        $showInEmail = $this->config->isShownInEmail($storeId);
        $emailAssetUrl = $this->assetLocator->getEmailAssetUrl($language, $storeId);

        if ($showInEmail && $emailAssetUrl === null) {
            return null;
        }

        return $this->dataFactory->create([
            'language' => $language,
            'frontendAssetUrl' => $frontendAssetUrl,
            'emailAssetUrl' => $emailAssetUrl ?? '',
            'fullTextUrl' => $fullTextUrl,
            'emailSectionTitle' => $this->config->getEmailSectionTitle($storeId) ?: (string) __('Legal Guarantee'),
            'shownInEmail' => $showInEmail,
        ]);
    }
}
