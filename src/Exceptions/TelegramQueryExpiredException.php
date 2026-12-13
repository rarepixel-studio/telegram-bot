<?php

namespace Telegram\Bot\Exceptions;

/**
 * The query has expired or Telegram cannot distinguish expiry from an invalid ID.
 */
class TelegramQueryExpiredException extends TelegramInvalidQueryException {}
