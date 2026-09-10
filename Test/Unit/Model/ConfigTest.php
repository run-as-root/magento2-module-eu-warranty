<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Model\Config;

class ConfigTest extends TestCase
{
    private ScopeConfigInterface&MockObject $scopeConfig;
    private Config $config;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->config = new Config($this->scopeConfig);
    }

    public function testGetLanguageReturnsConfiguredValue(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('de');

        self::assertSame('de', $this->config->getLanguage(1));
    }

    public function testGetLanguageDefaultsToEnglishWhenNotConfigured(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('');

        self::assertSame('en', $this->config->getLanguage(1));
    }

    public function testGetPdfFileNameReturnsConfiguredValue(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('custom-name');

        self::assertSame('custom-name', $this->config->getPdfFileName(1));
    }

    public function testGetPdfFileNameDefaultsToEuWarrantyWhenNotConfigured(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('');

        self::assertSame('eu-warranty', $this->config->getPdfFileName(1));
    }
}
