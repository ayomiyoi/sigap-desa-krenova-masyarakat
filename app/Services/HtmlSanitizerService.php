<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizerService
{
    /** @var array<int, string> */
    private const BLOCKED_WITH_CONTENT = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'svg',
        'math',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'link',
        'meta',
        'base',
        'noscript',
    ];

    /** @var array<int, string> */
    private const ALLOWED_TAGS = [
        'p',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'sub',
        'sup',
        'span',
        'div',
        'h1',
        'h2',
        'h3',
        'h4',
        'blockquote',
        'hr',
        'ul',
        'ol',
        'li',
        'table',
        'thead',
        'tbody',
        'tfoot',
        'tr',
        'td',
        'th',
    ];

    /** @var array<int, string> */
    private const ALLOWED_CLASSES = [
        'sigap-kv-table',
        'sigap-kv-label',
        'sigap-kv-sep',
        'sigap-kv-val',
        'sigap-token',
        'sigap-center',
        'sigap-lead',
    ];

    /** @var array<int, string> */
    private const ALLOWED_STYLE_PROPERTIES = [
        'text-align',
        'margin',
        'margin-top',
        'margin-bottom',
        'margin-left',
        'margin-right',
        'padding',
        'padding-top',
        'padding-bottom',
        'padding-left',
        'padding-right',
        'font-weight',
        'font-style',
        'text-decoration',
        'font-size',
        'line-height',
        'width',
        'vertical-align',
        'border-collapse',
        'color',
    ];

    /**
     * Bersihkan HTML dari editor visual agar aman dari XSS dan kompatibel dengan DomPDF.
     */
    public function sanitize(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        // Normalisasi token yang masih memakai markup badge editor menjadi teks token [[...]] bersih
        $prepared = preg_replace(
            '/<span[^>]*data-token=["\']([a-z0-9_:-]+)["\'][^>]*>.*?<\/span>/is',
            '[[$1]]',
            $html
        ) ?? $html;

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prevUseErrors = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="__sigap_root__">'
            .$prepared
            .'</div></body></html>';
        $doc->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = $doc->getElementById('__sigap_root__');
        if (! $root) {
            return e(strip_tags($prepared));
        }

        $this->sanitizeChildren($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $doc->saveHTML($child);
        }

        return trim($result);
    }

    /**
     * Konversi HTML aman menjadi ringkasan teks bersih.
     */
    public function toPlainText(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $withBreaks = preg_replace('/<\/(p|div|h[1-4]|tr|li)>/i', "\n", $html) ?? $html;
        $withBreaks = preg_replace('/<br\s*\/?>/i', "\n", $withBreaks) ?? $withBreaks;
        $text = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::BLOCKED_WITH_CONTENT, true)) {
                $parent->removeChild($node);

                continue;
            }

            $this->sanitizeChildren($node);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            $this->sanitizeAttributes($node, $tag);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $toRemove[] = $attr->name;
        }

        $preserved = [];

        foreach ($toRemove as $name) {
            $lower = strtolower($name);
            $val = $element->getAttribute($name);

            if ($lower === 'style') {
                $cleanStyle = $this->sanitizeStyle($val);
                if ($cleanStyle !== '') {
                    $preserved['style'] = $cleanStyle;
                }
            } elseif ($lower === 'class') {
                $classes = array_values(array_intersect(
                    preg_split('/\s+/', trim($val)) ?: [],
                    self::ALLOWED_CLASSES
                ));
                if (count($classes) > 0) {
                    $preserved['class'] = implode(' ', $classes);
                }
            } elseif ($lower === 'align' && in_array($val, ['left', 'center', 'right', 'justify'], true)) {
                $preserved['align'] = $val;
            } elseif (in_array($tag, ['td', 'th'], true) && in_array($lower, ['colspan', 'rowspan'], true)) {
                $intVal = max(1, (int) $val);
                if ($intVal > 1) {
                    $preserved[$lower] = (string) $intVal;
                }
            } elseif ($lower === 'data-token' && preg_match('/^[a-z0-9_:-]+$/i', $val)) {
                $preserved['data-token'] = $val;
            }
        }

        foreach ($toRemove as $name) {
            $element->removeAttribute($name);
        }

        foreach ($preserved as $name => $val) {
            $element->setAttribute($name, $val);
        }
    }

    private function sanitizeStyle(string $style): string
    {
        $lower = strtolower($style);
        if (str_contains($lower, 'expression(') || str_contains($lower, 'javascript:') || str_contains($lower, 'url(')) {
            return '';
        }

        $safe = [];
        foreach (explode(';', $style) as $rule) {
            $parts = explode(':', $rule, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $prop = strtolower(trim($parts[0]));
            $val = trim($parts[1]);

            if (! in_array($prop, self::ALLOWED_STYLE_PROPERTIES, true)) {
                continue;
            }

            if ($val === '' || preg_match('/[<>"{}`]/', $val)) {
                continue;
            }

            $safe[] = "{$prop}: {$val}";
        }

        return implode('; ', $safe);
    }
}
