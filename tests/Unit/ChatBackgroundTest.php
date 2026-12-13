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
use Telegram\Bot\Tests\Mocks\Mocker;

class ChatBackgroundTest extends TestCase
{
    private const DOCUMENT = ['file_id' => 'background', 'file_unique_id' => 'unique'];

    public function test_it_keeps_the_whole_poll_batch_when_a_service_message_sets_a_background(): void
    {
        $background = [
            'type' => 'pattern',
            'document' => self::DOCUMENT,
            'fill' => ['type' => 'freeform_gradient', 'colors' => [1, 2, 3]],
            'intensity' => 50,
        ];
        $batch = [
            ['update_id' => 10, 'message' => ['text' => 'first']],
            ['update_id' => 11, 'message' => ['chat_background_set' => ['type' => $background]]],
            ['update_id' => 12, 'message' => ['text' => '/start']],
        ];

        $updates = Mocker::createApiResponse($batch)->getUpdates(['offset' => 10, 'timeout' => 10]);

        $this->assertSame($batch, $updates->toArray());
        $type = unserialize(serialize($updates[1]))->getMessage()->getChatBackgroundSet()->getType();
        $this->assertInstanceOf(BackgroundTypePattern::class, $type);
        $this->assertInstanceOf(Document::class, $type->getDocument());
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
}
