<?php

namespace Telegram\Bot\Objects;

/**
 * Class BackgroundType.
 *
 * This object describes the type of a background.
 *
 * @link https://core.telegram.org/bots/api#backgroundtype
 */
class BackgroundType extends BaseObject
{
    /**
     * Hydrate the background variant and preserve unrecognized Telegram payloads.
     *
     * @param  array<string, mixed>  $data  Telegram background type payload.
     * @return static The matching variant or a generic background type.
     */
    public static function fromArray(array $data): static
    {
        if (static::class !== self::class) {
            return parent::fromArray($data);
        }

        return match ($data['type'] ?? null) {
            'fill' => new BackgroundTypeFill($data),
            'wallpaper' => new BackgroundTypeWallpaper($data),
            'pattern' => new BackgroundTypePattern($data),
            'chat_theme' => new BackgroundTypeChatTheme($data),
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
     * Type of the background.
     */
    public function getType(): string
    {
        return $this->items['type'];
    }
}
