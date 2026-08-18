<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Model\Asset;

use Magento\Framework\App\Area;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\View\Asset\File as AssetFile;
use Magento\Framework\View\Asset\Repository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;
use Magento\Store\Model\App\Emulation;

class NoticeAssetLocatorTest extends TestCase
{
    private Repository&MockObject $assetRepository;
    private ComponentRegistrarInterface&MockObject $componentRegistrar;
    private File&MockObject $fileDriver;
    private Emulation&MockObject $appEmulation;
    private NoticeAssetLocator $locator;

    protected function setUp(): void
    {
        $this->assetRepository = $this->createMock(Repository::class);
        $this->componentRegistrar = $this->createMock(ComponentRegistrarInterface::class);
        $this->fileDriver = $this->createMock(File::class);
        $this->appEmulation = $this->createMock(Emulation::class);

        $this->locator = new NoticeAssetLocator(
            $this->assetRepository,
            $this->componentRegistrar,
            $this->fileDriver,
            $this->appEmulation
        );

        $this->componentRegistrar->method('getPath')
            ->with(ComponentRegistrar::MODULE, 'RunAsRoot_EuWarranty')
            ->willReturn('/magento/app/code/RunAsRoot/EuWarranty');
    }

    public function testGetFrontendAssetUrlReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/images/notice/de.svg')
            ->willReturn(false);

        $this->appEmulation->expects(self::never())->method('startEnvironmentEmulation');

        self::assertNull($this->locator->getFrontendAssetUrl('de', 5));
    }

    public function testGetFrontendAssetUrlReturnsUrlWhenFileExists(): void
    {
        $this->fileDriver->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/images/notice/de.svg')
            ->willReturn(true);

        $asset = $this->createMock(AssetFile::class);
        $asset->method('getUrl')->willReturn('https://shop.example.com/static/notice/de.svg');

        $this->assetRepository->method('createAsset')
            ->with('RunAsRoot_EuWarranty::images/notice/de.svg')
            ->willReturn($asset);

        $this->appEmulation->expects(self::once())->method('startEnvironmentEmulation')
            ->with(5, Area::AREA_FRONTEND, true);
        $this->appEmulation->expects(self::once())->method('stopEnvironmentEmulation');

        self::assertSame(
            'https://shop.example.com/static/notice/de.svg',
            $this->locator->getFrontendAssetUrl('de', 5)
        );
    }

    public function testGetFrontendAssetUrlStopsEmulationWhenAssetRepositoryThrows(): void
    {
        $this->fileDriver->method('isExists')->willReturn(true);
        $this->assetRepository->method('createAsset')->willThrowException(new \RuntimeException('boom'));

        $this->appEmulation->expects(self::once())->method('stopEnvironmentEmulation');

        $this->expectException(\RuntimeException::class);

        $this->locator->getFrontendAssetUrl('de', 5);
    }

    public function testGetEmailAssetUrlReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/images/notice/email/de.png')
            ->willReturn(false);

        self::assertNull($this->locator->getEmailAssetUrl('de', 5));
    }

    public function testAssetUrlReturnsNullWhenModuleDirIsUnknown(): void
    {
        $componentRegistrar = $this->createMock(ComponentRegistrarInterface::class);
        $componentRegistrar->method('getPath')->willReturn(null);

        $locator = new NoticeAssetLocator(
            $this->assetRepository,
            $componentRegistrar,
            $this->fileDriver,
            $this->appEmulation
        );

        self::assertNull($locator->getFrontendAssetUrl('de', 5));
    }
}
