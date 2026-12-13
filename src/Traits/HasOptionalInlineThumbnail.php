<?php

namespace Telegram\Bot\Traits;

/**
 * Optional preview for inline articles, contacts, documents, locations and venues.
 *
 * @see https://core.telegram.org/bots/api#inlinequeryresultarticle
 */
trait HasOptionalInlineThumbnail
{
    /**
     * @return string|null URL of the preview image, if provided.
     */
    public function getThumbnailUrl(): ?string
    {
        return $this->items['thumbnail_url'] ?? $this->items['thumb_url'] ?? null;
    }

    /**
     * @return int|null Thumbnail width in pixels.
     */
    public function getThumbnailWidth(): ?int
    {
        return $this->items['thumbnail_width'] ?? $this->items['thumb_width'] ?? null;
    }

    /**
     * @return int|null Thumbnail height in pixels.
     */
    public function getThumbnailHeight(): ?int
    {
        return $this->items['thumbnail_height'] ?? $this->items['thumb_height'] ?? null;
    }

    /**
     * @return string|null Legacy alias for getThumbnailUrl().
     */
    public function getThumbUrl(): ?string
    {
        return $this->getThumbnailUrl();
    }

    /**
     * @return int|null Legacy alias for getThumbnailWidth().
     */
    public function getThumbWidth(): ?int
    {
        return $this->getThumbnailWidth();
    }

    /**
     * @return int|null Legacy alias for getThumbnailHeight().
     */
    public function getThumbHeight(): ?int
    {
        return $this->getThumbnailHeight();
    }
}
