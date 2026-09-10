<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH_LANGUAGE = 'run_as_root_eu_warranty/general/notice_language';
    private const XML_PATH_PAGE_ENABLED = 'run_as_root_eu_warranty/notice_page/enabled';
    private const XML_PATH_CUSTOM_URL = 'run_as_root_eu_warranty/notice_page/custom_url';
    private const XML_PATH_META_TITLE = 'run_as_root_eu_warranty/notice_page/meta_title';
    private const XML_PATH_HEADING = 'run_as_root_eu_warranty/notice_page/heading';
    private const XML_PATH_EMAIL_ENABLED = 'run_as_root_eu_warranty/notice_in_email/enabled';
    private const XML_PATH_EMAIL_DISPLAY_MODE = 'run_as_root_eu_warranty/notice_in_email/display_mode';
    private const XML_PATH_PDF_FILE_NAME = 'run_as_root_eu_warranty/notice_in_email/pdf_file_name';
    private const DEFAULT_PDF_FILE_NAME = 'eu-warranty';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
    ) {
    }

    public function getLanguage(?int $storeId = null): string
    {
        $language = $this->getTrimmedValue(self::XML_PATH_LANGUAGE, $storeId);

        return $language !== '' ? $language : 'en';
    }

    public function isPageEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_PAGE_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getPageCustomUrl(?int $storeId = null): string
    {
        return trim($this->getTrimmedValue(self::XML_PATH_CUSTOM_URL, $storeId), '/');
    }

    public function getPageMetaTitle(?int $storeId = null): string
    {
        return $this->getTrimmedValue(self::XML_PATH_META_TITLE, $storeId);
    }

    public function getPageHeading(?int $storeId = null): string
    {
        return $this->getTrimmedValue(self::XML_PATH_HEADING, $storeId);
    }

    public function isEmailEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_EMAIL_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getEmailDisplayMode(?int $storeId = null): EmailDisplayMode
    {
        $value = $this->getTrimmedValue(self::XML_PATH_EMAIL_DISPLAY_MODE, $storeId);

        return EmailDisplayMode::tryFrom($value) ?? EmailDisplayMode::HTML;
    }

    public function getPdfFileName(?int $storeId = null): string
    {
        $fileName = $this->getTrimmedValue(self::XML_PATH_PDF_FILE_NAME, $storeId);

        return $fileName !== '' ? $fileName : self::DEFAULT_PDF_FILE_NAME;
    }

    private function getTrimmedValue(string $path, ?int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
