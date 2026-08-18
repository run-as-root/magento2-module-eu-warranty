<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Plugin;

use Magento\Email\Block\Adminhtml\Template\Edit\Form;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Plugin\AddWarrantyNoticeVariables;

class AddWarrantyNoticeVariablesTest extends TestCase
{
    private Form&MockObject $form;
    private AddWarrantyNoticeVariables $plugin;

    protected function setUp(): void
    {
        $this->form = $this->createMock(Form::class);
        $this->plugin = new AddWarrantyNoticeVariables();
    }

    public function testAppendsOwnGroupToExistingGroups(): void
    {
        $existingGroups = [
            ['label' => __('Store Variables'), 'value' => [['value' => '{{var store.name}}', 'label' => __('Store Name')]]],
            ['label' => __('Template Variables'), 'value' => [['value' => '{{var order.increment_id}}', 'label' => __('Order Id')]]],
        ];

        $result = $this->plugin->afterGetVariables($this->form, $existingGroups);

        self::assertCount(3, $result);
        self::assertSame($existingGroups[0], $result[0]);
        self::assertSame($existingGroups[1], $result[1]);
        self::assertSame('Warranty Notice', (string) $result[2]['label']);
        self::assertCount(4, $result[2]['value']);
        self::assertSame('{{var warranty_notice.enabled}}', $result[2]['value'][0]['value']);
        self::assertSame('{{var warranty_notice.image_url}}', $result[2]['value'][1]['value']);
        self::assertSame('{{var warranty_notice.full_text_url}}', $result[2]['value'][2]['value']);
        self::assertSame('{{var warranty_notice.section_title}}', $result[2]['value'][3]['value']);
    }

    public function testAppendsOwnGroupWhenResultIsEmpty(): void
    {
        $result = $this->plugin->afterGetVariables($this->form, []);

        self::assertCount(1, $result);
        self::assertSame('Warranty Notice', (string) $result[0]['label']);
        self::assertCount(4, $result[0]['value']);
    }
}
