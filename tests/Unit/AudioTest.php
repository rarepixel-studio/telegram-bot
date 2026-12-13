<?php

namespace Telegram\Bot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Telegram\Bot\Objects\Audio;
use Telegram\Bot\Objects\Message;
use Telegram\Bot\Objects\PhotoSize;

class AudioTest extends TestCase
{
    private const COVER = [
        'file_id' => 'cover',
        'file_unique_id' => 'cover-unique',
        'width' => 160,
        'height' => 160,
    ];

    /**
     * @return array<string, array{string}>
     */
    public static function thumbnailFields(): array
    {
        return [
            'current' => ['thumbnail'],
            'legacy' => ['thumb'],
        ];
    }

    /**
     * @dataProvider thumbnailFields
     */
    public function test_it_maps_the_cover_when_receiving_an_audio_message(string $field): void
    {
        $message = new Message(['audio' => [
            'file_id' => 'song',
            'file_unique_id' => 'song-unique',
            'duration' => 180,
            $field => self::COVER,
        ]]);

        $audio = $message->getAudio();
        $this->assertInstanceOf(PhotoSize::class, $audio->get($field));
        $this->assertSame($audio->get($field), $audio->getThumb());
        $this->assertSame($audio->getThumb(), $audio->getThumbnail());
        $this->assertSame(self::COVER, $audio->toArray()[$field]);
    }

    /**
     * @dataProvider thumbnailFields
     */
    public function test_it_reads_a_raw_cover_when_restoring_audio_queued_by_older_versions(string $field): void
    {
        $audio = new Audio([]);
        $audio[$field] = self::COVER;

        $restored = unserialize(serialize($audio));

        $this->assertSame(self::COVER, $restored->getThumb()->toArray());
        $this->assertSame(self::COVER, $restored->getThumbnail()->toArray());
    }

    public function test_it_prefers_the_current_cover_when_both_fields_are_present(): void
    {
        $cover = new PhotoSize(self::COVER);
        $audio = new Audio(['thumb' => ['file_id' => 'old-cover'], 'thumbnail' => $cover]);

        $this->assertSame($cover, $audio->getThumb());
        $this->assertSame($cover, $audio->getThumbnail());
    }

    public function test_it_returns_null_when_there_is_no_cover(): void
    {
        $audio = new Audio([]);

        $this->assertNull($audio->getThumb());
        $this->assertNull($audio->getThumbnail());
    }
}
