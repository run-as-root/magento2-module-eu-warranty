<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Api\Data;

/**
 * Immutable, resolved Warranty Notice data for a single store view.
 *
 * The same instance is used by the standalone Notice page (Luma and Hyvä) and by
 * customer/guest order confirmation emails, so it must carry everything a consumer
 * needs to render the Notice without reading configuration itself.
 */
interface WarrantyNoticeDataInterface
{
    public function getLanguage(): string;

    public function getFrontendAssetUrl(): string;

    public function getEmailAssetUrl(): string;

    public function getFullTextUrl(): string;

    public function getEmailSectionTitle(): string;

    public function isShownInEmail(): bool;
}
