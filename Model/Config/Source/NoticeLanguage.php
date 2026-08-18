<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The 24 official EU languages. Selecting a language does not guarantee a Notice is
 * shown - {@see \RunAsRoot\EuWarranty\Model\Asset\NoticeAssetLocator} still requires
 * the corresponding asset file to be present in the module.
 */
class NoticeLanguage implements OptionSourceInterface
{
    private const LANGUAGES = [
        'bg' => 'Bulgarian',
        'cs' => 'Czech',
        'da' => 'Danish',
        'de' => 'German',
        'el' => 'Greek',
        'en' => 'English',
        'es' => 'Spanish',
        'et' => 'Estonian',
        'fi' => 'Finnish',
        'fr' => 'French',
        'ga' => 'Irish',
        'hr' => 'Croatian',
        'hu' => 'Hungarian',
        'it' => 'Italian',
        'lt' => 'Lithuanian',
        'lv' => 'Latvian',
        'mt' => 'Maltese',
        'nl' => 'Dutch',
        'pl' => 'Polish',
        'pt' => 'Portuguese',
        'ro' => 'Romanian',
        'sk' => 'Slovak',
        'sl' => 'Slovenian',
        'sv' => 'Swedish',
    ];

    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('-- Please Select --')]];

        foreach (self::LANGUAGES as $code => $label) {
            $options[] = ['value' => $code, 'label' => __($label)];
        }

        return $options;
    }
}
