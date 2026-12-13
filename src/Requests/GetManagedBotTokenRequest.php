<?php

namespace Telegram\Bot\Requests;

use Telegram\Bot\Exceptions\TelegramValidationException;

/**
 * @link https://core.telegram.org/bots/api#getmanagedbottoken
 */
class GetManagedBotTokenRequest extends TelegramApiRequest
{
    /**
     * @param  int  $botId  Identifier of the managed bot.
     */
    public function __construct(
        public int $botId,
    ) {}

    /**
     * @return string Telegram API method name.
     */
    public function getMethod(): string
    {
        return 'getManagedBotToken';
    }

    /**
     * @throws TelegramValidationException If the managed bot user ID is invalid.
     */
    public function validate(): void
    {
        if ($this->botId <= 0) {
            throw new TelegramValidationException('user_id must be greater than 0');
        }
    }

    /**
     * @return array{user_id: int} Managed bot identifier.
     */
    protected function buildParams(): array
    {
        return ['user_id' => $this->botId];
    }
}
