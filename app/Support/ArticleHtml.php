<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans the HTML written in the admin WYSIWYG editor before it is stored
 * or sent to the public site, so an editor cannot inject scripts.
 */
class ArticleHtml
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        return self::sanitizer()->sanitize($html);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                // Formatting, lists, tables, images, links... but no scripts,
                // event handlers, iframes, forms or inline styles.
                ->allowSafeElements()
                ->allowLinkSchemes(['https', 'http', 'mailto'])
                ->allowMediaSchemes(['https', 'http'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                // Videos from the editor's "media embed" button are saved as
                // <oembed url="...">. Browsers ignore this tag; the public site
                // turns YouTube/Vimeo URLs into players (and only those).
                ->allowElement('oembed', ['url'])
                // The default (20 000 chars) is too short for long articles.
                ->withMaxInputLength(1_000_000)
        );
    }
}
