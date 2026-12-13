<?php

namespace Telegram\Bot\Objects;

/**
 * A Telegram Star transaction with a chat.
 *
 * @link https://core.telegram.org/bots/api#transactionpartnerchat
 */
class TransactionPartnerChat extends TransactionPartner
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'chat' => Chat::class,
            'gift' => Gift::class,
        ];
    }

    /**
     * @return Chat The chat involved in the transaction.
     */
    public function getChat(): Chat
    {
        return $this->items['chat'];
    }

    /**
     * @return Gift|null The gift sent to the chat, if present.
     */
    public function getGift(): ?Gift
    {
        return $this->items['gift'] ?? null;
    }
}
