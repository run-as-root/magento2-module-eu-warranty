<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Plugin;

use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\MimeInterface;
use Magento\Framework\Mail\MimeMessageInterface;
use Magento\Framework\Mail\MimePartInterface;
use Magento\Framework\Mail\MimePartInterfaceFactory;
use RunAsRoot\EuWarranty\Model\Email\PendingPdfAttachment;

/**
 * Magento 2.4.7 sets the Laminas headers when EmailMessage first reads the MIME parts.
 * Appending the PDF at transport time would leave the single-part encoding on the message.
 */
class AttachPendingPdfToLaminasMessage
{
    /**
     * @param PendingPdfAttachment $pendingPdfAttachment
     * @param File $fileDriver
     * @param MimePartInterfaceFactory $partFactory
     */
    public function __construct(
        private readonly PendingPdfAttachment $pendingPdfAttachment,
        private readonly File $fileDriver,
        private readonly MimePartInterfaceFactory $partFactory,
    ) {
    }

    /**
     * Add the attachment before Laminas generates the multipart boundary.
     *
     * @param MimeMessageInterface $subject
     * @param array $result
     * @return array
     */
    public function afterGetParts(MimeMessageInterface $subject, array $result): array
    {
        $path = $this->pendingPdfAttachment->getFilePath();
        if ($path === null
            || !$result
            || method_exists(EmailMessage::class, 'getSymfonyMessage')
            || !$this->fileDriver->isExists($path)
        ) {
            return $result;
        }

        $content = $this->fileDriver->fileGetContents($path);
        // EmailMessage::getMessageBody() can wrap the already assembled parts again.
        foreach ($result as $part) {
            if ($part instanceof MimePartInterface
                && $part->getType() === 'application/pdf'
                && !$part->isStream()
                && $part->getRawContent() === $content
            ) {
                return $result;
            }
        }

        // Laminas inserts the filename directly into a quoted Content-Disposition parameter.
        $fileName = str_replace(["\r", "\n", '"', '\\'], '_', (string) $this->pendingPdfAttachment->getFileName());
        $result[] = $this->partFactory->create([
            'content' => $content,
            'type' => 'application/pdf',
            'fileName' => $fileName,
            'disposition' => MimeInterface::DISPOSITION_ATTACHMENT,
            'encoding' => MimeInterface::ENCODING_BASE64,
            'charset' => '',
        ]);

        return $result;
    }
}
