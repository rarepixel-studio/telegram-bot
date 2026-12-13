<?php

namespace Telegram\Bot\Objects;

/**
 * Class Audio. *
 */
class Audio extends BaseObject
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'thumb' => PhotoSize::class,
            'thumbnail' => PhotoSize::class,
        ];
    }

    /**
     * Map through a plain collection so array conversion does not hydrate the cover again.
     *
     * @return array<string, mixed> Audio data with plain thumbnail arrays.
     */
    public function toArray(): array
    {
        return $this->collect()->toArray();
    }

    /**
     * Unique identifier for this file.
     */
    public function getFileId(): string
    {
        return $this->items['file_id'];
    }

    /**
     * Duration of the audio in seconds as defined by sender.
     */
    public function getDuration(): int
    {
        return $this->items['duration'];
    }

    /**
     * (Optional). Performer of the audio as defined by sender or by audio tags.
     */
    public function getPerformer(): ?string
    {
        return $this->items['performer'] ?? null;
    }

    /**
     * (Optional). Title of the audio as defined by sender or by audio tags.
     */
    public function getTitle(): ?string
    {
        return $this->items['title'] ?? null;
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

    /**
     * Legacy alias for getThumbnail().
     *
     * @return PhotoSize|null The album cover thumbnail, if available.
     *
     * @see https://core.telegram.org/bots/api#audio
     */
    public function getThumb(): ?PhotoSize
    {
        return $this->getThumbnail();
    }

    /**
     * Older serialized audio objects can still contain unmapped cover arrays.
     *
     * @return PhotoSize|null The album cover thumbnail, if available.
     *
     * @see https://core.telegram.org/bots/api#audio
     */
    public function getThumbnail(): ?PhotoSize
    {
        $thumbnail = $this->items['thumbnail'] ?? $this->items['thumb'] ?? null;

        return is_array($thumbnail) ? PhotoSize::fromArray($thumbnail) : $thumbnail;
    }
}
