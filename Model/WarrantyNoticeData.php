<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;

class WarrantyNoticeData implements WarrantyNoticeDataInterface
{
    public function __construct(
        private readonly string $language,
        private readonly string $frontendAssetUrl,
        private readonly string $emailAssetUrl,
        private readonly string $fullTextUrl,
        private readonly string $emailSectionTitle,
        private readonly bool $shownInEmail
    ) {
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getFrontendAssetUrl(): string
    {
        return $this->frontendAssetUrl;
    }

    public function getEmailAssetUrl(): string
    {
        return $this->emailAssetUrl;
    }

    public function getFullTextUrl(): string
    {
        return $this->fullTextUrl;
    }

    public function getEmailSectionTitle(): string
    {
        return $this->emailSectionTitle;
    }

    public function isShownInEmail(): bool
    {
        return $this->shownInEmail;
    }
}
