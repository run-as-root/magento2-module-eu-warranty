<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;

class WarrantyNoticeData implements WarrantyNoticeDataInterface
{
    public function __construct(
        private readonly string $language,
        private readonly bool $pageEnabled,
        private readonly string $frontendAssetUrl,
        private readonly string $fullTextUrl,
        private readonly bool $emailEnabled,
        private readonly EmailDisplayMode $emailDisplayMode,
        private readonly string $emailAssetUrl,
        private readonly string $pdfFilePath,
        private readonly string $pdfFileName,
    ) {
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function isPageEnabled(): bool
    {
        return $this->pageEnabled;
    }

    public function getFrontendAssetUrl(): string
    {
        return $this->frontendAssetUrl;
    }

    public function getFullTextUrl(): string
    {
        return $this->fullTextUrl;
    }

    public function isEmailEnabled(): bool
    {
        return $this->emailEnabled;
    }

    public function getEmailDisplayMode(): EmailDisplayMode
    {
        return $this->emailDisplayMode;
    }

    public function getEmailAssetUrl(): string
    {
        return $this->emailAssetUrl;
    }

    public function getPdfFilePath(): string
    {
        return $this->pdfFilePath;
    }

    public function getPdfFileName(): string
    {
        return $this->pdfFileName;
    }
}
