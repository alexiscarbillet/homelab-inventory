<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class ReceiptStorage
{
    private const array EXTENSIONS_BY_MIME_TYPE = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/receipts')]
        private string $receiptDirectory
    ) {
    }

    public function store(UploadedFile $file, string $ownerId): string
    {
        $extension = self::EXTENSIONS_BY_MIME_TYPE[$file->getMimeType()] ?? null;
        if ($extension === null) {
            throw new \InvalidArgumentException('Unsupported receipt file type.');
        }

        $directory = $this->getOwnerDirectory($ownerId);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Unable to create receipt directory "%s".', $directory));
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $file->move($directory, $filename);

        return $filename;
    }

    public function findPath(string $ownerId, string $filename): ?string
    {
        if (!$this->isValidFilename($filename)) {
            return null;
        }

        $path = $this->getOwnerDirectory($ownerId) . DIRECTORY_SEPARATOR . $filename;

        return is_file($path) ? $path : null;
    }

    public function delete(string $ownerId, string $filename): void
    {
        if (!$this->isValidFilename($filename)) {
            throw new \InvalidArgumentException('Invalid receipt filename.');
        }

        $path = $this->getOwnerDirectory($ownerId) . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path) && !unlink($path)) {
            throw new \RuntimeException(sprintf('Unable to delete receipt "%s".', $path));
        }
    }

    private function getOwnerDirectory(string $ownerId): string
    {
        if (!preg_match('/\A[0-9a-f-]{36}\z/i', $ownerId)) {
            throw new \InvalidArgumentException('Invalid receipt owner ID.');
        }

        return $this->receiptDirectory . DIRECTORY_SEPARATOR . $ownerId;
    }

    private function isValidFilename(string $filename): bool
    {
        return preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png|webp)\z/i', $filename) === 1;
    }
}
