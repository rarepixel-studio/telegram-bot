<?php

namespace Telegram\Bot\Objects;

/**
 * Class BackgroundFill.
 *
 * This object describes the way a background is filled based on the selected colors.
 *
 * @link https://core.telegram.org/bots/api#backgroundfill
 */
class BackgroundFill extends BaseObject
{
    /**
     * Hydrate the fill variant and preserve unrecognized Telegram payloads.
     *
     * @param  array<string, mixed>  $data  Telegram background fill payload.
     * @return static The matching variant or a generic fill.
     */
    public static function fromArray(array $data): static
    {
        if (static::class !== self::class) {
            return parent::fromArray($data);
        }

        return match ($data['type'] ?? null) {
            'solid' => new BackgroundFillSolid($data),
            'gradient' => new BackgroundFillGradient($data),
            'freeform_gradient' => new BackgroundFillFreeformGradient($data),
            default => new self($data),
        };
    }

    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [];
    }

    /**
     * Type of the background fill.
     */
    public function getType(): string
    {
        return $this->items['type'];
    }
}
