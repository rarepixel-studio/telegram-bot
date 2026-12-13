<?php

namespace Telegram\Bot\Tests\Unit;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Objects\BackgroundFillGradient;
use Telegram\Bot\Objects\BackgroundTypeFill;
use Telegram\Bot\Objects\ForumTopicClosed;
use Telegram\Bot\Objects\MessageReactionCountUpdated;
use Telegram\Bot\Objects\MessageReactionUpdated;
use Telegram\Bot\Objects\PaidMediaLivePhoto;
use Telegram\Bot\Objects\PaidMediaPhoto;
use Telegram\Bot\Objects\PaidMediaPreview;
use Telegram\Bot\Objects\PaidMediaVideo;
use Telegram\Bot\Objects\ReactionCount;
use Telegram\Bot\Objects\ReactionType;
use Telegram\Bot\Objects\UnknownObject;
use Telegram\Bot\Objects\Update;
use Telegram\Bot\Tests\Mocks\Mocker;

class PollingUpdateTest extends TestCase
{
    private const CHAT = ['id' => -1001234, 'type' => 'supergroup', 'title' => 'Test chat'];

    private const DATE = 1700000000;

    private const USER = ['id' => 1234, 'is_bot' => false, 'first_name' => 'Alex'];

    private const EMOJI_REACTION = ['type' => 'emoji', 'emoji' => '👍'];

    /**
     * @dataProvider reactionChanges
     *
     * @param  list<array<string, string>>  $oldReactions  Previous reactions.
     * @param  list<array<string, string>>  $newReactions  Current reactions.
     *
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_keeps_empty_and_non_empty_reaction_lists_readable(
        array $oldReactions,
        array $newReactions,
    ): void {
        $update = $this->pollBetweenMessages('message_reaction', [
            'chat' => self::CHAT,
            'message_id' => 20,
            'user' => self::USER,
            'date' => self::DATE,
            'old_reaction' => $oldReactions,
            'new_reaction' => $newReactions,
        ]);

        $reaction = $update->getMessageReaction();
        $this->assertSame(self::CHAT['id'], $reaction->getChat()->getId());
        $this->assertSame(20, $reaction->getMessageId());
        $this->assertSame(self::DATE, $reaction->getDate());
        $this->assertSame(1234, $reaction->getUser()->getId());
        $old = $reaction->getOldReaction();
        $new = $reaction->getNewReaction();
        $this->assertSame(Collection::class, $old::class);
        $this->assertSame(Collection::class, $new::class);
        $this->assertSame($oldReactions, $old->toArray());
        $this->assertSame($newReactions, $new->toArray());
        foreach ($old->concat($new) as $type) {
            $this->assertInstanceOf(ReactionType::class, $type);
        }
    }

    /**
     * @return iterable<string, array{list<array<string, string>>, list<array<string, string>>}>
     */
    public static function reactionChanges(): iterable
    {
        yield 'first reaction added' => [[], [self::EMOJI_REACTION]];
        yield 'last reaction removed' => [[self::EMOJI_REACTION], []];
        yield 'custom reaction changed' => [
            [['type' => 'custom_emoji', 'custom_emoji_id' => '123456789']],
            [self::EMOJI_REACTION],
        ];
        yield 'multiple reactions including an unknown variant' => [
            [self::EMOJI_REACTION],
            [self::EMOJI_REACTION, ['type' => 'future', 'value' => 'extra']],
        ];
    }

    /**
     * @dataProvider reactionCounts
     *
     * @param  list<array{type: array<string, string>, total_count: int}>  $counts  Current reaction counts.
     *
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_keeps_anonymous_reaction_counts_readable_when_the_list_changes(array $counts): void
    {
        $update = $this->pollBetweenMessages('message_reaction_count', [
            'chat' => self::CHAT,
            'message_id' => 20,
            'date' => self::DATE,
            'reactions' => $counts,
        ]);

        $countUpdate = $update->getMessageReactionCount();
        $this->assertSame(self::CHAT['id'], $countUpdate->getChat()->getId());
        $this->assertSame(20, $countUpdate->getMessageId());
        $this->assertSame(self::DATE, $countUpdate->getDate());
        $reactions = $countUpdate->getReactions();
        $this->assertSame(Collection::class, $reactions::class);
        $this->assertSame($counts, $reactions->toArray());
        foreach ($reactions as $index => $reaction) {
            $this->assertInstanceOf(ReactionType::class, $reaction->getType());
            $this->assertSame($counts[$index]['type']['type'], $reaction->getType()->getType());
            $this->assertSame($counts[$index]['total_count'], $reaction->getTotalCount());
        }
    }

    /**
     * @return iterable<string, array{list<array{type: array<string, string>, total_count: int}>}>
     */
    public static function reactionCounts(): iterable
    {
        yield 'reaction counted' => [[['type' => self::EMOJI_REACTION, 'total_count' => 1]]];
        yield 'multiple reaction types' => [[
            ['type' => ['type' => 'custom_emoji', 'custom_emoji_id' => '123456789'], 'total_count' => 2],
            ['type' => ['type' => 'paid'], 'total_count' => 3],
            ['type' => ['type' => 'future', 'extra' => 'value'], 'total_count' => 4],
        ]];
        yield 'no reactions remain' => [[]];
    }

    public function test_it_accepts_already_hydrated_reactions_in_list_relations(): void
    {
        $emoji = ReactionType::fromArray(self::EMOJI_REACTION);
        $count = new ReactionCount(['type' => $emoji, 'total_count' => 2]);
        $changed = new MessageReactionUpdated(['old_reaction' => [], 'new_reaction' => [$emoji]]);
        $counted = new MessageReactionCountUpdated(['reactions' => [$count]]);

        $this->assertSame(self::EMOJI_REACTION, $changed->getNewReaction()->first()->toArray());
        $this->assertSame(2, $counted->getReactions()->first()->getTotalCount());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_reads_the_actor_chat_when_a_reaction_has_no_user(): void
    {
        $update = $this->pollBetweenMessages('message_reaction', [
            'chat' => self::CHAT,
            'message_id' => 20,
            'actor_chat' => ['id' => -1005678, 'type' => 'channel', 'title' => 'Channel'],
            'date' => self::DATE,
            'old_reaction' => [],
            'new_reaction' => [self::EMOJI_REACTION],
        ]);

        $reaction = $update->getMessageReaction();
        $this->assertNull($reaction->getUser());
        $this->assertSame(-1005678, $reaction->getActorChat()->getId());
        $this->assertSame('emoji', $reaction->getNewReaction()->first()->getType());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_keeps_an_empty_service_object_when_a_forum_topic_is_closed(): void
    {
        $update = $this->pollBetweenMessages('message', [
            'message_id' => 21,
            'date' => self::DATE,
            'chat' => self::CHAT + ['is_forum' => true],
            'message_thread_id' => 5,
            'is_topic_message' => true,
            'forum_topic_closed' => [],
        ]);

        $this->assertInstanceOf(ForumTopicClosed::class, $update->getMessage()->getForumTopicClosed());
        $this->assertSame('forum_topic_closed', $update->getMessage()->detectType());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_preserves_callback_query_ids_larger_than_a_php_integer(): void
    {
        $id = '9223372036854775808';
        $update = $this->pollBetweenMessages('callback_query', [
            'id' => $id,
            'from' => self::USER,
            'chat_instance' => '987654321',
            'inline_message_id' => 'inline-message-id',
            'data' => 'confirm',
        ]);

        $callback = $update->getCallbackQuery();
        $this->assertSame($id, $callback->getId());
        $this->assertSame(self::USER['id'], $update->getFrom()->getId());
        $this->assertSame('987654321', $callback->getChatInstance());
        $this->assertNull($callback->getMessage());
        $this->assertSame('inline-message-id', $callback->getInlineMessageId());
        $this->assertSame('confirm', $callback->getData());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_keeps_the_callback_keyboard_and_background_of_the_replied_to_message(): void
    {
        $message = ['date' => self::DATE, 'chat' => self::CHAT];
        $background = [
            'type' => 'fill',
            'fill' => ['type' => 'gradient', 'top_color' => 1, 'bottom_color' => 2, 'rotation_angle' => 90],
            'dark_theme_dimming' => 20,
        ];
        $update = $this->pollBetweenMessages('callback_query', [
            'id' => '000123',
            'from' => self::USER,
            'chat_instance' => '987654321',
            'message' => $message + [
                'message_id' => 19,
                'text' => 'Confirm?',
                'reply_to_message' => $message + ['message_id' => 18, 'chat_background_set' => ['type' => $background]],
                'reply_markup' => ['inline_keyboard' => [[['text' => 'Yes', 'callback_data' => 'confirm']]]],
            ],
            'data' => 'confirm',
        ]);

        $this->assertSame('000123', $update->getCallbackQuery()->getId());
        $related = $update->getRelatedMessage();
        $this->assertSame('confirm', $related->getReplyMarkup()->getInlineKeyboard()[0][0]->getCallbackData());
        $type = $related->getReplyToMessage()->getChatBackgroundSet()->getType();
        $this->assertInstanceOf(BackgroundTypeFill::class, $type);
        $this->assertInstanceOf(BackgroundFillGradient::class, $type->getFill());
        $this->assertSame(90, $type->getFill()->getRotationAngle());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_keeps_an_inaccessible_callback_message_in_the_batch(): void
    {
        $update = $this->pollBetweenMessages('callback_query', [
            'id' => 'callback-id',
            'from' => self::USER,
            'chat_instance' => '987654321',
            'message' => ['message_id' => 19, 'chat' => self::CHAT, 'date' => 0],
            'game_short_name' => 'play',
        ]);

        $this->assertSame('callback-id', $update->getCallbackQuery()->getId());
        $this->assertSame('play', $update->getCallbackQuery()->getGameShortName());
        $this->assertSame(0, $update->getRelatedMessage()->getDate());
        $this->assertSame(self::CHAT['id'], $update->getChat()->getId());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_preserves_inline_query_ids_and_optional_location_when_the_query_is_empty(): void
    {
        $id = '9223372036854775808';
        $update = $this->pollBetweenMessages('inline_query', [
            'id' => $id,
            'from' => self::USER,
            'query' => '',
            'offset' => '',
            'location' => ['latitude' => 51.5, 'longitude' => -0.1],
        ]);

        $query = $update->getInlineQuery();
        $this->assertSame($id, $query->getId());
        $this->assertSame('', $query->getQuery());
        $this->assertSame('', $query->getOffset());
        $this->assertSame(51.5, $query->getLocation()->getLatitude());
        $this->assertSame(self::USER['id'], $update->getFrom()->getId());
    }

    /**
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    public function test_it_keeps_the_poll_batch_when_paid_media_contains_mixed_variants(): void
    {
        $photo = ['file_id' => 'photo', 'file_unique_id' => 'photo-unique', 'width' => 320, 'height' => 240];
        $video = ['file_id' => 'video', 'file_unique_id' => 'video-unique', 'width' => 320, 'height' => 240, 'duration' => 5];
        $livePhoto = ['file_id' => 'live', 'file_unique_id' => 'live-unique'] + $video + ['photo' => [$photo]];
        $paidMedia = [
            ['type' => 'preview', 'width' => 320, 'height' => 240],
            ['type' => 'photo', 'photo' => [$photo]],
            ['type' => 'video', 'video' => $video + ['thumbnail' => $photo]],
            ['type' => 'live_photo', 'live_photo' => $livePhoto],
            ['type' => 'future_media', 'metadata' => ['value' => 123]],
        ];

        $update = $this->pollBetweenMessages('channel_post', [
            'message_id' => 21,
            'date' => self::DATE,
            'chat' => ['id' => -1004321, 'type' => 'channel', 'title' => 'Test channel'],
            'paid_media' => ['star_count' => 1, 'paid_media' => $paidMedia],
        ]);

        $info = $update->getChannelPost()->getPaidMedia();
        $this->assertSame(1, $info->getStarCount());
        $media = $info->getPaidMedia();
        $this->assertInstanceOf(PaidMediaPreview::class, $media[0]);
        $this->assertInstanceOf(PaidMediaPhoto::class, $media[1]);
        $this->assertInstanceOf(PaidMediaVideo::class, $media[2]);
        $this->assertInstanceOf(PaidMediaLivePhoto::class, $media[3]);
        $this->assertInstanceOf(UnknownObject::class, $media[4]);
        $this->assertSame('photo', $media[1]->getPhoto()->first()->getFileId());
        $this->assertSame('photo', $media[2]->getVideo()->getThumbnail()->getFileId());
        $this->assertSame('photo', $media[3]->getLivePhoto()->getPhoto()->first()->getFileId());
        $this->assertSame($paidMedia[4], $media[4]->toArray());
    }

    /**
     * @param  string  $type  Telegram update field.
     * @param  array<string, mixed>  $payload  Payload for the update under test.
     * @return Update The middle update from the polling batch.
     *
     * @throws TelegramSDKException|GuzzleException If polling fails.
     */
    private function pollBetweenMessages(string $type, array $payload): Update
    {
        $message = ['date' => self::DATE, 'chat' => self::CHAT];
        $batch = [
            ['update_id' => 10, 'message' => $message + ['message_id' => 20, 'text' => 'first']],
            ['update_id' => 11, $type => $payload],
            ['update_id' => 12, 'message' => $message + ['message_id' => 22, 'text' => '/start']],
        ];

        $updates = Mocker::createApiResponse($batch)->getUpdates(['offset' => 10, 'timeout' => 10]);

        $this->assertInstanceOf(Collection::class, $updates);
        $this->assertSame($batch, $updates->toArray());
        $this->assertSame('first', $updates[0]->getMessage()->getText());
        $this->assertSame('/start', $updates[2]->getMessage()->getText());
        $this->assertSame($type, $updates[1]->detectType());

        $queued = unserialize(serialize($updates[1]));
        $this->assertSame($batch[1], $queued->toArray());

        return $queued;
    }
}
