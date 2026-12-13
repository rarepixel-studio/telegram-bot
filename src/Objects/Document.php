<?php

namespace Telegram\Bot\Objects;

use Telegram\Bot\Traits\HasThumbnail;

/**
 * Class Document. *
 */
class Document extends BaseObject
{
    use HasThumbnail;

    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return $this->thumbnailRelations();
    }

    /**
     * Unique file identifier.
     */
    public function getFileId(): string
    {
        return $this->items['file_id'];
    }

    /**
     * (Optional). Original filename as defined by sender.
     */
    public function getFileName(): ?string
    {
        return $this->items['file_name'] ?? null;
    }

    /**
     * (Optional). MIME type of the file as defined by sender.
     */
    public function getMimeType(): ?string
    {
        return $this->items['mime_type'] ?? null;
    }

    /**
     * (Optional). File size.
     */
    public function getFileSize(): ?int
    {
        return $this->items['file_size'] ?? null;
    }
}
