<?php

namespace App\Services\Compliance;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizerService
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u',
        'a', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'hr', 'span', 'div',
    ];

    private const DROP_WITH_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select',
    ];

    /**
     * Sanitize HTML using a strict allowlist to prevent stored XSS.
     */
    public function sanitize(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Convert plain text / markdown headings cleanly if no HTML tags exist
        if ($html === strip_tags($html)) {
            return $this->plainTextToSafeHtml($html);
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="__root__">'.$html.'</div></body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__root__');
        if (! $root) {
            return e(strip_tags($html));
        }

        $this->sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::DROP_WITH_CONTENT_TAGS, true)) {
                    $node->removeChild($child);

                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Unwrap disallowed tag but keep sanitized text/children
                    $this->sanitizeNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }

                $this->sanitizeAttributes($child, $tag);
                $this->sanitizeNode($child);
            }
        }
    }

    private function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $toRemove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            $value = trim($attr->nodeValue);

            if (str_starts_with($name, 'on') || $name === 'style') {
                $toRemove[] = $attr->nodeName;

                continue;
            }

            if ($tag === 'a' && $name === 'href') {
                if (! preg_match('/^(https?:\/\/|mailto:|tel:|\/)/i', $value)) {
                    $toRemove[] = $attr->nodeName;
                }

                continue;
            }

            if ($tag === 'a' && in_array($name, ['target', 'rel'], true)) {
                continue;
            }

            $toRemove[] = $attr->nodeName;
        }

        foreach ($toRemove as $attrName) {
            $el->removeAttribute($attrName);
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function plainTextToSafeHtml(string $raw): string
    {
        $lines = preg_split('/\r?\n/', $raw) ?: [];
        $html = [];
        $inList = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }

                continue;
            }
            if (str_starts_with($trimmed, '### ')) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<h3>'.e(substr($trimmed, 4)).'</h3>';
            } elseif (str_starts_with($trimmed, '## ')) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<h2>'.e(substr($trimmed, 3)).'</h2>';
            } elseif (str_starts_with($trimmed, '- ') || str_starts_with($trimmed, '* ')) {
                if (! $inList) {
                    $html[] = '<ul>';
                    $inList = true;
                }
                $html[] = '<li>'.e(substr($trimmed, 2)).'</li>';
            } else {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<p>'.e($trimmed).'</p>';
            }
        }

        if ($inList) {
            $html[] = '</ul>';
        }

        return implode("\n", $html);
    }
}
