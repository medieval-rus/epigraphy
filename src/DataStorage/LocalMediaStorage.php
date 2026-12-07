<?php

declare(strict_types=1);

namespace App\DataStorage;

use App\Persistence\Entity\Media\File;
use RuntimeException;

/** Opt-in storage for the local pilot. No external writes are made in this mode. */
final class LocalMediaStorage
{
    public function __construct(private string $localMediaDirectory) {}
    public function isEnabled(): bool { return $this->localMediaDirectory !== ''; }

    public function upload(File $file, string $fileName, string $source, string $mimeType): void
    {
        if (!$this->isEnabled()) { throw new RuntimeException('Local media storage is disabled.'); }
        if (!is_dir($this->localMediaDirectory) && !mkdir($this->localMediaDirectory, 0755, true) && !is_dir($this->localMediaDirectory)) {
            throw new RuntimeException('Cannot create local media directory.');
        }
        $hash = md5_file($source);
        if (!$hash) { throw new RuntimeException('Cannot read uploaded file.'); }
        $path = $this->localMediaDirectory.'/'.$hash;
        if (!copy($source, $path)) { throw new RuntimeException('Cannot store uploaded file locally.'); }
        $file->setFileName($fileName)->setMediaType($mimeType)->setHash($hash)->setUrl('/epigraphy/media/local/'.$hash);
        $file->setMetadata(array_replace($file->getMetadata() ?? [], ['local' => ['hash' => $hash]]));
    }

    public function getPath(File $file): ?string
    {
        $hash = $file->getMetadata()['local']['hash'] ?? null;
        if (!$this->isEnabled() || !is_string($hash) || !preg_match('/^[a-f0-9]{32}$/D', $hash) || $hash !== $file->getHash()) { return null; }
        return $this->localMediaDirectory.'/'.$hash;
    }

    public function delete(File $file): void
    {
        $path = $this->getPath($file);
        if ($path && is_file($path) && !unlink($path)) { throw new RuntimeException('Cannot delete local media file.'); }
    }
}
