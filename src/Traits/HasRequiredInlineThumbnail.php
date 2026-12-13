<?php

namespace Telegram\Bot\Traits;

/**
 * Required thumbnail for inline photos, videos and animations.
 *
 * @see https://core.telegram.org/bots/api#inlinequeryresultphoto
 */
trait HasRequiredInlineThumbnail
{
    /**
     * @return string URL of the preview image or animation.
     */
    public function getThumbnailUrl(): string
    {
        return $this->items['thumbnail_url'] ?? $this->items['thumb_url'];
    }

    /**
     * @return string Legacy alias for getThumbnailUrl().
     */
    public function getThumbUrl(): string
    {
        return $this->getThumbnailUrl();
    }
}
