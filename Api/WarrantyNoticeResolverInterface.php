<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Api;

use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;

/**
 * Single source of truth for whether and how the EU Warranty Notice should be shown.
 */
interface WarrantyNoticeResolverInterface
{
    /**
     * Resolves the Warranty Notice for the given store, or the current store when
     * omitted. Always returns an instance - check isPageEnabled()/isEmailEnabled() to
     * see whether the page and/or email side is actually usable.
     */
    public function resolve(?int $storeId = null): WarrantyNoticeDataInterface;
}
