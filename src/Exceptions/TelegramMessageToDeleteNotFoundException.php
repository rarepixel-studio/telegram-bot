<?php

namespace Telegram\Bot\Exceptions;

/**
 * Telegram could not find the target of deleteMessage.
 *
 * @see https://core.telegram.org/bots/api#deletemessage
 */
class TelegramMessageToDeleteNotFoundException extends TelegramMessageNotFoundException {}
