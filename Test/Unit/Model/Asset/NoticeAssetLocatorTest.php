<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Model\Asset;

use Magento\Framework\App\Area;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\File as AssetFile;
use Magento\Framework\View\Asset\Repository;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Theme\Model\Design as DesignChange;
use Magento\Theme\Model\DesignFactory as DesignChangeFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;

class NoticeAssetLocatorTest extends TestCase
{
    private Repository&Stub $assetRepository;
    private File&MockObject $fileDriver;
    private StoreManagerInterface&Stub $storeManager;
    private DesignInterface&Stub $design;
    private DesignChangeFactory&Stub $designChangeFactory;
    private NoticeAssetLocator $locator;

    protected function setUp(): void
    {
        $this->assetRepository = $this->createStub(Repository::class);
        $this->fileDriver = $this->createMock(File::class);
        $this->storeManager = $this->createStub(StoreManagerInterface::class);
        $this->design = $this->createStub(DesignInterface::class);
        $this->designChangeFactory = $this->createStub(DesignChangeFactory::class);
        $this->locator = $this->createLocator('/magento/app/code/RunAsRoot/EuWarranty');
    }

    private function createLocator(?string $moduleDir): NoticeAssetLocator
    {
        $registrar = $this->createStub(ComponentRegistrarInterface::class);
        $registrar->method('getPath')->willReturnMap([[ComponentRegistrar::MODULE, 'RunAsRoot_EuWarranty', $moduleDir]]);

        return new NoticeAssetLocator(
            $this->assetRepository,
            $registrar,
            $this->fileDriver,
            $this->storeManager,
            $this->design,
            $this->designChangeFactory
        );
    }

    public function testGetFrontendAssetUrlReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->expects(self::once())->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/images/notice/de.svg')
            ->willReturn(false);

        self::assertNull($this->locator->getFrontendAssetUrl('de', 5));
    }

    public function testPageAndEmailUseTheRequestedStoresDesignLocaleAndStaticHost(): void
    {
        $this->checkAssetUrls(null, 7);
    }

    public function testScheduledDesignTakesPrecedenceOverTheConfiguredTheme(): void
    {
        $this->checkAssetUrls('8', '8');
    }

    private function checkAssetUrls(?string $scheduledTheme, int|string $expectedTheme): void
    {
        $this->fileDriver->expects(self::exactly(2))->method('isExists')->willReturn(true);
        $store = $this->createStub(Store::class);
        $store->method('getConfig')->willReturnMap([['general/locale/code', 'fr_FR']]);
        $store->method('getBaseUrl')->willReturnMap([[UrlInterface::URL_TYPE_STATIC, null, 'https://cdn.example/']]);
        $this->storeManager->method('getStore')->willReturnMap([[5, $store]]);

        $this->design->method('getConfigurationDesignTheme')->willReturnMap([[Area::AREA_FRONTEND, ['store' => 5], 7]]);
        $change = $this->createMock(DesignChange::class);
        $change->expects(self::atLeastOnce())->method('loadChange')->with(5)->willReturnSelf();
        $change->method('getData')->willReturnMap([['design', null, $scheduledTheme]]);
        $this->designChangeFactory->method('create')->willReturn($change);

        $params = ['area' => Area::AREA_FRONTEND, 'themeId' => $expectedTheme, 'locale' => 'fr_FR'];
        $page = $this->createStub(AssetFile::class);
        $page->method('getPath')->willReturn('notice/de.svg');
        $email = $this->createStub(AssetFile::class);
        $email->method('getPath')->willReturn('notice/email/de.png');
        $this->assetRepository->method('createAsset')->willReturnMap([
            ['RunAsRoot_EuWarranty::images/notice/de.svg', $params, $page],
            ['RunAsRoot_EuWarranty::images/notice/email/de.png', $params, $email],
        ]);

        self::assertSame('https://cdn.example/notice/de.svg', $this->locator->getFrontendAssetUrl('de', 5));
        self::assertSame('https://cdn.example/notice/email/de.png', $this->locator->getEmailAssetUrl('de', 5));
    }

    public function testGetEmailAssetUrlReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->expects(self::once())->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/images/notice/email/de.png')
            ->willReturn(false);

        self::assertNull($this->locator->getEmailAssetUrl('de', 5));
    }

    public function testGetNoticePdfPathReturnsNullWhenFileIsMissing(): void
    {
        $this->fileDriver->expects(self::once())->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf')
            ->willReturn(false);

        self::assertNull($this->locator->getNoticePdfPath('de'));
    }

    public function testGetNoticePdfPathReturnsPathWhenFileExists(): void
    {
        $this->fileDriver->expects(self::once())->method('isExists')
            ->with('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf')
            ->willReturn(true);

        self::assertSame(
            '/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf',
            $this->locator->getNoticePdfPath('de')
        );
    }

    public function testGetNoticePdfPathReturnsNullWhenModuleDirIsUnknown(): void
    {
        $this->fileDriver->expects(self::never())->method('isExists');
        self::assertNull($this->createLocator(null)->getNoticePdfPath('de'));
    }

    public function testAssetUrlReturnsNullWhenModuleDirIsUnknown(): void
    {
        $this->fileDriver->expects(self::never())->method('isExists');
        self::assertNull($this->createLocator(null)->getFrontendAssetUrl('de', 5));
    }
}
