<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Plugin;

use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\AddressFactory;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\MessageInterface;
use Magento\Framework\Mail\MimeMessage;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use Magento\Framework\Mail\MimePart;
use Magento\Framework\Mail\MimePartInterfaceFactory;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RunAsRoot\EuWarranty\Model\Email\PendingPdfAttachment;
use RunAsRoot\EuWarranty\Plugin\AttachPendingPdfToLaminasMessage;
use RunAsRoot\EuWarranty\Plugin\AttachPendingPdfToTransport;

class AttachPendingPdfToTransportTest extends TestCase
{
    private const PDF_PATH = __DIR__ . '/../../../view/frontend/web/pdf/notice/en.pdf';

    private PendingPdfAttachment $pendingPdfAttachment;
    private TransportBuilder $subject;
    private AttachPendingPdfToTransport $plugin;
    private AttachPendingPdfToLaminasMessage $laminasPlugin;

    protected function setUp(): void
    {
        $this->pendingPdfAttachment = new PendingPdfAttachment();
        $this->subject = $this->createStub(TransportBuilder::class);
        $files = new File();
        $parts = $this->createStub(MimePartInterfaceFactory::class);
        $parts->method('create')->willReturnCallback(static fn (array $data) => new MimePart(...$data));
        $this->plugin = new AttachPendingPdfToTransport($this->pendingPdfAttachment, $files);
        $this->laminasPlugin = new AttachPendingPdfToLaminasMessage($this->pendingPdfAttachment, $files, $parts);
    }

    public function testOrderAndCopyEachKeepTheBodyAndOneOriginalPdf(): void
    {
        $this->pendingPdfAttachment->set(self::PDF_PATH, 'notice.pdf');
        foreach (['customer@example.test', 'copy@example.test'] as $recipient) {
            $raw = $this->buildMessage($recipient);
            self::assertStringContainsString($recipient, $raw);
            self::assertStringContainsString('Content-Type: multipart/mixed', $raw);
            self::assertStringNotContainsString('Content-Transfer-Encoding:', explode("\r\n\r\n", $raw, 2)[0]);
            self::assertStringContainsString('<p>Order details</p>', $raw);
            self::assertSame(1, substr_count($raw, 'Content-Type: application/pdf'));
            self::assertStringNotContainsString('application/pdf; charset=', $raw);
            self::assertSame(1, substr_count($raw, 'Content-Disposition: attachment'));
            self::assertMatchesRegularExpression('/filename="?notice\.pdf"?/i', $raw);
            $pdf = explode('Content-Type: application/pdf', $raw)[1];
            $encoded = explode("\r\n--", explode("\r\n\r\n", $pdf, 2)[1], 2)[0];
            self::assertSame(file_get_contents(self::PDF_PATH), base64_decode($encoded, true));
        }
    }

    private function buildMessage(string $recipient): string
    {
        $body = new MimeMessage([new MimePart('<p>Order details</p>')]);
        $parts = $this->laminasPlugin->afterGetParts($body, $body->getParts());
        if ($parts !== $body->getParts()) {
            $body = new MimeMessage($parts);
            self::assertSame($parts, $this->laminasPlugin->afterGetParts($body, $body->getParts()));
        }
        $message = new EmailMessage(
            $body,
            [new Address($recipient, null)],
            $this->createStub(MimeMessageInterfaceFactory::class),
            $this->createStub(AddressFactory::class),
            from: [new Address('orders@example.test', null)],
            subject: 'Your order',
            logger: new NullLogger()
        );
        $transport = $this->createStub(TransportInterface::class);
        $transport->method('getMessage')->willReturn($message);
        self::assertSame($transport, $this->plugin->afterGetTransport($this->subject, $transport));

        return $message->getRawMessage();
    }

    public function testDoesNothingWhenNoAttachmentIsPending(): void
    {
        self::assertStringNotContainsString('application/pdf', $this->buildMessage('customer@example.test'));
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::never())->method('getMessage');

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);
    }

    public function testDoesNothingWhenFileNoLongerExists(): void
    {
        $this->pendingPdfAttachment->set(self::PDF_PATH . '.missing', 'en.pdf');
        self::assertStringNotContainsString('application/pdf', $this->buildMessage('customer@example.test'));

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::never())->method('getMessage');

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);
    }

    public function testDoesNothingWhenMessageIsNotAnEmailMessage(): void
    {
        $this->pendingPdfAttachment->set(self::PDF_PATH, 'en.pdf');

        $message = $this->createStub(MessageInterface::class);
        $transport = $this->createStub(TransportInterface::class);
        $transport->method('getMessage')->willReturn($message);

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);
    }
}
