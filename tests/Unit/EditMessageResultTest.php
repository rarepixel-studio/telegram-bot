<?php

namespace Telegram\Bot\Tests\Unit;

use Closure;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Telegram\Bot\Api;
use Telegram\Bot\Contracts\ApiInterface;
use Telegram\Bot\Exceptions\TelegramMalformedResponseException;
use Telegram\Bot\Objects\Message;
use Telegram\Bot\Tests\Mocks\Mocker;

final class EditMessageResultTest extends TestCase
{
    public function test_it_preserves_message_identity_and_boolean_acknowledgements_in_both_request_modes(): void
    {
        $message = ['message_id' => 43, 'chat' => ['id' => -10021, 'type' => 'channel']];
        $methods = [
            'editMessageText' => ['text' => 'Edited text'],
            'editMessageCaption' => ['caption' => 'Edited caption'],
            'editMessageMedia' => ['media' => ['type' => 'video', 'media' => 'video-file-id']],
            'editMessageReplyMarkup' => ['reply_markup' => ['inline_keyboard' => []]],
        ];

        foreach ($methods as $method => $params) {
            foreach ([false, true] as $async) {
                $chatApi = Mocker::createApiResponse($message)->setAsyncRequest($async);
                $chatResult = $chatApi->editMessageWithResult($method, $params + ['chat_id' => -10021, 'message_id' => 43]);
                self::assertSame($async, $chatResult instanceof Closure);
                $confirmed = $async ? $chatResult() : $chatResult;
                self::assertInstanceOf(Message::class, $confirmed);
                self::assertSame(43, $confirmed->getMessageId());
                self::assertSame(-10021, $confirmed->getChat()->getId());

                $inlineApi = Mocker::createApiResponse(true)->setAsyncRequest($async);
                $inlineResult = $inlineApi->editMessageWithResult($method, $params + ['inline_message_id' => 'inline-id']);
                self::assertSame($async, $inlineResult instanceof Closure);
                self::assertTrue($async ? $inlineResult() : $inlineResult);
            }
        }
    }

    public function test_it_preserves_legacy_edit_wrapper_results(): void
    {
        $inline = ['inline_message_id' => 'inline-id'];
        self::assertTrue(Mocker::createApiResponse(true)->editMessageText($inline + ['text' => 'Edited']));
        self::assertSame([true], Mocker::createApiResponse(true)->editMessageCaption($inline)->toArray());
        self::assertSame([true], Mocker::createApiResponse(true)->editMessageReplyMarkup($inline)->toArray());

        $chat = ['chat_id' => -10021, 'message_id' => 43, 'media' => ['type' => 'video', 'media' => 'video-file-id']];
        $message = ['message_id' => 43, 'chat' => ['id' => -10021, 'type' => 'channel']];
        self::assertTrue(Mocker::createApiResponse($message)->editMessageMedia($chat));
    }

    public function test_it_keeps_new_methods_available_without_requiring_them_in_existing_implementations(): void
    {
        foreach ([
            'editMessageWithResult', 'sendWidget', 'sendSharedWidget', 'answerWidgetQuery', 'editMessageWidgetData',
            'editSharedWidgetData', 'getChatShareThemeBackdrops', 'getUniqueGift', 'deleteBusinessAccountGift',
        ] as $method) {
            self::assertTrue(method_exists(Api::class, $method));
            self::assertFalse(method_exists(ApiInterface::class, $method));
        }
    }

    public function test_it_rejects_an_unsupported_method_before_sending(): void
    {
        $api = new Api('mock-token');
        $api->onSending(static function (): void {
            self::fail('An unsupported edit method must never send a request.');
        });

        $this->expectException(InvalidArgumentException::class);
        $api->editMessageWithResult('sendMessage', []);
    }

    public function test_it_rejects_an_unexpected_success_result(): void
    {
        $this->expectException(TelegramMalformedResponseException::class);
        Mocker::createApiResponse('true')->editMessageWithResult('editMessageText', ['inline_message_id' => 'inline-id', 'text' => 'Edited']);
    }
}
