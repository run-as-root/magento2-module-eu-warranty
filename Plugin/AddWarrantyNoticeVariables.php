<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Plugin;

use Magento\Email\Block\Adminhtml\Template\Edit\Form;

/**
 * Exposes the `warranty_notice.*` variables set by
 * {@see \RunAsRoot\EuWarranty\Observer\AddWarrantyNoticeToOrderEmailVars} as their own
 * group in the "Insert Variable..." popup of the email template editor.
 *
 * Applied to every template being edited, not just New Order Confirmation, since
 * there is no reliable way to identify which template is currently assigned to it.
 */
class AddWarrantyNoticeVariables
{
    private const VARIABLES = [
        ['value' => '{{var warranty_notice.enabled}}', 'label' => 'Enabled'],
        ['value' => '{{var warranty_notice.html}}', 'label' => 'HTML Mode'],
        ['value' => '{{var warranty_notice.pdf}}', 'label' => 'PDF Mode'],
        ['value' => '{{var warranty_notice.image_url}}', 'label' => 'Image URL'],
        ['value' => '{{var warranty_notice.full_text_url}}', 'label' => 'Full Text URL'],
    ];

    public function afterGetVariables(Form $subject, array $result): array
    {
        $result[] = [
            'label' => __('Warranty Notice'),
            'value' => array_map(
                static fn (array $variable) => ['value' => $variable['value'], 'label' => __($variable['label'])],
                self::VARIABLES
            ),
        ];

        return $result;
    }
}
