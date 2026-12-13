<?php

namespace Telegram\Bot\Traits;

use Telegram\Bot\Objects\PhotoSize;

/**
 * Thumbnail fields shared by Telegram media objects and sticker sets.
 *
 * @see https://core.telegram.org/bots/api#photosize
 */
trait HasThumbnail
{
    /**
     * @return array<string, class-string<PhotoSize>> Current and legacy thumbnail relations.
     */
    protected function thumbnailRelations(): array
    {
        return [
            'thumbnail' => PhotoSize::class,
            'thumb' => PhotoSize::class,
        ];
    }

    /**
     * @return PhotoSize|null The current thumbnail, falling back to the legacy field.
     */
    public function getThumbnail(): ?PhotoSize
    {
        return $this->objectField('thumbnail') ?? $this->objectField('thumb');
    }

    /**
     * @return PhotoSize|null The same thumbnail as getThumbnail().
     *
     * @deprecated Use getThumbnail() instead.
     */
    public function getThumb(): ?PhotoSize
    {
        return $this->getThumbnail();
    }
}
