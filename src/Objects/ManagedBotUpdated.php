<?php

namespace Telegram\Bot\Objects;

/**
 * Class ManagedBotUpdated.
 *
 * This object represents an update about a managed bot.
 */
class ManagedBotUpdated extends BaseObject
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'user' => User::class,
            'bot' => User::class,
            'bot_user' => User::class,
        ];
    }

    /**
     * User who created or updated the managed bot.
     */
    public function getUser(): User
    {
        return $this->items['user'];
    }

    /**
     * @return User The managed bot whose details changed.
     *
     * @see https://core.telegram.org/bots/api#managedbotupdated
     */
    public function getBot(): User
    {
        return $this->objectField('bot') ?? $this->objectField('bot_user');
    }

    /**
     * @return User The managed bot, also available through getBot().
     */
    public function getBotUser(): User
    {
        return $this->getBot();
    }
}
