<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Api;

use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;

/**
 * Single source of truth for whether and how the EU Warranty Notice should be shown.
 *
 * All frontend and email code must resolve Notice data through this interface
 * instead of reading store configuration directly.
 */
interface WarrantyNoticeResolverInterface
{
    /**
     * Resolves the Warranty Notice for the given store, or the current store when omitted.
     *
     * Returns null when the functionality is disabled, no language is selected, the
     * required asset is unavailable, or the full-text URL is missing or invalid.
     */
    public function resolve(?int $storeId = null): ?WarrantyNoticeDataInterface;
}
