<?php

namespace Telegram\Bot\Objects\InlineQuery;

use Telegram\Bot\Objects\InlineKeyboardMarkup;

/**
 * Class InlineQueryResult.
 */
abstract class InlineQueryResult extends InlineBaseObject
{
    /**
     * @return array<string, mixed> Result data using Telegram's current thumbnail field names.
     */
    public function toArray(): array
    {
        return $this->withCurrentThumbnailFields(parent::toArray());
    }

    /**
     * @return array<string, mixed> Result data for direct JSON encoding.
     */
    public function jsonSerialize(): array
    {
        return $this->withCurrentThumbnailFields(parent::jsonSerialize());
    }

    /**
     * @param  array<string, mixed>  $fields  Serialized inline result.
     * @return array<string, mixed>
     */
    private function withCurrentThumbnailFields(array $fields): array
    {
        foreach (['url', 'width', 'height', 'mime_type'] as $suffix) {
            $legacy = 'thumb_'.$suffix;
            if (array_key_exists($legacy, $fields)) {
                $fields['thumbnail_'.$suffix] ??= $fields[$legacy];
                unset($fields[$legacy]);
            }
        }

        return $fields;
    }

    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'reply_markup' => InlineKeyboardMarkup::class,
        ];
    }

    /**
     * Unique identifier for this result.
     */
    public function getId(): string
    {
        return $this->items['id'];
    }

    /**
     * Type of the result.
     */
    public function getType(): string
    {
        return $this->items['type'];
    }

    /**
     * (Optional). Inline keyboard attached to the message.
     */
    public function getReplyMarkup(): ?InlineKeyboardMarkup
    {
        return $this->items['reply_markup'] ?? null;
    }

    /**
     * (Optional). Content of the message to be sent instead of the media.
     */
    public function getInputMessageContent(): InlineBaseObject|array|null
    {
        return $this->items['input_message_content'] ?? null;
    }
}
