<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RunAsRoot\EuWarranty\Model\EmailDisplayMode as EmailDisplayModeEnum;

class EmailDisplayMode implements OptionSourceInterface
{
    private const LABELS = [
        EmailDisplayModeEnum::HTML->value => 'Insert into HTML',
        EmailDisplayModeEnum::PDF->value => 'Attach as PDF',
    ];

    public function toOptionArray(): array
    {
        $options = [];

        foreach (EmailDisplayModeEnum::cases() as $case) {
            $options[] = ['value' => $case->value, 'label' => __(self::LABELS[$case->value])];
        }

        return $options;
    }
}
