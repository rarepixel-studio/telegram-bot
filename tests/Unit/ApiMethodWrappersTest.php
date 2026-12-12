<?php

namespace Telegram\Bot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Exceptions\TelegramValidationException;
use Telegram\Bot\Objects\Message;
use Telegram\Bot\Requests\SendMessageRequest;
use Telegram\Bot\Requests\SetChatTitleRequest;
use Telegram\Bot\Tests\Mocks\Mocker;

class ApiMethodWrappersTest extends TestCase
{
    /**
     * Exercise actual HTTP response parsing in synchronous and asynchronous modes.
     *
     *
     * @throws TelegramSDKException
     * @throws TelegramValidationException
     */
    public function test_edit_confirmations_preserve_chat_identity_and_inline_text_acknowledgements(): void
    {
        $inlineModesByMethod = [
            'editMessageText' => [false, true],
            'editMessageCaption' => [false],
            'editMessageReplyMarkup' => [false],
        ];

        foreach ($inlineModesByMethod as $method => $inlineModes) {
            foreach ([false, true] as $async) {
                foreach ($inlineModes as $inline) {
                    $payload = $inline ? true : ['message_id' => 71, 'chat' => ['id' => -10023, 'type' => 'channel']];
                    $api = Mocker::createApiResponse($payload);
                    $api->setAsyncRequest($async);
                    $params = ($inline ? ['inline_message_id' => 'inline-edit-contract'] : ['chat_id' => -10023, 'message_id' => 71])
                        + ['text' => 'Edited', 'caption' => 'Edited', 'reply_markup' => '{"inline_keyboard":[]}'];
                    $response = $api->{$method}($params);
                    if ($async) {
                        $this->assertInstanceOf(\Closure::class, $response);
                        $response = $response();
                    }
                    if ($inline) {
                        $this->assertTrue($response, $method.' must preserve the inline acknowledgement.');
                    } else {
                        $this->assertInstanceOf(Message::class, $response);
                        $this->assertSame(71, $response->getMessageId());
                        $this->assertSame(-10023, $response->getChat()->getId());
                    }
                }
            }
        }
    }

    /** @test */
    public function it_returns_same_message_for_send_message_when_using_array_or_request(): void
    {
        $payload = [
            'message_id' => 100,
            'text' => 'Hello',
            'chat' => [
                'id' => 123,
                'type' => 'private',
            ],
        ];

        $apiArray = Mocker::createApiResponse($payload);
        $apiRequest = Mocker::createApiResponse($payload);

        $responseArray = $apiArray->sendMessage(['chat_id' => 123, 'text' => 'Hello']);
        $responseRequest = $apiRequest->sendMessage(new SendMessageRequest(123, 'Hello'));

        $this->assertInstanceOf(Message::class, $responseArray);
        $this->assertInstanceOf(Message::class, $responseRequest);
        $this->assertEquals($responseArray->getMessageId(), $responseRequest->getMessageId());
        $this->assertEquals($responseArray->getText(), $responseRequest->getText());
    }

    /** @test */
    public function it_returns_same_result_for_set_chat_title_when_using_array_or_request(): void
    {
        $apiArray = Mocker::createApiResponse(true);
        $apiRequest = Mocker::createApiResponse(true);

        $responseArray = $apiArray->setChatTitle(['chat_id' => 123, 'title' => 'Title']);
        $responseRequest = $apiRequest->setChatTitle(new SetChatTitleRequest(123, 'Title'));

        $this->assertTrue($responseArray);
        $this->assertTrue($responseRequest);
    }
}
