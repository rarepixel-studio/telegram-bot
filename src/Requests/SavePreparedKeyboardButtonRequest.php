<?php

namespace Telegram\Bot\Requests;

use Telegram\Bot\Exceptions\TelegramValidationException;
use Telegram\Bot\Objects\KeyboardButton;

/**
 * Store a keyboard button for a Mini App user.
 *
 * @link https://core.telegram.org/bots/api#savepreparedkeyboardbutton
 */
class SavePreparedKeyboardButtonRequest extends TelegramApiRequest
{
    /** @var list<string> Fields encoded as JSON for API requests. */
    protected array $jsonSerializedFields = ['button'];

    /**
     * @param  int  $userId  Unique identifier of the target user.
     * @param  KeyboardButton|array<string, mixed>  $button  A JSON-serialized object describing the button to be saved.
     */
    public function __construct(
        public int $userId,
        public KeyboardButton|array $button,
    ) {}

    /**
     * @return string Telegram API method name.
     */
    public function getMethod(): string
    {
        return 'savePreparedKeyboardButton';
    }

    /**
     * Validate the target and the action supported by prepared buttons.
     *
     * @throws TelegramValidationException If the target user or button is invalid.
     */
    public function validate(): void
    {
        if ($this->userId <= 0) {
            throw new TelegramValidationException('user_id must be greater than 0');
        }

        $button = is_array($this->button) ? KeyboardButton::fromArray($this->button) : $this->button;
        $button->validate();
        $action = $button['request_users'] ?? $button['request_chat'] ?? $button['request_managed_bot'] ?? null;
        if ($action === null) {
            throw new TelegramValidationException('button must request users, a chat, or a managed bot');
        }

        $requestId = $action['request_id'] ?? null;
        if (! is_int($requestId) || $requestId < -2147483648 || $requestId > 2147483647) {
            throw new TelegramValidationException('request_id must be a signed 32-bit integer');
        }
    }

    /**
     * @return array{user_id: int, button: KeyboardButton|array<string, mixed>} Button and target user.
     */
    protected function buildParams(): array
    {
        return ['user_id' => $this->userId, 'button' => $this->button];
    }
}
