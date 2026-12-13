<?php

namespace Telegram\Bot\Objects;

use Illuminate\Support\Collection;

/**
 * Class StarTransactions.
 *
 * Contains a list of Telegram Star transactions.
 */
class StarTransactions extends BaseObject
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'transactions' => self::objectList(StarTransaction::fromArray(...)),
        ];
    }

    /**
     * @return Collection<int, StarTransaction> Transactions in chronological order.
     */
    public function getTransactions(): Collection
    {
        return $this->items['transactions'];
    }
}
