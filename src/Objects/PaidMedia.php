<?php

namespace Telegram\Bot\Objects;

/**
 * Class PaidMedia.
 *
 * Base class for paid media variants.
 */
abstract class PaidMedia extends BaseObject
{
    /**
     * Resolve paid media in messages and Star transactions.
     *
     * @link https://core.telegram.org/bots/api#paidmedia
     *
     * @param  array<string, mixed>  $media  Telegram paid media payload.
     * @return PaidMedia|UnknownObject The typed media or the original fields for a new variant.
     */
    public static function hydrate(array $media): PaidMedia|UnknownObject
    {
        return match ($media['type'] ?? null) {
            'preview' => new PaidMediaPreview($media),
            'photo' => new PaidMediaPhoto($media),
            'video' => new PaidMediaVideo($media),
            'live_photo' => new PaidMediaLivePhoto($media),
            default => new UnknownObject($media),
        };
    }
}
