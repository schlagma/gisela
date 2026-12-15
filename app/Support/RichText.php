<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans rich text from flux:editor before it is output unescaped.
 *
 * The HTML comes from the browser, so it can contain anything. Unlike
 * strip_tags(), which keeps every attribute of an allowed element, this also
 * removes event handlers, javascript: links and the attributes Alpine and
 * Livewire execute (x-init, wire:init, ...).
 */
class RichText
{
    private const array ELEMENTS = ['p', 'br', 'ul', 'ol', 'li', 'strong', 'em', 'u', 's', 'sup', 'sub'];

    /**
     * Text written by users: descriptions, notes, messages.
     */
    public static function sanitize(?string $html): string
    {
        return new HtmlSanitizer(self::config(self::ELEMENTS))->sanitize($html ?? '');
    }

    /**
     * Legal texts, which may also contain headings, quotes and aligned text.
     */
    public static function sanitizeDocument(?string $html): string
    {
        $config = self::config([...self::ELEMENTS, 'h1', 'h2', 'h3', 'blockquote'])
            ->allowAttribute('style', ['p', 'h1', 'h2', 'h3'])
            ->withAttributeSanitizer(new TextAlignSanitizer);

        return new HtmlSanitizer($config)->sanitize($html ?? '');
    }

    /**
     * @param  list<string>  $elements
     */
    private static function config(array $elements): HtmlSanitizerConfig
    {
        $config = new HtmlSanitizerConfig()
            // Remove other elements, but keep the text inside them
            ->defaultAction(HtmlSanitizerAction::Block)
            ->dropElement('script')
            ->dropElement('style')
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            // The default limit would silently cut off long legal texts
            ->withMaxInputLength(-1);

        foreach ($elements as $element) {
            $config = $config->allowElement($element);
        }

        return $config;
    }
}
