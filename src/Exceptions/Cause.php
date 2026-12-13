<?php

namespace Telegram\Bot\Exceptions;

use Illuminate\Support\Str;

class Cause
{
    public static function userBlocked(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramResponseException &&
            Str::contains(mb_strtolower($e->getMessage()), ['blocked', 'user is deactivated', 'have no rights to send a message']);
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function botWasKicked(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramResponseException &&
            Str::contains(mb_strtolower($e->getMessage()), 'bot was kicked');
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function botWasBlockedOrKicked(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return self::userBlocked($e) or self::botWasKicked($e);
        };

        return is_null($e) ? $closure : $closure($e);
    }

    /**
     * Match content-specific send restrictions without marking a user as unreachable.
     *
     * @param  \Throwable|null  $e  The error, or null to return a predicate.
     * @return bool|\Closure True for send restrictions, or a reusable predicate.
     */
    public static function sendPermissionDenied(?\Throwable $e = null): bool|\Closure
    {
        $matches = static function (\Throwable $error): bool {
            if (! $error instanceof TelegramSDKException) {
                return false;
            }

            if ($error instanceof TelegramResponseException && ! in_array($error->getCode(), [400, 403], true)) {
                return false;
            }

            $reason = preg_replace('/^(bad request|forbidden):\s*/', '', strtolower(trim($error->getMessage())));

            return str_starts_with($reason, 'not enough rights to send ')
                || $reason === 'chat_write_forbidden'
                || preg_match('/^chat_send_[a-z_]+_forbidden$/D', $reason) === 1;
        };

        return $e === null ? $matches : $matches($e);
    }

    public static function invalidChat(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramResponseException &&
            Str::contains(mb_strtolower($e->getMessage()), ['bad request: chat not found', 'group chat was upgraded to a supergroup chat']);
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function invalidFileId(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramResponseException &&
            Str::contains(mb_strtolower($e->getMessage()), ['wrong file identifier', 'wrong remote file id specified']);
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function messageNotModified(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramResponseException &&
            Str::contains(mb_strtolower($e->getMessage()), 'message is not modified');
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function messageNotFound(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramSDKException &&
                Str::contains(mb_strtolower($e->getMessage()), 'message to edit not found');
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function tooManyRequests(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return $e instanceof TelegramResponseException &&
                $e->retryAfter() > 0;
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function fileIsTooBig(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return
                $e instanceof TelegramResponseException &&
                Str::contains(strtolower($e->getMessage()), 'file is too big');
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function invalidQueryId(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return
                $e instanceof TelegramResponseException &&
                Str::contains(strtolower($e->getMessage()), 'query_id_invalid');
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function queryIsOld(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return
                $e instanceof TelegramResponseException &&
                Str::contains(strtolower($e->getMessage()), 'query is too old');
        };

        return is_null($e) ? $closure : $closure($e);
    }

    public static function emptyFile(?\Throwable $e = null): bool|\Closure
    {
        $closure = function (\Throwable $e) {
            return
                $e instanceof TelegramResponseException &&
                Str::contains(strtolower($e->getMessage()), 'file must be non-empty');
        };

        return is_null($e) ? $closure : $closure($e);
    }
}
