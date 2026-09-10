<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model\Email;

/**
 * Request-scoped handoff for {@see \RunAsRoot\EuWarranty\Plugin\AttachPendingPdfToTransport}.
 */
class PendingPdfAttachment
{
    private ?string $filePath = null;

    private ?string $fileName = null;

    public function set(string $filePath, string $fileName): void
    {
        $this->filePath = $filePath;
        $this->fileName = $fileName;
    }

    public function clear(): void
    {
        $this->filePath = null;
        $this->fileName = null;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function getFileName(): ?string
    {
        return $this->fileName;
    }
}
