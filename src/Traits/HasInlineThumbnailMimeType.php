<?php

namespace Telegram\Bot\Traits;

/**
 * Preview format for inline GIF and MPEG4 GIF results.
 *
 * @see https://core.telegram.org/bots/api#inlinequeryresultgif
 */
trait HasInlineThumbnailMimeType
{
    /**
     * @return string|null MIME type of the thumbnail, if specified.
     */
    public function getThumbnailMimeType(): ?string
    {
        return $this->items['thumbnail_mime_type'] ?? $this->items['thumb_mime_type'] ?? null;
    }

    /**
     * @return string|null Legacy alias for getThumbnailMimeType().
     */
    public function getThumbMimeType(): ?string
    {
        return $this->getThumbnailMimeType();
    }
}
