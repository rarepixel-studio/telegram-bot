<?php

namespace Telegram\Bot\Objects;

/**
 * Class TransactionPartner.
 *
 * Describes the source of a transaction, or its recipient for outgoing transactions.
 *
 * @link https://core.telegram.org/bots/api#transactionpartner
 */
class TransactionPartner extends BaseObject
{
    /**
     * Hydrate the transaction partner and preserve unrecognized variants.
     *
     * @param  array<string, mixed>  $data  Telegram transaction partner payload.
     * @return static The matching variant or a generic transaction partner.
     */
    public static function fromArray(array $data): static
    {
        if (static::class !== self::class) {
            return parent::fromArray($data);
        }

        return match ($data['type'] ?? null) {
            'user' => new TransactionPartnerUser($data),
            'chat' => new TransactionPartnerChat($data),
            'affiliate_program' => new TransactionPartnerAffiliateProgram($data),
            'fragment' => new TransactionPartnerFragment($data),
            'telegram_ads' => new TransactionPartnerTelegramAds($data),
            'telegram_api' => new TransactionPartnerTelegramApi($data),
            'other' => new TransactionPartnerOther($data),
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
     * Type of the transaction partner.
     */
    public function getType(): string
    {
        return $this->items['type'];
    }
}
