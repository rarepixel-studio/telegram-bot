<?php

namespace Telegram\Bot\Tests\Unit;

use Closure;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use Telegram\Bot\Exceptions\TelegramRateLimitException;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Objects\PaidMediaPhoto;
use Telegram\Bot\Objects\RevenueWithdrawalState;
use Telegram\Bot\Objects\RevenueWithdrawalStateFailed;
use Telegram\Bot\Objects\RevenueWithdrawalStatePending;
use Telegram\Bot\Objects\RevenueWithdrawalStateSucceeded;
use Telegram\Bot\Objects\StarTransaction;
use Telegram\Bot\Objects\StarTransactions;
use Telegram\Bot\Objects\TransactionPartner;
use Telegram\Bot\Objects\TransactionPartnerAffiliateProgram;
use Telegram\Bot\Objects\TransactionPartnerChat;
use Telegram\Bot\Objects\TransactionPartnerFragment;
use Telegram\Bot\Objects\TransactionPartnerOther;
use Telegram\Bot\Objects\TransactionPartnerTelegramAds;
use Telegram\Bot\Objects\TransactionPartnerTelegramApi;
use Telegram\Bot\Objects\TransactionPartnerUser;
use Telegram\Bot\Objects\UnknownObject;
use Telegram\Bot\Requests\GetStarTransactionsRequest;
use Telegram\Bot\Tests\Mocks\Mocker;

class StarTransactionsTest extends TestCase
{
    private const DATE = 1700000000;

    private const USER = ['id' => 1234, 'is_bot' => false, 'first_name' => 'Alex'];

    /**
     * @throws TelegramSDKException|GuzzleException If the mocked request fails.
     */
    public function test_it_returns_all_star_transactions_with_typed_partners_in_order(): void
    {
        $partners = [
            [
                'type' => 'user',
                'transaction_type' => 'invoice_payment',
                'user' => self::USER,
                'invoice_payload' => 'subscription',
                'subscription_period' => 2592000,
            ],
            [
                'type' => 'chat',
                'chat' => ['id' => -1001234, 'type' => 'channel', 'title' => 'Test channel'],
                'gift' => [
                    'id' => 'gift-id',
                    'sticker' => [
                        'file_id' => 'sticker',
                        'file_unique_id' => 'sticker-unique',
                        'type' => 'regular',
                        'width' => 128,
                        'height' => 128,
                        'is_animated' => false,
                        'is_video' => false,
                    ],
                    'star_count' => 10,
                ],
            ],
            [
                'type' => 'affiliate_program',
                'commission_per_mille' => 50,
                'sponsor_user' => ['id' => 5678, 'is_bot' => true, 'first_name' => 'Sponsor'],
            ],
            ['type' => 'fragment', 'withdrawal_state' => [
                'type' => 'succeeded', 'date' => self::DATE + 4, 'url' => 'https://example.com/transactions/4',
            ]],
            ['type' => 'telegram_ads'],
            ['type' => 'telegram_api', 'request_count' => 10],
            ['type' => 'other'],
            ['type' => 'future_partner', 'metadata' => ['value' => 123]],
        ];
        $expectedClasses = [
            TransactionPartnerUser::class,
            TransactionPartnerChat::class,
            TransactionPartnerAffiliateProgram::class,
            TransactionPartnerFragment::class,
            TransactionPartnerTelegramAds::class,
            TransactionPartnerTelegramApi::class,
            TransactionPartnerOther::class,
            TransactionPartner::class,
        ];

        $transactions = [];
        foreach ($partners as $index => $partner) {
            $incoming = in_array($partner['type'], ['user', 'affiliate_program'], true);
            $transactions[] = [
                'id' => 'transaction-'.$index,
                'amount' => 10,
                'date' => self::DATE + $index,
                $incoming ? 'source' : 'receiver' => $partner,
            ];
        }
        $payload = ['transactions' => $transactions, 'result' => ['future_field' => 'preserved']];
        $response = Mocker::createApiResponse($payload)->getStarTransactions((new GetStarTransactionsRequest)->limit(10));

        $this->assertInstanceOf(StarTransactions::class, $response);
        $this->assertSame($payload, $response->toArray());
        $items = $response->getTransactions();
        $this->assertSame($expectedClasses, $items->map(
            static fn (StarTransaction $item): string => ($item->getSource() ?? $item->getReceiver())::class,
        )->all());
        $this->assertSame(1234, $items[0]->getSource()->getUser()->getId());
        $this->assertSame('subscription', $items[0]->getSource()->getInvoicePayload());
        $this->assertSame(2592000, $items[0]->getSource()->getSubscriptionPeriod());
        $this->assertNull($items[0]->getSource()->getGift());
        $this->assertNull($items[0]->getSource()->getPaidMedia());
        $this->assertSame(-1001234, $items[1]->getReceiver()->getChat()->getId());
        $this->assertSame('sticker', $items[1]->getReceiver()->getGift()->getSticker()->getFileId());
        $this->assertSame(5678, $items[2]->getSource()->getSponsorUser()->getId());
        $withdrawal = $items[3]->getReceiver()->getWithdrawalState();
        $this->assertInstanceOf(RevenueWithdrawalStateSucceeded::class, $withdrawal);
        $this->assertSame(self::DATE + 4, $withdrawal->getDate());
        $this->assertSame('https://example.com/transactions/4', $withdrawal->getUrl());
        $this->assertSame(10, $items[5]->getReceiver()->getRequestCount());
        $this->assertSame('future_partner', $items->last()->getReceiver()->getType());
    }

    public function test_it_reads_pending_failed_unknown_and_absent_withdrawal_states(): void
    {
        $states = [
            RevenueWithdrawalStatePending::class => ['type' => 'pending'],
            RevenueWithdrawalStateFailed::class => ['type' => 'failed'],
            RevenueWithdrawalState::class => ['type' => 'future_state', 'details' => ['reason' => 'review']],
        ];

        foreach ($states as $class => $state) {
            $partner = ['type' => 'fragment', 'withdrawal_state' => $state];
            $transaction = new StarTransaction([
                'id' => 'withdrawal', 'amount' => 10, 'date' => self::DATE, 'receiver' => $partner,
            ]);
            $withdrawal = $transaction->getReceiver()->getWithdrawalState();
            $this->assertSame($class, $withdrawal::class);
            $this->assertSame($state['type'], $withdrawal->getType());
            $this->assertSame($state, $withdrawal->toArray());
        }

        $refund = new StarTransaction([
            'id' => 'refund', 'amount' => 10, 'date' => self::DATE, 'source' => ['type' => 'fragment'],
        ]);
        $this->assertNull($refund->getSource()->getWithdrawalState());
        $this->assertNull($refund->getReceiver());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If the mocked request fails.
     */
    public function test_it_returns_an_empty_collection_for_an_empty_async_transaction_history(): void
    {
        $response = Mocker::createApiResponse(['transactions' => []])->setAsyncRequest(true)->getStarTransactions();

        $this->assertInstanceOf(Closure::class, $response);
        $history = $response();
        $this->assertInstanceOf(StarTransactions::class, $history);
        $transactions = $history->getTransactions();
        $this->assertSame(Collection::class, $transactions::class);
        $this->assertSame([], $transactions->all());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If the mocked request fails.
     */
    public function test_it_reads_paid_media_and_affiliate_details_from_an_async_transaction(): void
    {
        $photo = ['file_id' => 'photo', 'file_unique_id' => 'unique', 'width' => 320, 'height' => 240];
        $payload = ['transactions' => [[
            'id' => 'purchase',
            'amount' => 10,
            'date' => self::DATE,
            'source' => [
                'type' => 'user',
                'transaction_type' => 'paid_media_payment',
                'user' => self::USER,
                'affiliate' => [
                    'affiliate_chat' => ['id' => -1001234, 'type' => 'channel', 'title' => 'Affiliate'],
                    'commission_per_mille' => 100,
                    'amount' => 1,
                ],
                'paid_media' => [
                    ['type' => 'photo', 'photo' => [$photo]],
                    ['type' => 'future_media', 'extra' => ['enabled' => true]],
                ],
                'paid_media_payload' => 'order-1',
            ],
        ]]];

        $api = Mocker::createApiResponse($payload)->setAsyncRequest(true);
        $resolve = $api->handleRequest((new GetStarTransactionsRequest)->offset(1)->limit(1));
        $this->assertInstanceOf(Closure::class, $resolve);
        $history = $resolve();
        $this->assertInstanceOf(StarTransactions::class, $history);
        $this->assertSame($payload, $history->toArray());
        $partner = $history->getTransactions()->first()->getSource();
        $this->assertInstanceOf(TransactionPartnerUser::class, $partner);
        $this->assertSame(-1001234, $partner->getAffiliate()->getAffiliateChat()->getId());
        $this->assertSame('order-1', $partner->getPaidMediaPayload());
        $media = $partner->getPaidMedia();
        $this->assertInstanceOf(PaidMediaPhoto::class, $media[0]);
        $this->assertSame('photo', $media[0]->getPhoto()->first()->getFileId());
        $this->assertInstanceOf(UnknownObject::class, $media[1]);
    }

    public function test_it_accepts_an_already_hydrated_transaction_in_the_history(): void
    {
        $transaction = new StarTransaction([
            'id' => 'payment',
            'amount' => 10,
            'date' => self::DATE,
            'source' => ['type' => 'user', 'transaction_type' => 'invoice_payment', 'user' => self::USER],
        ]);
        $history = new StarTransactions(['transactions' => [$transaction]]);

        $this->assertSame(1234, $history->getTransactions()->first()->getSource()->getUser()->getId());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If the mocked request fails unexpectedly.
     */
    public function test_it_reports_a_rate_limit_before_parsing_transaction_history(): void
    {
        $error = [
            'ok' => false,
            'error_code' => 429,
            'description' => 'Too Many Requests',
            'parameters' => ['retry_after' => 7],
        ];

        $this->expectException(TelegramRateLimitException::class);
        Mocker::setTelegramResponse($error)->getStarTransactions(['limit' => 1]);
    }

    public function test_it_preserves_explicit_subclass_factories_without_a_type_field(): void
    {
        $chat = TransactionPartnerChat::fromArray(['chat' => ['id' => -1001234, 'type' => 'channel']]);
        $this->assertSame(-1001234, $chat->getChat()->getId());
        $this->assertNull($chat->getGift());
        $withdrawal = RevenueWithdrawalStateSucceeded::fromArray([
            'date' => self::DATE, 'url' => 'https://example.com/withdrawal',
        ]);
        $this->assertSame(self::DATE, $withdrawal->getDate());
    }
}
