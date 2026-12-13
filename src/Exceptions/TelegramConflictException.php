<?php

namespace Telegram\Bot\Exceptions;

/**
 * Telegram reported a conflict, for example between two update consumers.
 */
class TelegramConflictException extends TelegramResponseException {}
