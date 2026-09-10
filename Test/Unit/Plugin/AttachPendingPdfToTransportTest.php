<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Plugin;

use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\MessageInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Model\Email\PendingPdfAttachment;
use RunAsRoot\EuWarranty\Plugin\AttachPendingPdfToTransport;
use Symfony\Component\Mime\Message as SymfonyMessage;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\MixedPart;
use Symfony\Component\Mime\Part\TextPart;

class AttachPendingPdfToTransportTest extends TestCase
{
    private PendingPdfAttachment $pendingPdfAttachment;
    private File&MockObject $fileDriver;
    private TransportBuilder&MockObject $subject;
    private AttachPendingPdfToTransport $plugin;
    private string $pdfPath;

    protected function setUp(): void
    {
        $this->pendingPdfAttachment = new PendingPdfAttachment();
        $this->fileDriver = $this->createMock(File::class);
        $this->subject = $this->createMock(TransportBuilder::class);
        $this->plugin = new AttachPendingPdfToTransport($this->pendingPdfAttachment, $this->fileDriver);

        $this->pdfPath = sys_get_temp_dir() . '/run_as_root_eu_warranty_test_notice.pdf';
        file_put_contents($this->pdfPath, '%PDF-1.4 fake notice content');
    }

    protected function tearDown(): void
    {
        if (file_exists($this->pdfPath)) {
            unlink($this->pdfPath);
        }
    }

    public function testAttachesPendingPdfAsAdditionalMimePart(): void
    {
        $this->pendingPdfAttachment->set($this->pdfPath, 'en.pdf');
        $this->fileDriver->method('isExists')->with($this->pdfPath)->willReturn(true);

        $symfonyMessage = new SymfonyMessage(null, new TextPart('<html>Body</html>', 'utf-8', 'html'));
        $emailMessage = $this->createMock(EmailMessage::class);
        $emailMessage->method('getSymfonyMessage')->willReturn($symfonyMessage);

        $transport = $this->createMock(TransportInterface::class);
        $transport->method('getMessage')->willReturn($emailMessage);

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);

        $body = $symfonyMessage->getBody();
        self::assertInstanceOf(MixedPart::class, $body);

        $parts = $body->getParts();
        self::assertCount(2, $parts);
        self::assertInstanceOf(DataPart::class, $parts[1]);
        self::assertSame('en.pdf', $parts[1]->getFilename());
        self::assertSame('application/pdf', $parts[1]->getContentType());
    }

    public function testDoesNothingWhenNoAttachmentIsPending(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::never())->method('getMessage');

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);
    }

    public function testDoesNothingWhenFileNoLongerExists(): void
    {
        $this->pendingPdfAttachment->set($this->pdfPath, 'en.pdf');
        $this->fileDriver->method('isExists')->with($this->pdfPath)->willReturn(false);

        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::never())->method('getMessage');

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);
    }

    public function testDoesNothingWhenMessageIsNotAnEmailMessage(): void
    {
        $this->pendingPdfAttachment->set($this->pdfPath, 'en.pdf');
        $this->fileDriver->method('isExists')->with($this->pdfPath)->willReturn(true);

        $message = $this->createMock(MessageInterface::class);
        $transport = $this->createMock(TransportInterface::class);
        $transport->method('getMessage')->willReturn($message);

        $result = $this->plugin->afterGetTransport($this->subject, $transport);

        self::assertSame($transport, $result);
    }
}
