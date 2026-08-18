<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model\Asset;

use Magento\Framework\App\Area;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\View\Asset\Repository;
use Magento\Store\Model\App\Emulation;

class NoticeAssetLocator
{
    private const MODULE_NAME = 'RunAsRoot_EuWarranty';
    private const FRONTEND_ASSET_PATH = 'images/notice/%s.svg';
    private const EMAIL_ASSET_PATH = 'images/notice/email/%s.png';

    public function __construct(
        private readonly Repository $assetRepository,
        private readonly ComponentRegistrarInterface $componentRegistrar,
        private readonly File $fileDriver,
        private readonly Emulation $appEmulation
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

    private function resolveAssetUrl(string $relativePath, int $storeId): ?string
    {
        if (!$this->assetExists($relativePath)) {
            return null;
        }

        $this->appEmulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);

        try {
            return $this->assetRepository->createAsset(self::MODULE_NAME . '::' . $relativePath)->getUrl();
        } finally {
            $this->appEmulation->stopEnvironmentEmulation();
        }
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
