<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

use Magento\Framework\App\Area;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterfaceFactory;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;

class WarrantyNoticeResolver implements WarrantyNoticeResolverInterface
{
    private const FULL_TEXT_URL_TEMPLATE
        = 'https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_%s.htm';

    /** @var array<int, WarrantyNoticeDataInterface> */
    private array $cache = [];

    public function __construct(
        private readonly Config $config,
        private readonly NoticeAssetLocator $assetLocator,
        private readonly StoreManagerInterface $storeManager,
        private readonly WarrantyNoticeDataInterfaceFactory $dataFactory,
        private readonly Emulation $appEmulation,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function resolve(?int $storeId = null): WarrantyNoticeDataInterface
    {
        $storeId ??= (int) $this->storeManager->getStore()->getId();

        if (!array_key_exists($storeId, $this->cache)) {
            $this->appEmulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);

            try {
                $this->cache[$storeId] = $this->doResolve($storeId);
            } finally {
                $this->appEmulation->stopEnvironmentEmulation();
            }
        }

        return $this->cache[$storeId];
    }

    private function doResolve(int $storeId): WarrantyNoticeDataInterface
    {
        $language = $this->config->getLanguage($storeId);
        $fullTextUrl = sprintf(self::FULL_TEXT_URL_TEMPLATE, $language);

        $page = $this->resolvePageInfo($language, $storeId);
        $email = $this->resolveEmailInfo($language, $storeId);

        return $this->dataFactory->create([
            'language' => $language,
            'pageEnabled' => $page['enabled'],
            'frontendAssetUrl' => $page['frontendAssetUrl'],
            'fullTextUrl' => $fullTextUrl,
            'emailEnabled' => $email['enabled'],
            'emailDisplayMode' => $email['displayMode'],
            'emailAssetUrl' => $email['emailAssetUrl'],
            'pdfFilePath' => $email['pdfFilePath'],
            'pdfFileName' => $email['pdfFileName'],
        ]);
    }

    /**
     * @return array{
     *     enabled: bool,
     *     frontendAssetUrl: string,
     * }
     */
    private function resolvePageInfo(string $language, int $storeId): array
    {
        $isEnabled = $this->config->isPageEnabled($storeId);

        if (!$isEnabled) {
            return [
                'enabled' => false,
                'frontendAssetUrl' => '',
            ];
        }

        $frontendAssetUrl = $this->assetLocator->getFrontendAssetUrl($language, $storeId);

        if ($frontendAssetUrl === null) {
            $this->logAssetMissing('frontend asset', $language, $storeId);

            $isEnabled = false;
        }

        return [
            'enabled' => $isEnabled,
            'frontendAssetUrl' => $frontendAssetUrl ?? '',
        ];
    }

    /**
     * @return array{
     *     enabled: bool,
     *     displayMode: EmailDisplayMode,
     *     emailAssetUrl: string,
     *     pdfFilePath: string,
     *     pdfFileName: string,
     * }
     */
    private function resolveEmailInfo(string $language, int $storeId): array
    {
        $isEnabled = $this->config->isEmailEnabled($storeId);

        if (!$isEnabled) {
            return [
                'enabled' => false,
                'displayMode' => EmailDisplayMode::HTML,
                'emailAssetUrl' => '',
                'pdfFilePath' => '',
                'pdfFileName' => '',
            ];
        }

        $displayMode = $this->config->getEmailDisplayMode($storeId);
        $emailAssetUrl = $this->assetLocator->getEmailAssetUrl($language, $storeId);
        $pdfFilePath = $this->assetLocator->getNoticePdfPath($language);
        $pdfFileName = $this->config->getPdfFileName($storeId);

        if ($emailAssetUrl === null) {
            $this->logAssetMissing('email asset', $language, $storeId);

            $isEnabled = false;
        }

        if ($pdfFilePath === null) {
            $this->logAssetMissing('PDF asset', $language, $storeId);

            $isEnabled = false;
        }

        return [
            'enabled' => $isEnabled,
            'displayMode' => $displayMode,
            'emailAssetUrl' => $emailAssetUrl ?? '',
            'pdfFilePath' => $pdfFilePath ?? '',
            'pdfFileName' => $pdfFileName,
        ];
    }

    private function logAssetMissing(string $assetName, string $language, int $storeId): void
    {
        $this->logger->warning(
            sprintf('EU Warranty Notice: %s missing for "%s" (store #%d).', $assetName, $language, $storeId)
        );
    }
}
