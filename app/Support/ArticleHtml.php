<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

class ArticleHtml
{
    private const TAGS = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote'];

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
                $html .= e($node->nodeValue);
            } elseif ($node instanceof DOMElement && ! in_array($node->tagName, ['script', 'style', 'template'], true)) {
                $tag = $node->tagName;
                $children = self::children($node);
                $html .= match (true) {
                    $tag === 'br' => '<br>',
                    in_array($tag, self::TAGS, true) => "<{$tag}>{$children}</{$tag}>",
                    default => $children,
                };
            }
        }

        return $html;
    }
}
