<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Plugin;

use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use RunAsRoot\EuWarranty\Model\Email\PendingPdfAttachment;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\MixedPart;

/**
 * Adds the notice to the Symfony message on Magento 2.4.8 and later.
 */
class AttachPendingPdfToTransport
{
    public function __construct(
        private readonly PendingPdfAttachment $pendingPdfAttachment,
        private readonly File $fileDriver,
    ) {
    }

    public function afterGetTransport(TransportBuilder $subject, TransportInterface $result): TransportInterface
    {
        $filePath = $this->pendingPdfAttachment->getFilePath();

        if ($filePath === null || !$this->fileDriver->isExists($filePath)) {
            return $result;
        }

        $message = $result->getMessage();

        if (!$message instanceof EmailMessage || !method_exists($message, 'getSymfonyMessage')) {
            return $result;
        }

        $symfonyMessage = $message->getSymfonyMessage();
        $body = $symfonyMessage->getBody();

        if ($body === null) {
            return $result;
        }

        $fileName = (string) $this->pendingPdfAttachment->getFileName();

        $attachment = DataPart::fromPath($filePath, $fileName, 'application/pdf');
        $symfonyMessage->setBody(new MixedPart($body, $attachment));

        return $result;
    }
}
