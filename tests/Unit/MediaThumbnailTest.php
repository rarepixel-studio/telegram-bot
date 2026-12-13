<?php

namespace Telegram\Bot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Telegram\Bot\Objects\Animation;
use Telegram\Bot\Objects\Audio;
use Telegram\Bot\Objects\Document;
use Telegram\Bot\Objects\PhotoSize;
use Telegram\Bot\Objects\Sticker;
use Telegram\Bot\Objects\StickerSet;
use Telegram\Bot\Objects\Update;
use Telegram\Bot\Objects\Video;
use Telegram\Bot\Objects\VideoNote;

class MediaThumbnailTest extends TestCase
{
    private const THUMBNAIL = [
        'file_id' => 'preview',
        'file_unique_id' => 'unique-preview',
        'width' => 120,
        'height' => 90,
    ];

    /**
     * @return array<string, array{class-string}>
     */
    public static function mediaTypes(): array
    {
        return [
            'animation' => [Animation::class],
            'audio' => [Audio::class],
            'document' => [Document::class],
            'video' => [Video::class],
            'video note' => [VideoNote::class],
            'sticker' => [Sticker::class],
            'sticker set' => [StickerSet::class],
        ];
    }

    /**
     * @dataProvider mediaTypes
     *
     * @param  class-string  $class  Media object to hydrate.
     */
    public function test_it_maps_either_thumbnail_field_and_preserves_the_original_key(string $class): void
    {
        foreach (['thumbnail', 'thumb'] as $field) {
            $data = [$field => self::THUMBNAIL];
            $media = new $class($data);

            $this->assertInstanceOf(PhotoSize::class, $media->get($field));
            $this->assertSame($media->get($field), $media->getThumbnail());
            $this->assertSame($media->getThumbnail(), $media->getThumb());
            $this->assertSame($data, $media->toArray());
        }
    }

    /**
     * @dataProvider mediaTypes
     *
     * @param  class-string  $class  Media object to restore.
     */
    public function test_it_reads_raw_thumbnails_from_older_queued_objects(string $class): void
    {
        foreach (['thumbnail', 'thumb'] as $field) {
            $media = new $class([]);
            $media[$field] = self::THUMBNAIL;
            $restored = unserialize(serialize($media));

            $this->assertSame(self::THUMBNAIL, $restored->getThumb()->toArray());
            $this->assertSame($restored->getThumb(), $restored->getThumbnail());
            $this->assertSame([$field => self::THUMBNAIL], $restored->toArray());
        }
    }

    /**
     * @dataProvider mediaTypes
     *
     * @param  class-string  $class  Media object to hydrate.
     */
    public function test_it_prefers_the_current_thumbnail_and_allows_missing_thumbnails(string $class): void
    {
        $current = new PhotoSize(self::THUMBNAIL);
        $media = new $class(['thumbnail' => $current, 'thumb' => ['file_id' => 'old']]);
        $this->assertSame($current, $media->getThumb());
        $this->assertSame($current, $media->getThumbnail());

        $empty = new $class([]);
        $this->assertNull($empty->getThumbnail());
        $this->assertNull($empty->getThumb());
    }

    public function test_it_converts_nested_relations_to_plain_arrays_without_changing_the_update(): void
    {
        $data = ['update_id' => 1, 'message' => [
            'video' => ['thumbnail' => self::THUMBNAIL, 'cover' => [self::THUMBNAIL]],
            'reply_to_message' => ['animation' => ['thumb' => self::THUMBNAIL]],
            'quote' => ['rich_texts' => ['plain', ['type' => 'bold', 'text' => 'quoted']]],
        ]];
        $update = new Update($data);
        $video = $update->getMessage()->getVideo();

        $this->assertSame($data, $update->toArray());
        $this->assertSame($video, $update->getMessage()->getVideo());
        $this->assertInstanceOf(PhotoSize::class, $video->getCover()->first());
        $this->assertInstanceOf(PhotoSize::class, $video->getThumbnail());
    }

    public function test_it_hydrates_only_the_requested_field_when_reading_a_queued_thumbnail(): void
    {
        $video = new Video([]);
        $video['thumbnail'] = self::THUMBNAIL;
        $video['thumb'] = ['file_id' => 'old'];
        $restored = unserialize(serialize($video));

        $this->assertSame(self::THUMBNAIL, $restored->getThumb()->toArray());
        $this->assertSame($restored->getThumbnail(), $restored->get('thumbnail'));
        $this->assertSame(['file_id' => 'old'], $restored->get('thumb'));
    }
}
