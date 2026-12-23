<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Nettoyage du HTML riche (description de carte, commentaires).
 *
 * Liste blanche de balises ; tous les attributs sont supprimés sauf
 * href/title sur les liens ; les schémas javascript: et data: sont rejetés.
 */
final class Sanitizer
{
    private const ALLOWED = [
        'p', 'div', 'br', 'hr', 'b', 'strong', 'i', 'em', 'u', 's', 'ul', 'ol', 'li',
        'blockquote', 'code', 'pre', 'h3', 'h4', 'a', 'span',
    ];

    public static function rich(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }
        // Tout contenu actif est retiré avant l'analyse.
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|form|svg|math)\b[^>]*>.*?</\1>#is', '', $html);
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|form|svg|math)\b[^>]*/?>#i', '', $html);

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="kb-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('kb-root');
        if (!$root instanceof \DOMElement) {
            return self::plain($html);
        }

        self::clean($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }
        return trim($output);
    }

    private static function clean(\DOMNode $node): void
    {
        // Copie du tableau : l'arbre est modifié pendant l'itération.
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }

            $name = strtolower($child->nodeName);
            if (!in_array($name, self::ALLOWED, true)) {
                // Balise interdite : le texte est conservé, le conteneur jeté.
                $node->replaceChild($node->ownerDocument->createTextNode($child->textContent), $child);
                continue;
            }

            $href = null;
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $attributeName = strtolower($attribute->nodeName);
                if ($name === 'a' && $attributeName === 'href') {
                    $href = $attribute->nodeValue;
                    continue;
                }
                if ($name === 'a' && $attributeName === 'title') {
                    continue;
                }
                $child->removeAttribute($attribute->nodeName);
            }

            if ($name === 'a') {
                if ($href === null || !self::isSafeUrl($href)) {
                    $node->replaceChild($node->ownerDocument->createTextNode($child->textContent), $child);
                    continue;
                }
                $child->setAttribute('rel', 'noopener noreferrer nofollow');
                $child->setAttribute('target', '_blank');
            }

            self::clean($child);
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return $scheme === '' || in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    /** Version texte brut : export CSV, extraits de recherche, aperçus. */
    public static function plain(?string $html): string
    {
        if ($html === null) {
            return '';
        }
        $text = (string) preg_replace('#<(br|hr)\s*/?>#i', "\n", $html);
        $text = (string) preg_replace('#</(p|li|div|h3|h4)>#i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\n{3,}/', "\n\n", $text));
    }
}
