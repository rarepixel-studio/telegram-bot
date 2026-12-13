<?php

namespace Telegram\Bot\Objects;

use Illuminate\Support\Collection;

/**
 * Class PaidMediaInfo.
 *
 * Describes the paid media added to a message.
 */
class PaidMediaInfo extends BaseObject
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'paid_media' => self::objectList(PaidMedia::hydrate(...)),
        ];
    }

    /**
     * The number of Telegram Stars that must be paid to buy access to the media.
     */
    public function getStarCount(): int
    {
        return $this->items['star_count'];
    }

    /**
     * @return Collection<int, PaidMedia|UnknownObject> Information about the paid media.
     */
    public function getPaidMedia(): Collection
    {
        return $this->items['paid_media'];
    }
}
