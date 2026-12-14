<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\EmailDisplayMode;
use RunAsRoot\EuWarranty\Observer\AddWarrantyNoticeToOrderEmailVars;

class AddWarrantyNoticeToOrderEmailVarsTest extends TestCase
{
    public function testDisabledNoticeKeepsAllTemplateVariablesDefinedAndEmpty(): void
    {
        self::assertSame([
            'enabled' => false,
            'html' => false,
            'pdf' => false,
            'image_url' => '',
            'full_text_url' => '',
        ], $this->getVariables(false, EmailDisplayMode::HTML));
    }

    public function testEnabledNoticeExposesTheOrderStoresUrlsAndFormat(): void
    {
        foreach (EmailDisplayMode::cases() as $mode) {
            self::assertSame([
                'enabled' => true,
                'html' => $mode === EmailDisplayMode::HTML,
                'pdf' => $mode === EmailDisplayMode::PDF,
                'image_url' => 'https://shop.example/de.png',
                'full_text_url' => 'https://shop.example/guarantee',
            ], $this->getVariables(true, $mode));
        }
    }

    private function getVariables(bool $enabled, EmailDisplayMode $mode): array
    {
        $notice = $this->createStub(WarrantyNoticeDataInterface::class);
        $notice->method('isEmailEnabled')->willReturn($enabled);
        $notice->method('getEmailDisplayMode')->willReturn($mode);
        $notice->method('getEmailAssetUrl')->willReturn('https://shop.example/de.png');
        $notice->method('getFullTextUrl')->willReturn('https://shop.example/guarantee');
        $resolver = $this->createMock(WarrantyNoticeResolverInterface::class);
        $resolver->expects(self::once())->method('resolve')->with(2)->willReturn($notice);

        $order = $this->createStub(OrderInterface::class);
        $order->method('getStoreId')->willReturn(2);
        $transport = new DataObject(['order' => $order]);
        $event = new Event(['transportObject' => $transport]);
        (new AddWarrantyNoticeToOrderEmailVars($resolver))->execute(new Observer(['event' => $event]));

        return $transport->getData('warranty_notice');
    }
}
