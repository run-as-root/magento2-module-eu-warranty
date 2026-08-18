<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Model;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterfaceFactory;
use RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator;
use RunAsRoot\EuWarranty\Model\Config;
use RunAsRoot\EuWarranty\Model\WarrantyNoticeData;
use RunAsRoot\EuWarranty\Model\WarrantyNoticeResolver;

class WarrantyNoticeResolverTest extends TestCase
{
    private Config&MockObject $config;
    private NoticeAssetLocator&MockObject $assetLocator;
    private StoreManagerInterface&MockObject $storeManager;
    private WarrantyNoticeDataInterfaceFactory&MockObject $dataFactory;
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
                $data['frontendAssetUrl'],
                $data['emailAssetUrl'],
                $data['fullTextUrl'],
                $data['emailSectionTitle'],
                $data['shownInEmail']
            )
        );

        $this->resolver = new WarrantyNoticeResolver(
            $this->config,
            $this->assetLocator,
            $this->storeManager,
            $this->dataFactory
        );
    }

    public function testResolveReturnsNullWhenDisabled(): void
    {
        $this->config->method('isEnabled')->with(1)->willReturn(false);

        self::assertNull($this->resolver->resolve(1));
    }

    public function testResolveReturnsNullWhenNoLanguageSelected(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getLanguage')->willReturn('');

        self::assertNull($this->resolver->resolve(1));
    }

    public function testResolveReturnsNullWhenFrontendAssetIsMissing(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getLanguage')->willReturn('de');
        $this->assetLocator->method('getFrontendAssetUrl')->with('de', 1)->willReturn(null);

        self::assertNull($this->resolver->resolve(1));
    }

    public function testResolveReturnsNullWhenEmailAssetIsMissingAndEmailIsEnabled(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getLanguage')->willReturn('de');
        $this->assetLocator->method('getFrontendAssetUrl')->willReturn('https://example.com/static/de.svg');
        $this->config->method('isShownInEmail')->willReturn(true);
        $this->assetLocator->method('getEmailAssetUrl')->with('de', 1)->willReturn(null);

        self::assertNull($this->resolver->resolve(1));
    }

    public function testResolveSucceedsWithoutEmailAssetWhenEmailIsDisabled(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getLanguage')->willReturn('de');
        $this->assetLocator->method('getFrontendAssetUrl')->willReturn('https://example.com/static/de.svg');
        $this->config->method('isShownInEmail')->willReturn(false);
        $this->assetLocator->method('getEmailAssetUrl')->willReturn(null);
        $this->config->method('getEmailSectionTitle')->willReturn('');

        $notice = $this->resolver->resolve(1);

        self::assertNotNull($notice);
        self::assertSame('de', $notice->getLanguage());
        self::assertSame('https://example.com/static/de.svg', $notice->getFrontendAssetUrl());
        self::assertSame('', $notice->getEmailAssetUrl());
        self::assertSame(
            'https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_de.htm',
            $notice->getFullTextUrl()
        );
        self::assertFalse($notice->isShownInEmail());
    }

    public function testResolveUsesCorrectStoreViewLanguage(): void
    {
        $this->config->expects(self::once())->method('isEnabled')->with(5)->willReturn(true);
        $this->config->expects(self::once())->method('getLanguage')->with(5)->willReturn('fr');
        $this->assetLocator->method('getFrontendAssetUrl')->with('fr', 5)
            ->willReturn('https://example.com/static/fr.svg');
        $this->config->method('isShownInEmail')->with(5)->willReturn(false);
        $this->assetLocator->method('getEmailAssetUrl')->with('fr', 5)->willReturn(null);
        $this->config->method('getEmailSectionTitle')->willReturn('');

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

        $this->config->expects(self::once())->method('isEnabled')->with(2)->willReturn(false);

        self::assertNull($this->resolver->resolve());
    }

    public function testResolveCachesResultPerStore(): void
    {
        $this->config->expects(self::once())->method('isEnabled')->with(1)->willReturn(false);

        self::assertNull($this->resolver->resolve(1));
        self::assertNull($this->resolver->resolve(1));
    }
}
