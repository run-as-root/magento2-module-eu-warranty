<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Model;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterfaceFactory;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;
use RunAsRoot\EuWarranty\Model\Config;
use RunAsRoot\EuWarranty\Model\EmailDisplayMode;
use RunAsRoot\EuWarranty\Model\WarrantyNoticeData;
use RunAsRoot\EuWarranty\Model\WarrantyNoticeResolver;

class WarrantyNoticeResolverTest extends TestCase
{
    private Config&MockObject $config;
    private NoticeAssetLocator&MockObject $assetLocator;
    private StoreManagerInterface&MockObject $storeManager;
    private WarrantyNoticeDataInterfaceFactory&MockObject $dataFactory;
    private LoggerInterface&MockObject $logger;
    private WarrantyNoticeResolver $resolver;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->assetLocator = $this->createMock(NoticeAssetLocator::class);
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->dataFactory = $this->createMock(WarrantyNoticeDataInterfaceFactory::class);
        $this->dataFactory->method('create')->willReturnCallback(
            static fn (array $data) => new WarrantyNoticeData(
                $data['language'],
                $data['pageEnabled'],
                $data['frontendAssetUrl'],
                $data['fullTextUrl'],
                $data['emailEnabled'],
                $data['emailDisplayMode'],
                $data['emailAssetUrl'],
                $data['pdfFilePath'],
                $data['pdfFileName']
            )
        );
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->resolver = new WarrantyNoticeResolver(
            $this->config,
            $this->assetLocator,
            $this->storeManager,
            $this->dataFactory,
            $this->logger
        );
    }

    public function testResolveDisablesBothWhenNothingIsEnabled(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(false);
        $this->config->method('isEmailEnabled')->willReturn(false);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);
        $this->logger->expects(self::never())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertFalse($notice->isPageEnabled());
        self::assertFalse($notice->isEmailEnabled());
    }

    public function testResolveDisablesPageWhenFrontendAssetIsMissing(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(true);
        $this->assetLocator->method('getFrontendAssetUrl')->willReturn(null);
        $this->config->method('isEmailEnabled')->willReturn(false);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);
        $this->logger->expects(self::once())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertFalse($notice->isPageEnabled());
    }

    public function testResolveSucceedsWithPageOnlyWhenEmailIsDisabled(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->with(1)->willReturn(true);
        $this->assetLocator->method('getFrontendAssetUrl')->with('de', 1)
            ->willReturn('https://example.com/static/de.svg');
        $this->config->method('isEmailEnabled')->willReturn(false);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);
        $this->logger->expects(self::never())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertTrue($notice->isPageEnabled());
        self::assertSame('https://example.com/static/de.svg', $notice->getFrontendAssetUrl());
        self::assertSame(
            'https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_de.htm',
            $notice->getFullTextUrl()
        );
        self::assertFalse($notice->isEmailEnabled());
    }

    public function testResolveDisablesPageButKeepsEmailWhenFrontendAssetIsMissing(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(true);
        $this->assetLocator->method('getFrontendAssetUrl')->willReturn(null);
        $this->config->method('isEmailEnabled')->willReturn(true);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);
        $this->assetLocator->method('getEmailAssetUrl')->willReturn('https://example.com/static/email/de.png');
        $this->assetLocator->method('getNoticePdfPath')->willReturn('/pdf/de.pdf');
        $this->logger->expects(self::once())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertFalse($notice->isPageEnabled());
        self::assertTrue($notice->isEmailEnabled());
    }

    public function testResolveSucceedsWithEmailOnlyInHtmlModeWhenPageIsDisabled(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(false);
        $this->config->method('isEmailEnabled')->with(1)->willReturn(true);
        $this->config->method('getEmailDisplayMode')->with(1)->willReturn(EmailDisplayMode::HTML);
        $this->assetLocator->method('getEmailAssetUrl')->with('de', 1)
            ->willReturn('https://example.com/static/email/de.png');
        $this->assetLocator->method('getNoticePdfPath')->with('de')
            ->willReturn('/pdf/de.pdf');
        $this->logger->expects(self::never())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertFalse($notice->isPageEnabled());
        self::assertTrue($notice->isEmailEnabled());
        self::assertSame(EmailDisplayMode::HTML, $notice->getEmailDisplayMode());
        self::assertSame('https://example.com/static/email/de.png', $notice->getEmailAssetUrl());
    }

    public function testResolveDisablesEmailWhenEmailAssetIsMissing(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(false);
        $this->config->method('isEmailEnabled')->willReturn(true);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);
        $this->assetLocator->method('getEmailAssetUrl')->willReturn(null);
        $this->assetLocator->method('getNoticePdfPath')->willReturn('/pdf/de.pdf');
        $this->logger->expects(self::once())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertFalse($notice->isEmailEnabled());
    }

    public function testResolveSucceedsWithEmailOnlyInPdfModeWhenPageIsDisabled(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(false);
        $this->config->method('isEmailEnabled')->with(1)->willReturn(true);
        $this->config->method('getEmailDisplayMode')->with(1)->willReturn(EmailDisplayMode::PDF);
        $this->assetLocator->method('getEmailAssetUrl')->with('de', 1)
            ->willReturn('https://example.com/static/email/de.png');
        $this->assetLocator->method('getNoticePdfPath')->with('de')
            ->willReturn('/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf');
        $this->config->method('getPdfFileName')->with(1)->willReturn('eu-warranty');
        $this->logger->expects(self::never())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertTrue($notice->isEmailEnabled());
        self::assertSame(EmailDisplayMode::PDF, $notice->getEmailDisplayMode());
        self::assertSame(
            '/magento/app/code/RunAsRoot/EuWarranty/view/frontend/web/pdf/notice/de.pdf',
            $notice->getPdfFilePath()
        );
        self::assertSame('eu-warranty', $notice->getPdfFileName());
    }

    public function testResolveDisablesEmailWhenPdfAssetIsMissing(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(false);
        $this->config->method('isEmailEnabled')->willReturn(true);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::PDF);
        $this->assetLocator->method('getEmailAssetUrl')->willReturn('https://example.com/static/email/de.png');
        $this->assetLocator->method('getNoticePdfPath')->willReturn(null);
        $this->logger->expects(self::once())->method('warning');

        $notice = $this->resolver->resolve(1);

        self::assertFalse($notice->isEmailEnabled());
    }

    public function testResolveSucceedsWithBothPageAndEmailEnabled(): void
    {
        $this->config->method('getLanguage')->willReturn('de');
        $this->config->method('isPageEnabled')->willReturn(true);
        $this->assetLocator->method('getFrontendAssetUrl')->willReturn('https://example.com/static/de.svg');
        $this->config->method('isEmailEnabled')->willReturn(true);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::PDF);
        $this->assetLocator->method('getEmailAssetUrl')->willReturn('https://example.com/static/email/de.png');
        $this->assetLocator->method('getNoticePdfPath')->willReturn('/pdf/de.pdf');

        $notice = $this->resolver->resolve(1);

        self::assertTrue($notice->isPageEnabled());
        self::assertTrue($notice->isEmailEnabled());
    }

    public function testResolveUsesCorrectStoreViewLanguage(): void
    {
        $this->config->expects(self::once())->method('getLanguage')->with(5)->willReturn('fr');
        $this->config->method('isPageEnabled')->with(5)->willReturn(true);
        $this->assetLocator->method('getFrontendAssetUrl')->with('fr', 5)
            ->willReturn('https://example.com/static/fr.svg');
        $this->config->method('isEmailEnabled')->with(5)->willReturn(false);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);

        $notice = $this->resolver->resolve(5);

        self::assertSame('fr', $notice->getLanguage());
        self::assertSame(
            'https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_fr.htm',
            $notice->getFullTextUrl()
        );
    }

    public function testResolveFallsBackToCurrentStoreWhenStoreIdIsOmitted(): void
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(2);
        $this->storeManager->method('getStore')->willReturn($store);

        $this->config->expects(self::once())->method('getLanguage')->with(2)->willReturn('en');
        $this->config->method('isPageEnabled')->with(2)->willReturn(false);
        $this->config->method('isEmailEnabled')->with(2)->willReturn(false);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);

        $notice = $this->resolver->resolve();

        self::assertFalse($notice->isPageEnabled());
        self::assertFalse($notice->isEmailEnabled());
    }

    public function testResolveCachesResultPerStore(): void
    {
        $this->config->expects(self::once())->method('getLanguage')->with(1)->willReturn('en');
        $this->config->method('isPageEnabled')->willReturn(false);
        $this->config->method('isEmailEnabled')->willReturn(false);
        $this->config->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);

        $first = $this->resolver->resolve(1);
        $second = $this->resolver->resolve(1);

        self::assertSame($first, $second);
    }

    public function testExplicitStoreLookupLeavesTheCallersStoreIntact(): void
    {
        $current = $this->createStub(StoreInterface::class);
        $current->method('getId')->willReturn(2);
        $this->storeManager->method('getStore')->willReturn($current);
        $this->storeManager->expects(self::never())->method('setCurrentStore');
        $this->config->method('getLanguage')->willReturnMap([[1, 'en'], [2, 'de']]);
        $this->config->method('isPageEnabled')->willReturn(true);
        $this->assetLocator->expects(self::exactly(2))->method('getFrontendAssetUrl')->willReturnMap([
            ['en', 1, 'https://one.example/en.svg'],
            ['de', 2, 'https://two.example/de.svg'],
        ]);

        $other = $this->resolver->resolve(1);
        $caller = $this->resolver->resolve();

        self::assertSame('https://one.example/en.svg', $other->getFrontendAssetUrl());
        self::assertSame('https://two.example/de.svg', $caller->getFrontendAssetUrl());
        self::assertSame($caller, $this->resolver->resolve(2));
    }
}
