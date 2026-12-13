<?php

namespace Telegram\Bot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Telegram\Bot\FileUpload\InputFile;
use Telegram\Bot\Objects\Chat;
use Telegram\Bot\Objects\ChatOwnerLeft;
use Telegram\Bot\Objects\ChecklistTask;
use Telegram\Bot\Objects\GiftInfo;
use Telegram\Bot\Objects\InputSticker;
use Telegram\Bot\Objects\ManagedBotUpdated;
use Telegram\Bot\Objects\Message;
use Telegram\Bot\Objects\PreCheckOutQuery;
use Telegram\Bot\Objects\ShippingQuery;
use Telegram\Bot\Objects\Update;
use Telegram\Bot\Objects\User;

class ObjectHydrationTest extends TestCase
{
    private const USER = ['id' => 12, 'is_bot' => false, 'first_name' => 'Buyer'];

    private const BOT = ['id' => 34, 'is_bot' => true, 'first_name' => 'Shop'];

    public function test_it_reads_the_buyer_from_shipping_and_pre_checkout_updates(): void
    {
        $query = ['id' => 'query', 'from' => self::USER, 'invoice_payload' => 'order'];
        $shipping = new Update(['shipping_query' => $query + ['shipping_address' => ['country_code' => 'GB']]]);
        $this->assertInstanceOf(User::class, $shipping->getShippingQuery()->get('from'));
        $this->assertSame($shipping->getShippingQuery()->getFrom(), $shipping->getFrom());
        $this->assertSame(self::USER, $shipping->getFrom()->toArray());
        $this->assertNull($shipping->getPreCheckOutQuery());

        $data = ['pre_checkout_query' => $query + ['currency' => 'GBP', 'total_amount' => 500]];
        $checkout = new Update($data);
        $this->assertInstanceOf(PreCheckOutQuery::class, $checkout->getPreCheckOutQuery());
        $this->assertSame($checkout->get('pre_checkout_query'), $checkout->getPreCheckOutQuery());
        $this->assertSame($checkout->getPreCheckOutQuery()->getFrom(), $checkout->getFrom());
        $this->assertSame($data, $checkout->toArray());

        $legacy = new Update(['pre_check_out_query' => $query]);
        $this->assertSame(self::USER, $legacy->getPreCheckOutQuery()->getFrom()->toArray());
        $this->assertSame('pre_checkout_query', $legacy->detectType());
        $this->assertTrue($legacy->isType('pre_checkout_query'));
    }

    public function test_it_reads_current_and_legacy_managed_bot_fields(): void
    {
        foreach (['bot', 'bot_user'] as $field) {
            $data = ['managed_bot' => ['user' => self::USER, $field => self::BOT]];
            $update = new Update($data);
            $managed = $update->getManagedBot();

            $this->assertInstanceOf(User::class, $managed->get($field));
            $this->assertSame($managed->get($field), $managed->getBot());
            $this->assertSame($managed->getBot(), $managed->getBotUser());
            $this->assertSame(self::USER, $managed->getUser()->toArray());
            $this->assertSame($data, $update->toArray());
        }

        $managed = new ManagedBotUpdated(['bot_user' => ['id' => 1], 'bot' => self::BOT]);
        $this->assertSame(self::BOT, $managed->getBotUser()->toArray());
    }

    public function test_it_hydrates_optional_service_message_fields(): void
    {
        $gift = new Message(['gift_upgrade_sent' => ['gift' => ['id' => 'star']]]);
        $this->assertSame('gift_upgrade_sent', $gift->detectType());
        $this->assertInstanceOf(GiftInfo::class, $gift->get('gift_upgrade_sent'));
        $this->assertSame('star', $gift->getGiftUpgradeSent()->getGift()->getId());
        $this->assertNull((new Message([]))->getGiftUpgradeSent());

        $message = new Message(['chat_owner_left' => ['new_owner' => self::USER]]);
        $this->assertInstanceOf(User::class, $message->getChatOwnerLeft()->get('new_owner'));
        $this->assertSame(self::USER, $message->getChatOwnerLeft()->getNewOwner()->toArray());
        $this->assertNull((new ChatOwnerLeft([]))->getNewOwner());

        $chat = ['id' => -10, 'type' => 'channel'];
        $checklist = new Message(['checklist' => ['tasks' => [
            ['id' => 1, 'text' => 'Buy', 'completed_by_chat' => $chat],
        ]]]);
        $task = $checklist->getChecklist()->getTasks()->first();
        $this->assertInstanceOf(Chat::class, $task->get('completed_by_chat'));
        $this->assertSame($chat, $task->getCompletedByChat()->toArray());
        $this->assertNull($task->getCompletedByUser());
        $this->assertNull((new ChecklistTask([]))->getCompletedByChat());
    }

    public function test_it_reads_raw_relations_from_older_queued_objects(): void
    {
        $shipping = new ShippingQuery([]);
        $shipping['from'] = self::USER;
        $managed = new ManagedBotUpdated([]);
        $managed['bot'] = self::BOT;
        $message = new Message([]);
        $message['gift_upgrade_sent'] = ['gift' => ['id' => 'star']];
        $owner = new ChatOwnerLeft([]);
        $owner['new_owner'] = self::USER;
        $task = new ChecklistTask([]);
        $task['completed_by_chat'] = ['id' => -10];

        $this->assertSame(self::USER, unserialize(serialize($shipping))->getFrom()->toArray());
        $this->assertSame(self::BOT, unserialize(serialize($managed))->getBotUser()->toArray());
        $this->assertSame('star', unserialize(serialize($message))->getGiftUpgradeSent()->getGift()->getId());
        $this->assertSame(self::USER, unserialize(serialize($owner))->getNewOwner()->toArray());
        $this->assertSame(-10, unserialize(serialize($task))->getCompletedByChat()->getId());
    }

    public function test_it_preserves_sticker_references_and_uploads(): void
    {
        $files = ['file-id', 'https://example.org/sticker.webp', 'attach://sticker', new InputFile('sticker.webp')];
        foreach ($files as $file) {
            $sticker = new InputSticker(['sticker' => $file, 'format' => 'static', 'emoji_list' => ['🎁']]);
            $this->assertSame($file, $sticker->getSticker());
            $this->assertSame($file, $sticker->toArray()['sticker']);
        }
    }
}
