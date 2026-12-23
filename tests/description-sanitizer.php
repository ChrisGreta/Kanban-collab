<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tests réservés à la ligne de commande.');
}

require dirname(__DIR__) . '/app/Support/Sanitizer.php';

use App\Support\Sanitizer;

$html = '<div><strong>Gras</strong> <em>Italique</em> <u>Souligné</u></div>'
    . '<ul><li>Élément <b>important</b></li></ul><hr><div>Fin</div>';
$clean = Sanitizer::rich($html);
foreach (['<div>', '<strong>Gras</strong>', '<em>Italique</em>', '<u>Souligné</u>',
    '<ul><li>Élément <b>important</b></li></ul>', '<hr>', '<div>Fin</div>'] as $expected) {
    if (!str_contains($clean, $expected)) {
        throw new RuntimeException('Mise en forme perdue : ' . $expected);
    }
}
if (Sanitizer::plain($clean) !== "Gras Italique Souligné\nÉlément important\n\nFin") {
    throw new RuntimeException('Le texte brut ne conserve pas les séparations.');
}
$unsafe = Sanitizer::rich('<div onclick="alert(1)"><script>alert(1)</script><a href="javascript:alert(1)">Lien</a><hr onmouseover="alert(1)"></div>');
if (str_contains($unsafe, 'script') || str_contains($unsafe, 'onclick')
    || str_contains($unsafe, 'onmouseover') || str_contains($unsafe, 'javascript:')) {
    throw new RuntimeException('Contenu dangereux conservé.');
}
echo "Tests de description réussis.\n";
