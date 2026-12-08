<?php declare(strict_types=1);

namespace Reqser\Plugin\Exception;

/**
 * The sales channel or the language a render-element caller named cannot be used.
 * The route answers 400 with the reason. It never falls back to another channel.
 */
class CmsRenderContextException extends \InvalidArgumentException
{
    public static function unusableChannel(string $salesChannelId): self
    {
        return new self(
            "salesChannelId {$salesChannelId} is not an active Storefront sales channel of this shop"
        );
    }

    public static function unusableLanguage(string $salesChannelId, string $languageId): self
    {
        return new self(
            "languageId {$languageId} is not a language of sales channel {$salesChannelId}"
        );
    }
}
