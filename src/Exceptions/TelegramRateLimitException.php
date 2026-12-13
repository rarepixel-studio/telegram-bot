<?php

namespace Telegram\Bot\Exceptions;

/**
 * Telegram applied flood control. retryAfter() is null when no delay was supplied.
 */
class TelegramRateLimitException extends TelegramResponseException {}
