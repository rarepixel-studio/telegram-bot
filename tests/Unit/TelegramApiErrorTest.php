<?php

namespace Telegram\Bot\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Telegram\Bot\Api;
use Telegram\Bot\Exceptions as Errors;
use Telegram\Bot\HttpClients\GuzzleHttpClient;

class TelegramApiErrorTest extends TestCase
{
    /**
     * @return list<array{int,string,class-string<Errors\TelegramResponseException>}>
     */
    public static function responses(): array
    {
        return [
            [400, 'Bad Request: MEDIA_FILE_INVALID', Errors\TelegramInvalidMediaException::class],
            [400, 'Bad Request: wrong file identifier/HTTP URL specified', Errors\TelegramInvalidFileIdException::class],
            [400, 'Bad Request: wrong remote file id specified: Wrong padding in the string', Errors\TelegramInvalidFileIdException::class],
            [400, 'Bad Request: file is too big', Errors\TelegramFileTooLargeException::class],
            [400, 'Bad Request: file must be non-empty', Errors\TelegramEmptyFileException::class],
            [400, 'Bad Request: failed to get HTTP URL content', Errors\TelegramFileUrlException::class],
            [400, 'Bad Request: wrong type of the web page content', Errors\TelegramFileUrlException::class],
            [400, 'Bad Request: not enough rights to send music to the chat', Errors\TelegramSendPermissionException::class],
            [403, 'Forbidden: not enough rights to send photos to the chat', Errors\TelegramSendPermissionException::class],
            [400, 'Bad Request: not enough rights to send text messages to the chat', Errors\TelegramSendPermissionException::class],
            [400, 'Bad Request: CHAT_SEND_AUDIOS_FORBIDDEN', Errors\TelegramSendPermissionException::class],
            [400, 'Bad Request: not enough rights to delete messages', Errors\TelegramPermissionDeniedException::class],
            [403, 'Forbidden: bot is not a member of the channel chat', Errors\TelegramPermissionDeniedException::class],
            [403, 'Forbidden: bot was blocked by the user', Errors\TelegramBotBlockedException::class],
            [403, 'Forbidden: bot was kicked from the supergroup chat', Errors\TelegramBotKickedException::class],
            [403, 'Forbidden: user is deactivated', Errors\TelegramUserDeactivatedException::class],
            [400, 'Bad Request: chat not found', Errors\TelegramChatNotFoundException::class],
            [400, 'Bad Request: PARTICIPANT_ID_INVALID', Errors\TelegramInvalidUserIdException::class],
            [400, 'Bad Request: user not found', Errors\TelegramInvalidUserIdException::class],
            [400, 'Bad Request: group chat was upgraded to a supergroup chat', Errors\TelegramChatMigratedException::class],
            [400, 'Bad Request: message to edit not found', Errors\TelegramMessageNotFoundException::class],
            [400, 'Bad Request: message to delete not found', Errors\TelegramMessageToDeleteNotFoundException::class],
            [400, 'Bad Request: message to reply not found', Errors\TelegramMessageNotFoundException::class],
            [400, 'Bad Request: TOPIC_CLOSED', Errors\TelegramTopicClosedException::class],
            [400, 'Bad Request: TOPIC_CLOSED_SUFFIX', Errors\TelegramResponseException::class],
            [400, 'Bad Request: message to delete not found elsewhere', Errors\TelegramResponseException::class],
            [500, 'Bad Request: TOPIC_CLOSED', Errors\TelegramServerException::class],
            [400, 'Bad Request: message is not modified: specified new message content is the same', Errors\TelegramMessageNotModifiedException::class],
            [400, 'Bad Request: MESSAGE_ID_INVALID', Errors\TelegramInvalidMessageIdException::class],
            [400, 'Bad Request: query is too old and response timeout expired or query ID is invalid', Errors\TelegramQueryExpiredException::class],
            [400, 'Bad Request: QUERY_ID_INVALID', Errors\TelegramInvalidQueryException::class],
            [400, 'Bad Request: message caption is too long', Errors\TelegramMessageTooLongException::class],
            [400, 'Bad Request: message is too long', Errors\TelegramMessageTooLongException::class],
            [400, 'Bad Request: can\'t parse entities: unclosed tag', Errors\TelegramEntityParseException::class],
            [401, 'Unauthorized', Errors\TelegramUnauthorizedException::class],
            [404, 'Not Found', Errors\TelegramNotFoundException::class],
            [409, 'Conflict: terminated by other getUpdates request', Errors\TelegramConflictException::class],
            [429, 'Too Many Requests', Errors\TelegramRateLimitException::class],
            [502, 'Bad Gateway', Errors\TelegramServerException::class],
            [400, 'Bad Request: unknown validation error', Errors\TelegramResponseException::class],
            [400, 'Bad Request: MEDIA_FILE_INVALID_SUFFIX', Errors\TelegramResponseException::class],
            [400, 'Bad Request: invalid message content: not enough rights to send music to the chat', Errors\TelegramResponseException::class],
            [500, 'Bad Request: MEDIA_FILE_INVALID', Errors\TelegramServerException::class],
        ];
    }

    /**
     * @dataProvider responses
     *
     * @param  class-string<Errors\TelegramResponseException>  $expected
     */
    public function test_it_classifies_sync_and_async_api_errors(int $code, string $message, string $expected): void
    {
        foreach ([false, true] as $async) {
            $error = $this->error($code, $message, [], $async);
            $this->assertSame($expected, $error::class);
            $this->assertSame($message, $error->getMessage());
            $this->assertSame($code, $error->getCode());
            $this->assertSame($code, $error->getHttpStatusCode());
            $this->assertSame($message, $error->getResponseData()['description']);
            $this->assertSame($error->getResponse()->getRequestException(), $error->getPrevious());
        }
    }

    public function test_it_preserves_the_missing_message_catch_for_deletes(): void
    {
        $error = $this->error(400, 'Bad Request: message to delete not found');
        $this->assertInstanceOf(Errors\TelegramMessageNotFoundException::class, $error);
    }

    public function test_it_preserves_parameters_without_depending_on_the_description(): void
    {
        $limited = $this->error(400, 'New wording', ['retry_after' => 7]);
        $this->assertInstanceOf(Errors\TelegramRateLimitException::class, $limited);
        $this->assertSame(7, $limited->retryAfter());
        $this->assertNull($this->error(429, 'Slow down')->retryAfter());
        $migrated = $this->error(400, 'New wording', ['migrate_to_chat_id' => -1001234567890]);
        $this->assertInstanceOf(Errors\TelegramChatMigratedException::class, $migrated);
        $this->assertSame(-1001234567890, $migrated->getResponseParameters()->getMigrateToChatId());
    }

    public function test_it_keeps_send_restrictions_separate_from_blocked_users_and_invalid_files(): void
    {
        $denied = $this->error(400, 'Bad Request: not enough rights to send music to the chat');
        $this->assertInstanceOf(Errors\TelegramPermissionDeniedException::class, $denied);
        $this->assertTrue(Errors\Cause::sendPermissionDenied()($denied));
        $this->assertFalse(Errors\Cause::botWasBlockedOrKicked($denied));
        $this->assertFalse(Errors\Cause::invalidFileId($denied));
        $blocked = $this->error(403, 'Forbidden: bot was blocked by the user');
        $this->assertInstanceOf(Errors\TelegramUserUnreachableException::class, $blocked);
        $this->assertTrue(Errors\Cause::userBlocked($blocked));
        $this->assertFalse(Errors\Cause::sendPermissionDenied($blocked));
        $media = $this->error(400, 'Bad Request: MEDIA_FILE_INVALID');
        $this->assertFalse(Errors\Cause::invalidFileId($media));
        $this->assertTrue(Errors\Cause::invalidFileId()($this->error(400, 'Bad Request: wrong file identifier')));
    }

    /**
     * @param  array<string,int>  $parameters
     *
     * @throws Errors\TelegramSDKException
     */
    private function error(int $code, string $message, array $parameters = [], bool $async = false): Errors\TelegramResponseException
    {
        $body = ['ok' => false, 'error_code' => $code, 'description' => $message, 'parameters' => $parameters];
        $handler = HandlerStack::create(new MockHandler([new Response($code, [], json_encode($body))]));
        $api = new Api('mock-token', $async, new GuzzleHttpClient(new Client(['handler' => $handler])));
        try {
            $result = $api->sendMessage(['chat_id' => 1, 'text' => 'test']);
            if ($async) {
                $this->assertInstanceOf(\Closure::class, $result);
                $result();
            }
            $this->fail('Telegram error should throw.');
        } catch (Errors\TelegramResponseException $e) {
            return $e;
        }
    }
}
