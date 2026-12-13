<?php

namespace Telegram\Bot\Exceptions;

/**
 * The group migrated. Check getResponseParameters()->getMigrateToChatId() for the new ID.
 */
class TelegramChatMigratedException extends TelegramResponseException {}
