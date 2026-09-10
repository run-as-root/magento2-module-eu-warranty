<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model\Asset;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\View\Asset\Repository;

class NoticeAssetLocator
{
    private const MODULE_NAME = 'RunAsRoot_EuWarranty';
    private const FRONTEND_ASSET_PATH = 'images/notice/%s.svg';
    private const EMAIL_ASSET_PATH = 'images/notice/email/%s.png';
    private const PDF_ASSET_PATH = 'pdf/notice/%s.pdf';

    public function __construct(
        private readonly Repository $assetRepository,
        private readonly ComponentRegistrarInterface $componentRegistrar,
        private readonly File $fileDriver,
    ) {
    }

    public function getFrontendAssetUrl(string $language, int $storeId): ?string
    {
        return $this->resolveAssetUrl(sprintf(self::FRONTEND_ASSET_PATH, $language), $storeId);
    }

    public function getEmailAssetUrl(string $language, int $storeId): ?string
    {
        return $this->resolveAssetUrl(sprintf(self::EMAIL_ASSET_PATH, $language), $storeId);
    }

    public function getNoticePdfPath(string $language): ?string
    {
        $relativePath = sprintf(self::PDF_ASSET_PATH, $language);

        if (!$this->assetExists($relativePath)) {
            return null;
        }

        $moduleDir = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, self::MODULE_NAME);

        return $moduleDir . '/view/frontend/web/' . $relativePath;
    }

    private function resolveAssetUrl(string $relativePath, int $storeId): ?string
    {
        if (!$this->assetExists($relativePath)) {
            return null;
        }

        return $this->assetRepository->createAsset(self::MODULE_NAME . '::' . $relativePath)->getUrl();
    }

    private function assetExists(string $relativePath): bool
    {
        $moduleDir = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, self::MODULE_NAME);

        if ($moduleDir === null) {
            return false;
        }

        return $this->fileDriver->isExists($moduleDir . '/view/frontend/web/' . $relativePath);
    }
}
