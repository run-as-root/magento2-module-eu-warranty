<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Plugin;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\OrderSender;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Model\EmailDisplayMode;
use RunAsRoot\EuWarranty\Model\Email\PendingPdfAttachment;
use RunAsRoot\EuWarranty\Plugin\AddWarrantyNoticePdfToOrderEmail;

class AddWarrantyNoticePdfToOrderEmailTest extends TestCase
{
    private WarrantyNoticeResolverInterface&MockObject $resolver;
    private PendingPdfAttachment $pendingPdfAttachment;
    private OrderSender&MockObject $subject;
    private Order&MockObject $order;
    private AddWarrantyNoticePdfToOrderEmail $plugin;

    protected function setUp(): void
    {
        $this->resolver = $this->createMock(WarrantyNoticeResolverInterface::class);
        $this->pendingPdfAttachment = new PendingPdfAttachment();
        $this->subject = $this->createMock(OrderSender::class);
        $this->order = $this->createMock(Order::class);
        $this->order->method('getStoreId')->willReturn(5);

        $this->plugin = new AddWarrantyNoticePdfToOrderEmail($this->resolver, $this->pendingPdfAttachment);
    }

    public function testSetsPendingAttachmentWhilstProceedingThenClearsIt(): void
    {
        $notice = $this->createMock(WarrantyNoticeDataInterface::class);
        $notice->method('isEmailEnabled')->willReturn(true);
        $notice->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::PDF);
        $notice->method('getPdfFilePath')->willReturn('/module/view/frontend/web/pdf/notice/de.pdf');
        $notice->method('getPdfFileName')->willReturn('eu-warranty');

        $this->resolver->method('resolve')->with(5)->willReturn($notice);

        $capturedPath = null;
        $capturedName = null;
        $proceed = function (Order $order, $forceSyncMode = false) use (&$capturedPath, &$capturedName) {
            $capturedPath = $this->pendingPdfAttachment->getFilePath();
            $capturedName = $this->pendingPdfAttachment->getFileName();

            return true;
        };

        $result = $this->plugin->aroundSend($this->subject, $proceed, $this->order, false);

        self::assertTrue($result);
        self::assertSame('/module/view/frontend/web/pdf/notice/de.pdf', $capturedPath);
        self::assertSame('eu-warranty.pdf', $capturedName);
        self::assertNull($this->pendingPdfAttachment->getFilePath());
        self::assertNull($this->pendingPdfAttachment->getFileName());
    }

    public function testDoesNotSetPendingAttachmentWhenPdfIsNotAttachedToEmail(): void
    {
        $notice = $this->createMock(WarrantyNoticeDataInterface::class);
        $notice->method('isEmailEnabled')->willReturn(true);
        $notice->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::HTML);

        $this->resolver->method('resolve')->willReturn($notice);

        $capturedPath = 'unset';
        $proceed = function () use (&$capturedPath) {
            $capturedPath = $this->pendingPdfAttachment->getFilePath();

            return true;
        };

        $this->plugin->aroundSend($this->subject, $proceed, $this->order, false);

        self::assertNull($capturedPath);
    }

    public function testDoesNotSetPendingAttachmentWhenEmailIsDisabled(): void
    {
        $notice = $this->createMock(WarrantyNoticeDataInterface::class);
        $notice->method('isEmailEnabled')->willReturn(false);
        $notice->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::PDF);

        $this->resolver->method('resolve')->willReturn($notice);

        $capturedPath = 'unset';
        $proceed = function () use (&$capturedPath) {
            $capturedPath = $this->pendingPdfAttachment->getFilePath();

            return true;
        };

        $this->plugin->aroundSend($this->subject, $proceed, $this->order, false);

        self::assertNull($capturedPath);
    }

    public function testClearsPendingAttachmentEvenWhenProceedThrows(): void
    {
        $notice = $this->createMock(WarrantyNoticeDataInterface::class);
        $notice->method('isEmailEnabled')->willReturn(true);
        $notice->method('getEmailDisplayMode')->willReturn(EmailDisplayMode::PDF);
        $notice->method('getPdfFilePath')->willReturn('/module/view/frontend/web/pdf/notice/de.pdf');
        $notice->method('getPdfFileName')->willReturn('eu-warranty');

        $this->resolver->method('resolve')->willReturn($notice);

        $proceed = static function (): void {
            throw new \RuntimeException('boom');
        };

        $this->expectException(\RuntimeException::class);

        try {
            $this->plugin->aroundSend($this->subject, $proceed, $this->order, false);
        } finally {
            self::assertNull($this->pendingPdfAttachment->getFilePath());
            self::assertNull($this->pendingPdfAttachment->getFileName());
        }
    }
}
