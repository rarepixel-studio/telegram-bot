<?php

namespace Telegram\Bot\Exceptions;

/**
 * Telegram rejected a request because the forum topic is closed.
 *
 * @see https://core.telegram.org/bots/api#closeforumtopic
 */
class TelegramTopicClosedException extends TelegramResponseException {}
