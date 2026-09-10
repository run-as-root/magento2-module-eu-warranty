<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Api\Data;

use RunAsRoot\EuWarranty\Model\EmailDisplayMode;

/**
 * Immutable, resolved Warranty Notice data for a single store view.
 */
interface WarrantyNoticeDataInterface
{
    public function getLanguage(): string;

    public function isPageEnabled(): bool;

    public function getFrontendAssetUrl(): string;

    public function getFullTextUrl(): string;

    public function isEmailEnabled(): bool;

    public function getEmailDisplayMode(): EmailDisplayMode;

    public function getEmailAssetUrl(): string;

    public function getPdfFilePath(): string;

    public function getPdfFileName(): string;
}
