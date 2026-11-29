<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const DROP_ELEMENTS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'form',
        'svg', 'math', 'noscript', 'template', 'head', 'meta', 'link',
        'base', 'title', 'textarea', 'select', 'button', 'input', 'option',
    ];

    private const ALLOWED_ELEMENTS = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike',
        'sub', 'sup', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tfoot',
        'tr', 'th', 'td', 'span', 'div', 'a', 'hr',
    ];

    /**
     * Sanitize HTML content using a strict DOM allowlist to prevent XSS.
     */
    public static function clean(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        // Plain text without HTML markup preserves line breaks safely
        if (strpos($html, '<') === false && strpos($html, '>') === false) {
            return nl2br(e($html));
        }

        $previousErrorSetting = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__sanitizer_root">' . $html . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        $root = $dom->getElementById('__sanitizer_root');
        if (!$root) {
            return nl2br(e(strip_tags($html)));
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);
                continue;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE || !($node instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_ELEMENTS, true)) {
                $parent->removeChild($node);
                continue;
            }

            // Sanitize descendants bottom-up first
            self::sanitizeChildren($node);

            if (!in_array($tag, self::ALLOWED_ELEMENTS, true)) {
                // Unwrap unknown/disallowed harmless wrapper tags (and strip self-closing tags like <img>)
                foreach (iterator_to_array($node->childNodes) as $grandChild) {
                    $parent->insertBefore($grandChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            self::sanitizeAttributes($node, $tag);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $hasBlankTarget = false;

        foreach (iterator_to_array($element->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = $attr->value;

            if ($tag === 'a' && $name === 'href') {
                $element->setAttribute('href', self::sanitizeUrl($value));
                continue;
            }

            if ($tag === 'a' && $name === 'target') {
                if (strtolower(trim($value)) === '_blank') {
                    $element->setAttribute('target', '_blank');
                    $hasBlankTarget = true;
                } else {
                    $element->removeAttribute($attr->name);
                }
                continue;
            }

            if ($tag === 'a' && $name === 'rel') {
                // Handled below if target="_blank", otherwise strip untrusted rel tokens
                $element->removeAttribute($attr->name);
                continue;
            }

            if (in_array($tag, ['td', 'th'], true) && in_array($name, ['colspan', 'rowspan'], true)) {
                $span = (int) $value;
                if ($span >= 1 && $span <= 20) {
                    $element->setAttribute($name, (string) $span);
                } else {
                    $element->removeAttribute($attr->name);
                }
                continue;
            }

            if ($name === 'style') {
                $safeStyle = self::sanitizeStyle($value);
                if ($safeStyle !== '') {
                    $element->setAttribute('style', $safeStyle);
                } else {
                    $element->removeAttribute($attr->name);
                }
                continue;
            }

            $element->removeAttribute($attr->name);
        }

        if ($tag === 'a' && $hasBlankTarget) {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function sanitizeUrl(string $rawUrl): string
    {
        $decoded = html_entity_decode($rawUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', trim($decoded));

        if ($normalized === '' || $normalized === '#') {
            return '#';
        }

        if (str_starts_with($normalized, '#')) {
            return $normalized;
        }

        if (str_starts_with($normalized, '/') && !str_starts_with($normalized, '//')) {
            return $normalized;
        }

        if (preg_match('/^(https?:|mailto:|tel:)/i', $normalized)) {
            return trim($decoded);
        }

        return '#';
    }

    private static function sanitizeStyle(string $rawStyle): string
    {
        $safeDeclarations = [];
        foreach (explode(';', $rawStyle) as $declaration) {
            $cleanDecl = preg_replace('/\s+/', ' ', trim($declaration));
            if ($cleanDecl === '') {
                continue;
            }
            if (preg_match('/^(text-align\s*:\s*(left|center|right|justify)|font-weight\s*:\s*(bold|normal|[1-9]00)|font-style\s*:\s*(italic|normal)|text-decoration\s*:\s*(underline|line-through|none))$/i', $cleanDecl)) {
                $safeDeclarations[] = $cleanDecl;
            }
        }

        return implode('; ', $safeDeclarations);
    }
}
