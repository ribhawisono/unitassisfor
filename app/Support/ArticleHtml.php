<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

class ArticleHtml
{
    private const TAGS = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote', 'b', 'i', 'u', 's'];

    public static function validated(string $content): string
    {
        $html = self::sanitize($content);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (! preg_match('/[^\s\p{Z}\p{Cf}]/u', $text)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['content' => 'Isi artikel harus memuat teks yang dapat dibaca.']);
        }

        return $html;
    }

    public static function sanitize(string $content): string
    {
        $content = str_replace(["\u{00A0}", '&nbsp;', '&#160;', '&#xA0;', '&#xa0;'], ' ', $content);
        if (strip_tags($content) === $content) {
            // Plain-text submissions use a textarea, so preserve their line breaks.
            return str_replace(["\r\n", "\r", "\n"], '<br>', e($content, false));
        }

        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8"><!doctype html><html><body>'.$content.'</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        // Rebuild markup from a fixed tag list so no input attribute reaches the browser.
        $body = (new DOMXPath($document))->query('/html/body')->item(0);

        return $body ? self::children($body) : '';
    }

    private static function children(DOMNode $parent): string
    {
        $html = '';

        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $html .= e(str_replace("\u{00A0}", ' ', $node->nodeValue));
            } elseif ($node instanceof DOMElement && ! in_array($node->tagName, ['script', 'style', 'template'], true)) {
                $tag = $node->tagName;
                $children = self::children($node);
                $html .= match (true) {
                    $tag === 'br' => '<br>',
                    $tag === 'a' => self::link($node, $children),
                    $tag === 'img' => self::image($node),
                    $tag === 'figure' => '<figure class="article-figure">'.$children.'</figure>',
                    $tag === 'figcaption' => trim(html_entity_decode(strip_tags($children), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== ''
                        ? '<figcaption>'.$children.'</figcaption>' : '',
                    in_array($tag, self::TAGS, true) => "<{$tag}>{$children}</{$tag}>",
                    default => $children,
                };
            }
        }

        return $html;
    }
    private static function image(DOMElement $node): string
    {
        $src = trim($node->getAttribute('src'));
        // Only web URLs and local public media paths survive; data/blob and executable schemes never reach SQL.
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $src)) {
            return '';
        }
        $remote = filter_var($src, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($src, PHP_URL_SCHEME)), ['http', 'https'], true);
        $local = preg_match('~^/(?:storage|images)/[a-zA-Z0-9_./%\-]+$~D', $src);
        if (! $remote && ! $local) {
            return '';
        }
        return '<img src="'.e($src).'" alt="'.e($node->getAttribute('alt')).'" loading="lazy" decoding="async">';
    }

    private static function link(DOMElement $node, string $children): string
    {
        $href = trim($node->getAttribute('href'));
        // DOM has decoded entities already. Reject controls and all executable URL schemes.
        if ($href === '' || preg_match('/[\x00-\x20\x7f]/', $href)) return $children;
        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
        $safe = in_array($scheme, ['https', 'http', 'mailto'], true)
            || str_starts_with($href, '#')
            || (str_starts_with($href, '/') && !str_starts_with($href, '//') && !str_contains($href, '\\'));
        if (! $safe) return $children;
        return '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer">'.$children.'</a>';
    }
}
