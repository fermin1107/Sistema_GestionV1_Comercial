<?php

declare(strict_types=1);

function testUrl(string $url, string $label) {
    echo "=== Test: $label ($url) ===\n";
    $html = file_get_contents($url);
    if ($html === false) {
        echo "Error fetching URL\n";
        return;
    }
    preg_match_all('/class="data-table-numero"[^>]*>\s*#([a-zA-Z0-9_\-]+)/', $html, $matches);
    echo "Encontrados: " . implode(', ', array_map(fn($n) => '#' . $n, $matches[1])) . "\n\n";
}

testUrl('http://localhost:8000/presupuestos', 'Todos');
testUrl('http://localhost:8000/presupuestos?filtro=borradores', 'Borradores');
testUrl('http://localhost:8000/presupuestos?filtro=confirmados', 'Confirmados');
testUrl('http://localhost:8000/presupuestos?q=952', 'Búsqueda 952');
