<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Tag HTML aman yang diizinkan untuk konten artikel/berita CKEditor.
     *
     * @var array<int, string>
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr',
        'a', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'figure', 'figcaption', 'span', 'div',
    ];

    /**
     * Atribut HTML aman yang diizinkan per tag.
     *
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'table' => ['class'],
        'figure' => ['class'],
    ];

    /**
     * Membersihkan HTML dari tag berbahaya (<script>, <iframe>, event handler, javascript: URI).
     */
    public static function sanitizeHtml(?string $html): string
    {
        $html = trim((string) ($html ?? ''));

        if ($html === '') {
            return '';
        }

        $previousErrorState = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return e($html);
        }

        self::cleanNode($body, $dom);

        $result = '';
        foreach ($body->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        return trim($result);
    }

    /**
     * Memvalidasi URL atau path berkas agar bebas dari skema berbahaya dan path traversal.
     */
    public static function sanitizeUrl(?string $url, string $fallback = '#'): string
    {
        $trimmed = trim((string) ($url ?? ''));

        if ($trimmed === '') {
            return $fallback;
        }

        // Blokir karakter kontrol dan skema berbahaya seperti javascript:, vbscript:, data:
        $collapsed = preg_replace('/[\x00-\x20\x7F]+/', '', $trimmed) ?? $trimmed;
        if (preg_match('/^(javascript|vbscript|data):/i', $collapsed)) {
            return $fallback;
        }

        // Izinkan anchor internal (#...) dan path relatif root (/...)
        if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, '/')) {
            return str_contains($trimmed, '..') ? $fallback : $trimmed;
        }

        // Izinkan URL http, https, mailto, tel yang valid
        if (preg_match('/^(https?|mailto|tel):/i', $trimmed)) {
            return filter_var($trimmed, FILTER_VALIDATE_URL) !== false || preg_match('/^(mailto|tel):/i', $trimmed)
                ? $trimmed
                : $fallback;
        }

        // Blokir path traversal (../ atau ..\) pada path lokal
        if (str_contains($trimmed, '..') || str_contains($trimmed, '\\')) {
            return $fallback;
        }

        return $trimmed;
    }

    /**
     * Membersihkan node DOM secara rekursif berdasarkan allowlist tag dan atribut.
     */
    private static function cleanNode(DOMNode $node, DOMDocument $dom): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! ($child instanceof DOMElement)) {
                continue;
            }

            $tagName = strtolower($child->tagName);

            // Hapus total tag berbahaya beserta seluruh isinya
            if (in_array($tagName, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'meta', 'link', 'base'], true)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanNode($child, $dom);

            if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            $allowedAttrs = self::ALLOWED_ATTRIBUTES[$tagName] ?? [];
            $attrsToRemove = [];

            foreach ($child->attributes as $attr) {
                $attrName = strtolower($attr->name);
                if (str_starts_with($attrName, 'on') || ! in_array($attrName, $allowedAttrs, true)) {
                    $attrsToRemove[] = $attr->name;
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            if ($tagName === 'a' && $child->hasAttribute('href')) {
                $safeHref = self::sanitizeUrl($child->getAttribute('href'), '#');
                $child->setAttribute('href', $safeHref);

                if ($child->getAttribute('target') === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
        }
    }
}
