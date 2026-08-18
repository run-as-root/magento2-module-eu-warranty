<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH_ENABLED = 'run_as_root_eu_warranty/warranty_notice/enabled';
    private const XML_PATH_LANGUAGE = 'run_as_root_eu_warranty/warranty_notice/language';
    private const XML_PATH_SHOW_IN_EMAIL = 'run_as_root_eu_warranty/warranty_notice/show_in_email';
    private const XML_PATH_EMAIL_SECTION_TITLE = 'run_as_root_eu_warranty/warranty_notice/email_section_title';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getLanguage(?int $storeId = null): string
    {
        return $this->getTrimmedValue(self::XML_PATH_LANGUAGE, $storeId);
    }

    public function isShownInEmail(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SHOW_IN_EMAIL, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getEmailSectionTitle(?int $storeId = null): string
    {
        return $this->getTrimmedValue(self::XML_PATH_EMAIL_SECTION_TITLE, $storeId);
    }

    private function getTrimmedValue(string $path, ?int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
