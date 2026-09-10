<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Model\Asset;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\View\Asset\File as AssetFile;
use Magento\Framework\View\Asset\Repository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;

class NoticeAssetLocatorTest extends TestCase
{
    private Repository&MockObject $assetRepository;
    private ComponentRegistrarInterface&MockObject $componentRegistrar;
    private File&MockObject $fileDriver;
    private NoticeAssetLocator $locator;

    protected function setUp(): void
    {
        $this->assetRepository = $this->createMock(Repository::class);
        $this->componentRegistrar = $this->createMock(ComponentRegistrarInterface::class);
        $this->fileDriver = $this->createMock(File::class);

        $this->locator = new NoticeAssetLocator(
            $this->assetRepository,
            $this->componentRegistrar,
            $this->fileDriver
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

        self::assertSame(
            'https://shop.example.com/static/notice/de.svg',
            $this->locator->getFrontendAssetUrl('de', 5)
        );
    }

    public function testGetEmailAssetUrlReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/images/notice/email/de.png')
            ->willReturn(false);

        self::assertNull($this->locator->getEmailAssetUrl('de', 5));
    }

    public function testGetNoticePdfPathReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf')
            ->willReturn(false);

        self::assertNull($this->locator->getNoticePdfPath('de'));
    }

    public function testGetNoticePdfPathReturnsPathWhenFileExists(): void
    {
        $this->fileDriver->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf')
            ->willReturn(true);

        self::assertSame(
            '/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf',
            $this->locator->getNoticePdfPath('de')
        );
    }

    public function testGetNoticePdfPathReturnsNullWhenModuleDirIsUnknown(): void
    {
        $componentRegistrar = $this->createMock(ComponentRegistrarInterface::class);
        $componentRegistrar->method('getPath')->willReturn(null);

        $locator = new NoticeAssetLocator(
            $this->assetRepository,
            $componentRegistrar,
            $this->fileDriver
        );

        self::assertNull($locator->getNoticePdfPath('de'));
    }

    public function testAssetUrlReturnsNullWhenModuleDirIsUnknown(): void
    {
        $componentRegistrar = $this->createMock(ComponentRegistrarInterface::class);
        $componentRegistrar->method('getPath')->willReturn(null);

        $locator = new NoticeAssetLocator(
            $this->assetRepository,
            $componentRegistrar,
            $this->fileDriver
        );

        self::assertNull($locator->getFrontendAssetUrl('de', 5));
    }
}
