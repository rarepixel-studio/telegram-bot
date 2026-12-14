<?php

namespace Telegram\Bot\Exceptions;

use Exception;
use Telegram\Bot\Objects\ResponseParameters;
use Telegram\Bot\TelegramResponse;

/**
 * Class TelegramResponseException.
 */
class TelegramResponseException extends TelegramSDKException
{
    /**
     * @var TelegramResponse The response that threw the exception.
     */
    protected TelegramResponse $response;

    /**
     * @var array Decoded response.
     */
    protected array $responseData;

    /**
     * Creates a TelegramResponseException.
     *
     * @param  TelegramResponse  $response  The response that threw the exception.
     */
    public function __construct(TelegramResponse $response, string $message = '', int $code = 0, ?Exception $previous = null)
    {
        $this->response = $response;
        $this->responseData = $response->getDecodedBody();

        parent::__construct($message, $code, $previous);
    }

    /**
     * A factory for creating the appropriate exception based on the response from Telegram.
     *
     * @param  TelegramResponse  $response  The response that threw the exception.
     */
    public static function create(TelegramResponse $response): TelegramResponseException
    {
        $data = $response->getDecodedBody();

        if (! isset($data['ok']) || ($data['ok'] === true && ! isset($data['result']))) {
            if ($response->getRequestException()) {
                return new TelegramMalformedResponseException($response, $response->getBody(), $response->getHttpStatusCode(), $response->getRequestException());
            }

            return new TelegramMalformedResponseException($response, $response->getBody(), $response->getHttpStatusCode());
        }

        $code = $data['error_code'] ?? -1;
        $message = $data['description'] ?? 'Unknown error from API.';

        $previous = $response->getRequestException();
        $exception = new static($response, $message, $code, $previous);
        $class = static::resolveException($exception);

        return $class === static::class ? $exception : new $class($response, $message, $code, $previous);
    }

    /**
     * @param  TelegramResponseException  $error  The original Bot API error.
     * @return class-string<TelegramResponseException> A catchable subtype or the original class.
     */
    protected static function resolveException(TelegramResponseException $error): string
    {
        $code = $error->getCode();
        $parameters = $error->getResponseData()['parameters'] ?? [];
        $message = strtolower($error->getMessage());

        return match (true) {
            $code === 429 || ($parameters['retry_after'] ?? 0) > 0 => TelegramRateLimitException::class,
            isset($parameters['migrate_to_chat_id']) => TelegramChatMigratedException::class,
            $code === 401 => TelegramUnauthorizedException::class,
            $code === 404 => TelegramNotFoundException::class,
            $code === 409 => TelegramConflictException::class,
            $code >= 500 && $code < 600 => TelegramServerException::class,
            str_contains($message, 'bot was blocked by the user') => TelegramBotBlockedException::class,
            str_contains($message, 'user is deactivated') => TelegramUserDeactivatedException::class,
            Cause::botWasKicked($error) => TelegramBotKickedException::class,
            Cause::botWasBlockedOrKicked($error) => TelegramUserUnreachableException::class,
            Cause::sendPermissionDenied($error) => TelegramSendPermissionException::class,
            $code === 403 => TelegramPermissionDeniedException::class,
            $code === 400 => static::resolveBadRequestException($error->getMessage()),
            default => static::class,
        };
    }

    /**
     * @param  string  $message  Original Telegram description.
     * @return class-string<TelegramResponseException> Exception for a recognized 400 response.
     */
    protected static function resolveBadRequestException(string $message): string
    {
        $reason = preg_replace('/^bad request:\s*/', '', strtolower(trim($message)));

        if (str_contains($reason, 'chat not found')) {
            return TelegramChatNotFoundException::class;
        }

        if (str_contains($reason, 'participant_id_invalid') || str_contains($reason, 'user not found')) {
            return TelegramInvalidUserIdException::class;
        }

        return match ($reason) {
            'user_id_invalid' => TelegramInvalidUserIdException::class,
            'group chat was upgraded to a supergroup chat' => TelegramChatMigratedException::class,
            'chat_admin_required' => TelegramPermissionDeniedException::class,
            'media_file_invalid' => TelegramInvalidMediaException::class,
            'file is too big' => TelegramFileTooLargeException::class,
            'file must be non-empty' => TelegramEmptyFileException::class,
            'failed to get http url content', 'wrong http url specified',
            'wrong type of the web page content' => TelegramFileUrlException::class,
            'topic_closed' => TelegramTopicClosedException::class,
            'message to delete not found' => TelegramMessageToDeleteNotFoundException::class,
            'message to edit not found', 'message to forward not found',
            'message to reply not found', 'message to copy not found' => TelegramMessageNotFoundException::class,
            'message_id_invalid' => TelegramInvalidMessageIdException::class,
            'query_id_invalid', 'query id is invalid' => TelegramInvalidQueryException::class,
            'message is too long', 'message caption is too long' => TelegramMessageTooLongException::class,
            default => match (true) {
                str_starts_with($reason, 'not enough rights ') => TelegramPermissionDeniedException::class,
                str_starts_with($reason, 'wrong file identifier'),
                str_starts_with($reason, 'wrong remote file id specified') => TelegramInvalidFileIdException::class,
                str_starts_with($reason, 'message is not modified') => TelegramMessageNotModifiedException::class,
                str_starts_with($reason, 'query is too old') => TelegramQueryExpiredException::class,
                str_starts_with($reason, "can't parse entities") => TelegramEntityParseException::class,
                default => static::class,
            },
        };
    }

    /**
     * Checks isset and returns that or a default value.
     */
    private function get(string $key, mixed $default = null): mixed
    {
        if (isset($this->responseData[$key])) {
            return $this->responseData[$key];
        }

        return $default;
    }

    /**
     * Returns the HTTP status code.
     */
    public function getHttpStatusCode(): int
    {
        return $this->response->getHttpStatusCode();
    }

    /**
     * Returns the error type.
     */
    public function getErrorType(): string
    {
        return $this->get('type', '');
    }

    /**
     * Returns the raw response used to create the exception.
     */
    public function getRawResponse(): string
    {
        return $this->response->getBody();
    }

    /**
     * Returns the decoded response used to create the exception.
     */
    public function getResponseData(): array
    {
        return $this->responseData;
    }

    public function getResponseParameters(): ResponseParameters
    {
        return new ResponseParameters($this->get('parameters', null));
    }

    /**
     * The number of seconds to retry after, or null if should not retry.
     */
    public function retryAfter(): ?int
    {
        if ($params = $this->getResponseParameters()) {
            if ($params->getRetryAfter()) {
                return $params->getRetryAfter();
            }
        }

        return null;
    }

    /**
     * Returns the response entity used to create the exception.
     */
    public function getResponse(): TelegramResponse
    {
        return $this->response;
    }
}
