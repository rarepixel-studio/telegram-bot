<?php

namespace Telegram\Bot\Objects\InlineQuery;

use Telegram\Bot\Traits\HasOptionalInlineThumbnail;

/**
 * Class InlineQueryResultArticle.
 *
 * Represents a link to an article or web page.
 *
 * @link https://core.telegram.org/bots/api#inlinequeryresultarticle
 */
class InlineQueryResultArticle extends InlineQueryResult
{
    use HasOptionalInlineThumbnail;

    public function __construct($params = [])
    {
        parent::__construct($params);
        $this->put('type', 'article');
    }

    /**
     * Title of the result.
     */
    public function getTitle(): string
    {
        return $this->items['title'];
    }

    /**
     * (Optional). URL of the result.
     */
    public function getUrl(): ?string
    {
        return $this->items['url'] ?? null;
    }

    /**
     * (Optional). Pass True if you don't want the URL to be shown in the message.
     */
    public function getHideUrl(): ?bool
    {
        return $this->items['hide_url'] ?? null;
    }

    /**
     * (Optional). Short description of the result.
     */
    public function getDescription(): ?string
    {
        return $this->items['description'] ?? null;
    }
}
