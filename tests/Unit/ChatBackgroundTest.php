<?php

namespace Telegram\Bot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Telegram\Bot\Objects\BackgroundFill;
use Telegram\Bot\Objects\BackgroundFillFreeformGradient;
use Telegram\Bot\Objects\BackgroundFillGradient;
use Telegram\Bot\Objects\BackgroundFillSolid;
use Telegram\Bot\Objects\BackgroundType;
use Telegram\Bot\Objects\BackgroundTypeChatTheme;
use Telegram\Bot\Objects\BackgroundTypeFill;
use Telegram\Bot\Objects\BackgroundTypePattern;
use Telegram\Bot\Objects\BackgroundTypeWallpaper;
use Telegram\Bot\Objects\Chat;
use Telegram\Bot\Objects\ChatBackground;
use Telegram\Bot\Objects\Document;
use Telegram\Bot\Requests\GetUpdatesRequest;
use Telegram\Bot\Tests\Mocks\Mocker;

class ChatBackgroundTest extends TestCase
{
    private const DOCUMENT = ['file_id' => 'background', 'file_unique_id' => 'unique'];

    private const THUMBNAIL = ['file_id' => 'preview', 'file_unique_id' => 'thumbnail', 'width' => 90, 'height' => 90];

    private const CHAT = ['id' => 1234, 'type' => 'private', 'first_name' => 'Alex'];

    /**
     * @dataProvider pollingBackgrounds
     *
     * @param  array<string, mixed>  $background  Telegram background variant.
     * @param  class-string<BackgroundType>  $expectedType  Background class.
     * @param  class-string<BackgroundFill>|null  $expectedFill  Fill class, when present.
     *
     * @throws \Telegram\Bot\Exceptions\TelegramSDKException If the mocked request fails.
     * @throws \GuzzleHttp\Exception\GuzzleException If the transport fails.
     */
    public function test_it_keeps_the_whole_poll_batch_when_a_service_message_sets_a_background(
        array $background,
        string $expectedType,
        ?string $expectedFill = null,
    ): void {
        $batch = [
            ['update_id' => 10, 'message' => self::message(20, ['text' => 'first'])],
            ['update_id' => 11, 'message' => self::message(21, ['chat_background_set' => ['type' => $background]])],
            ['update_id' => 12, 'message' => self::message(22, ['text' => '/start'])],
        ];

        $updates = Mocker::createApiResponse($batch)->getUpdates(['offset' => 10, 'timeout' => 10]);

        $this->assertSame($batch, $updates->toArray());
        $this->assertSame('first', $updates[0]->getMessage()->getText());
        $this->assertSame('chat_background_set', $updates[1]->getMessage()->detectType());
        $queuedUpdate = unserialize(serialize($updates[1]));
        $this->assertSame($batch[1], $queuedUpdate->toArray());

        $type = $queuedUpdate->getMessage()->getChatBackgroundSet()->getType();
        $this->assertSame($expectedType, $type::class);
        $this->assertSame($background['type'], $type->getType());
        if ($expectedFill !== null) {
            $this->assertSame($expectedFill, $type->getFill()::class);
            $this->assertSame($background['fill']['type'], $type->getFill()->getType());
            $this->assertSame($background['fill'], $type->getFill()->toArray());
        }
        if (isset($background['document'])) {
            $this->assertInstanceOf(Document::class, $type->getDocument());
            $this->assertSame('background', $type->getDocument()->getFileId());
            $this->assertSame('preview', $type->getDocument()->getThumbnail()->getFileId());
        }
        $this->assertSame('/start', $updates[2]->getMessage()->getText());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, class-string<BackgroundType>, 2?: class-string<BackgroundFill>}>
     */
    public static function pollingBackgrounds(): iterable
    {
        $fills = [
            'solid' => [['type' => 'solid', 'color' => 123], BackgroundFillSolid::class],
            'gradient' => [
                ['type' => 'gradient', 'top_color' => 1, 'bottom_color' => 2, 'rotation_angle' => 90],
                BackgroundFillGradient::class,
            ],
            'freeform gradient' => [
                ['type' => 'freeform_gradient', 'colors' => [1, 2, 3, 4]],
                BackgroundFillFreeformGradient::class,
            ],
            'unknown fill' => [['type' => 'future_fill', 'options' => ['color' => 123]], BackgroundFill::class],
        ];

        foreach ($fills as $name => [$fill, $fillClass]) {
            yield "fill with $name" => [
                ['type' => 'fill', 'fill' => $fill, 'dark_theme_dimming' => 20],
                BackgroundTypeFill::class,
                $fillClass,
            ];
            yield "pattern with $name" => [
                [
                    'type' => 'pattern',
                    'document' => self::DOCUMENT + ['thumbnail' => self::THUMBNAIL],
                    'fill' => $fill,
                    'intensity' => 50,
                ],
                BackgroundTypePattern::class,
                $fillClass,
            ];
        }

        yield 'wallpaper' => [
            [
                'type' => 'wallpaper',
                'document' => self::DOCUMENT + ['thumb' => self::THUMBNAIL],
                'dark_theme_dimming' => 10,
                'is_blurred' => true,
            ],
            BackgroundTypeWallpaper::class,
        ];
        yield 'chat theme' => [['type' => 'chat_theme', 'theme_name' => 'Sky'], BackgroundTypeChatTheme::class];
        yield 'unknown background' => [
            ['type' => 'future_background', 'options' => ['enabled' => true]],
            BackgroundType::class,
        ];
    }

    /**
     * @throws \Telegram\Bot\Exceptions\TelegramSDKException If the mocked request fails.
     * @throws \GuzzleHttp\Exception\GuzzleException If the transport fails.
     */
    public function test_it_keeps_the_async_poll_batch_when_a_pinned_message_contains_a_background(): void
    {
        $background = [
            'type' => 'pattern',
            'document' => self::DOCUMENT,
            'fill' => ['type' => 'freeform_gradient', 'colors' => [1, 2, 3]],
            'intensity' => 50,
        ];
        $batch = [
            ['update_id' => 10, 'message' => self::message(20, ['text' => 'first'])],
            ['update_id' => 11, 'message' => self::message(21, [
                'pinned_message' => self::message(19, ['chat_background_set' => ['type' => $background]]),
            ])],
            ['update_id' => 12, 'message' => self::message(22, ['text' => '/start'])],
        ];

        $request = (new GetUpdatesRequest)->setOffset(10)->setLimit(3);
        $response = Mocker::createApiResponse($batch)->setAsyncRequest(true)->getUpdates($request);

        $this->assertInstanceOf(\Closure::class, $response);
        $updates = $response();
        $this->assertSame($batch, $updates->toArray());
        $type = $updates[1]->getMessage()->getPinnedMessage()->getChatBackgroundSet()->getType();
        $this->assertInstanceOf(BackgroundTypePattern::class, $type);
        $this->assertNull($type->getDocument()->getThumbnail());
        $this->assertInstanceOf(BackgroundFillFreeformGradient::class, $type->getFill());
        $this->assertSame([1, 2, 3], $type->getFill()->getColors());
        $this->assertSame('/start', $updates[2]->getMessage()->getText());
    }

    public function test_it_hydrates_chat_themes_wallpapers_and_color_fills(): void
    {
        $chat = new Chat(['background' => ['type' => ['type' => 'chat_theme', 'theme_name' => 'Sky']]]);
        $theme = $chat->getBackground()->getType();
        $this->assertInstanceOf(BackgroundTypeChatTheme::class, $theme);
        $this->assertSame('Sky', $theme->getThemeName());

        $wallpaper = BackgroundType::fromArray(['type' => 'wallpaper', 'document' => self::DOCUMENT, 'dark_theme_dimming' => 10]);
        $this->assertInstanceOf(BackgroundTypeWallpaper::class, $wallpaper);
        $this->assertSame('background', $wallpaper->getDocument()->getFileId());

        $solid = ['type' => 'solid', 'color' => 123];
        $gradient = ['type' => 'gradient', 'top_color' => 1, 'bottom_color' => 2, 'rotation_angle' => 90];
        foreach ([BackgroundFillSolid::class => $solid, BackgroundFillGradient::class => $gradient] as $class => $fill) {
            $data = ['type' => 'fill', 'fill' => $fill, 'dark_theme_dimming' => 20];
            $type = (new ChatBackground(['type' => $data]))->getType();
            $this->assertInstanceOf(BackgroundTypeFill::class, $type);
            $this->assertInstanceOf($class, $type->getFill());
            $this->assertSame($data, $type->toArray());
        }
    }

    public function test_it_preserves_unknown_variants_and_explicit_subclass_factories(): void
    {
        $data = ['type' => 'future', 'extra' => ['field' => true]];
        $this->assertSame($data, BackgroundType::fromArray($data)->toArray());
        $fill = BackgroundType::fromArray(['type' => 'fill', 'fill' => $data])->getFill();
        $this->assertInstanceOf(BackgroundFill::class, $fill);
        $this->assertSame($data, $fill->toArray());
        $this->assertInstanceOf(BackgroundTypeChatTheme::class, BackgroundTypeChatTheme::fromArray(['theme_name' => 'Sky']));
        $this->assertInstanceOf(BackgroundFillSolid::class, BackgroundFillSolid::fromArray(['color' => 123]));
    }

    /**
     * @param  int  $messageId  Identifier within the chat.
     * @param  array<string, mixed>  $content  Message fields specific to the fixture.
     * @return array<string, mixed> Telegram message payload.
     */
    private static function message(int $messageId, array $content): array
    {
        return ['message_id' => $messageId, 'date' => 1700000000, 'chat' => self::CHAT] + $content;
    }
}
