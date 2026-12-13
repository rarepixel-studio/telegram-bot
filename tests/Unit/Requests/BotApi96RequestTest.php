<?php

namespace Telegram\Bot\Tests\Unit\Requests;

use Closure;
use GuzzleHttp\Exception\GuzzleException;
use PHPUnit\Framework\TestCase;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Exceptions\TelegramValidationException;
use Telegram\Bot\Objects\KeyboardButton;
use Telegram\Bot\Objects\PreparedKeyboardButton;
use Telegram\Bot\Requests\GetManagedBotTokenRequest;
use Telegram\Bot\Requests\ReplaceManagedBotTokenRequest;
use Telegram\Bot\Requests\SavePreparedKeyboardButtonRequest;
use Telegram\Bot\TelegramRequest;
use Telegram\Bot\Tests\Mocks\Mocker;

class BotApi96RequestTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<GetManagedBotTokenRequest|ReplaceManagedBotTokenRequest>, string}>
     */
    public static function tokenRequests(): iterable
    {
        yield 'get' => [GetManagedBotTokenRequest::class, 'getManagedBotToken'];
        yield 'replace' => [ReplaceManagedBotTokenRequest::class, 'replaceManagedBotToken'];
    }

    /**
     * @dataProvider tokenRequests
     *
     * @param  class-string<GetManagedBotTokenRequest|ReplaceManagedBotTokenRequest>  $class  Request class.
     * @param  string  $method  Expected Telegram endpoint.
     *
     * @throws TelegramSDKException|GuzzleException If the mocked request fails.
     */
    public function test_it_sends_the_managed_bot_user_id_and_reads_the_result(string $class, string $method): void
    {
        $request = new $class(botId: 123);
        $this->assertSame(['method' => $method, 'user_id' => 123], $request->toWebhookPayload());
        foreach ([false, true] as $async) {
            $api = Mocker::createApiResponse('mock-result')->setAsyncRequest($async);
            $api->onSending(function (TelegramRequest $sent) use ($method): void {
                $this->assertSame($method, $sent->getEndpoint());
                $this->assertSame(['user_id' => 123], $sent->getParams());
            });

            if ($async) {
                $resolve = $api->handleRequest($request);
                $this->assertInstanceOf(Closure::class, $resolve);
                $this->assertSame('mock-result', $resolve());
            } else {
                $this->assertSame('mock-result', $api->$method($request));
            }
        }
    }

    /**
     * @dataProvider tokenRequests
     *
     * @param  class-string<GetManagedBotTokenRequest|ReplaceManagedBotTokenRequest>  $class  Request class.
     * @param  string  $method  Expected Telegram endpoint.
     *
     * @throws TelegramValidationException For an invalid user ID.
     */
    public function test_it_rejects_an_invalid_managed_bot_id(string $class, string $method): void
    {
        $request = new $class(0);
        $this->assertSame($method, $request->getMethod());
        $this->expectException(TelegramValidationException::class);
        $request->validate();
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function preparedButtons(): iterable
    {
        yield 'users' => [['text' => 'Users', 'request_users' => ['request_id' => 0]]];
        yield 'chat' => [['text' => 'Chat', 'request_chat' => ['request_id' => -1, 'chat_is_channel' => false]]];
        yield 'managed bot' => [['text' => 'Bot', 'request_managed_bot' => ['request_id' => 1]]];
    }

    /**
     * @dataProvider preparedButtons
     *
     * @param  array<string, mixed>  $button  Supported button payload.
     *
     * @throws TelegramSDKException|GuzzleException If the mocked request fails.
     */
    public function test_it_serializes_prepared_buttons_for_api_and_webhook_requests(array $button): void
    {
        $request = new SavePreparedKeyboardButtonRequest(123, $button);
        $this->assertSame([
            'method' => 'savePreparedKeyboardButton', 'user_id' => 123, 'button' => $button,
        ], $request->toWebhookPayload());

        $api = Mocker::createApiResponse(['id' => 'prepared']);
        $api->onSending(function (TelegramRequest $sent) use ($button): void {
            $this->assertSame('savePreparedKeyboardButton', $sent->getEndpoint());
            $this->assertSame(['user_id' => 123, 'button' => json_encode($button)], $sent->getParams());
        });
        $result = $api->savePreparedKeyboardButton($request);
        $this->assertInstanceOf(PreparedKeyboardButton::class, $result);
        $this->assertSame('prepared', $result->getId());

        $typed = new SavePreparedKeyboardButtonRequest(123, KeyboardButton::fromArray($button));
        $this->assertSame($request->toArray(), $typed->toArray());
        $resolve = Mocker::createApiResponse(['id' => 'async'])->setAsyncRequest(true)->handleRequest($typed);
        $this->assertInstanceOf(Closure::class, $resolve);
        $this->assertSame('async', $resolve()->getId());
    }

    /**
     * @return iterable<string, array{int, array<string, mixed>}>
     */
    public static function invalidButtons(): iterable
    {
        yield 'invalid user' => [0, ['text' => 'Users', 'request_users' => ['request_id' => 1]]];
        yield 'plain text' => [123, ['text' => 'Text']];
        yield 'contact' => [123, ['text' => 'Contact', 'request_contact' => true]];
        yield 'missing chat criteria' => [123, ['text' => 'Chat', 'request_chat' => ['request_id' => 1]]];
        yield 'missing managed bot request ID' => [123, ['text' => 'Bot', 'request_managed_bot' => []]];
        yield 'out-of-range request ID' => [123, ['text' => 'Users', 'request_users' => ['request_id' => 2147483648]]];
        yield 'multiple actions' => [123, [
            'text' => 'Choose', 'request_users' => ['request_id' => 1], 'request_managed_bot' => ['request_id' => 2],
        ]];
    }

    /**
     * @dataProvider invalidButtons
     *
     * @param  int  $userId  Target user.
     * @param  array<string, mixed>  $button  Invalid button payload.
     *
     * @throws TelegramValidationException For invalid button requests.
     */
    public function test_it_rejects_invalid_prepared_keyboard_buttons(int $userId, array $button): void
    {
        $this->expectException(TelegramValidationException::class);
        (new SavePreparedKeyboardButtonRequest($userId, $button))->validate();
    }
}
