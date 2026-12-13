<?php

namespace Telegram\Bot\Objects;

/**
 * Class RevenueWithdrawalState.
 *
 * Describes the state of a revenue withdrawal transaction.
 *
 * @link https://core.telegram.org/bots/api#revenuewithdrawalstate
 */
class RevenueWithdrawalState extends BaseObject
{
    /**
     * Hydrate the withdrawal state and preserve unrecognized variants.
     *
     * @param  array<string, mixed>  $data  Telegram withdrawal state payload.
     * @return static The matching variant or a generic withdrawal state.
     */
    public static function fromArray(array $data): static
    {
        if (static::class !== self::class) {
            return parent::fromArray($data);
        }

        return match ($data['type'] ?? null) {
            'pending' => new RevenueWithdrawalStatePending($data),
            'succeeded' => new RevenueWithdrawalStateSucceeded($data),
            'failed' => new RevenueWithdrawalStateFailed($data),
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
     * Type of the state.
     */
    public function getType(): string
    {
        return $this->items['type'];
    }
}
