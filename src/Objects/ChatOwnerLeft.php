<?php

namespace Telegram\Bot\Objects;

/**
 * Class ChatOwnerLeft.
 *
 * Represents a service message about the owner of the chat leaving.
 *
 * @link https://core.telegram.org/bots/api#chatownerleft
 */
class ChatOwnerLeft extends BaseObject
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'new_owner' => User::class,
        ];
    }

    /**
     * @return User|null The prospective owner if the previous owner does not return.
     *
     * @see https://core.telegram.org/bots/api#chatownerleft
     */
    public function getNewOwner(): ?User
    {
        return $this->objectField('new_owner');
    }
}
