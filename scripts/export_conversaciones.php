<?php

/**
 * Script para hacer backup y exportar conversaciones a formato Markdown legible y JSONL crudo.
 *
 * Configurado para Zona Horaria: America/Argentina/Buenos_Aires (UTC-3).
 */

date_default_timezone_set('America/Argentina/Buenos_Aires');

$brainDir = 'C:/Users/fermin-northba/.gemini/antigravity-ide/brain';
$outputBaseDir = __DIR__ . '/../docs/backup_conversaciones';
$rawOutputDir = $outputBaseDir . '/raw';

if (!is_dir($outputBaseDir)) {
    mkdir($outputBaseDir, 0777, true);
}
if (!is_dir($rawOutputDir)) {
    mkdir($rawOutputDir, 0777, true);
}

/**
 * Convierte un timestamp ISO (ej: 2026-10-09T19:55:00Z) a hora local de Argentina.
 */
function toLocalTime(string $isoString): string {
    if (empty($isoString)) {
        return '';
    }
    try {
        $dt = new DateTime($isoString);
        $dt->setTimezone(new DateTimeZone('America/Argentina/Buenos_Aires'));
        return $dt->format('Y-m-d H:i:s');
    } catch (\Throwable) {
        return $isoString;
    }
}

// Escanear carpetas de conversaciones
$folders = glob($brainDir . '/*', GLOB_ONLYDIR);

$conversations = [];
foreach ($folders as $folder) {
    $folderName = basename($folder);
    if ($folderName === 'tempmediaStorage') {
        continue;
    }

    $logFile = $folder . '/.system_generated/logs/transcript.jsonl';
    $fullLogFile = $folder . '/.system_generated/logs/transcript_full.jsonl';

    if (file_exists($logFile)) {
        $modTime = filemtime($logFile);
        $conversations[] = [
            'id' => $folderName,
            'path' => $folder,
            'log' => $logFile,
            'full_log' => file_exists($fullLogFile) ? $fullLogFile : $logFile,
            'mtime' => $modTime
        ];
    }
}

// Ordenar por fecha de modificación descendente (más recientes primero)
usort($conversations, function ($a, $b) {
    return $b['mtime'] <=> $a['mtime'];
});

echo "Sincronizando y respaldando conversaciones con hora local (Argentina/Buenos Aires)..." . PHP_EOL;

$exportedList = [];

foreach ($conversations as $conv) {
    $fileToRead = $conv['full_log'];
    $handle = @fopen($fileToRead, 'r');
    if (!$handle) {
        continue;
    }

    $messages = [];
    $firstUserMsg = '';
    $firstTimestamp = '';
    $lastTimestamp = '';

    while (($line = fgets($handle)) !== false) {
        $data = json_decode($line, true);
        if (!$data) {
            continue;
        }

        $type = $data['type'] ?? '';
        $createdAt = $data['created_at'] ?? '';
        $content = $data['content'] ?? '';

        if ($type === 'USER_INPUT' && !empty($content)) {
            if (preg_match('/<USER_REQUEST>(.*?)<\/USER_REQUEST>/s', $content, $matches)) {
                $userText = trim($matches[1]);
            } else {
                $userText = trim($content);
            }

            if (empty($firstUserMsg) && !empty($userText)) {
                $firstUserMsg = mb_substr(preg_replace('/\s+/', ' ', $userText), 0, 60);
                $firstTimestamp = toLocalTime($createdAt);
            }

            $messages[] = [
                'role' => 'Usuario',
                'time' => toLocalTime($createdAt),
                'text' => $userText
            ];
            $lastTimestamp = toLocalTime($createdAt);
        } elseif ($type === 'PLANNER_RESPONSE' && !empty($content)) {
            $messages[] = [
                'role' => 'Asistente',
                'time' => toLocalTime($createdAt),
                'text' => trim($content)
            ];
            $lastTimestamp = toLocalTime($createdAt);
        }
    }
    fclose($handle);

    if (count($messages) > 0) {
        $dateFormatted = date('Y-m-d_H-i', $conv['mtime']);
        $safeTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $firstUserMsg);
        $safeTitle = trim(substr($safeTitle, 0, 40), '_');
        if (empty($safeTitle)) {
            $safeTitle = 'sesion';
        }

        // Limpiar archivo previo de esta sesión para no duplicar
        $existingFiles = glob($outputBaseDir . "/*_{$conv['id']}.md");
        foreach ($existingFiles as $oldFile) {
            @unlink($oldFile);
        }

        $mdFileName = "{$dateFormatted}_{$safeTitle}_{$conv['id']}.md";
        $mdPath = $outputBaseDir . '/' . $mdFileName;

        $mdContent = "# Registro de Conversación\n\n";
        $mdContent .= "- **ID de Sesión:** `{$conv['id']}`\n";
        $mdContent .= "- **Tema Inicial:** " . htmlspecialchars($firstUserMsg) . "\n";
        $mdContent .= "- **Zona Horaria:** America/Argentina/Buenos_Aires (UTC-3)\n";
        $mdContent .= "- **Primera interacción:** {$firstTimestamp}\n";
        $mdContent .= "- **Última modificación:** " . date('Y-m-d H:i:s', $conv['mtime']) . "\n";
        $mdContent .= "- **Total de mensajes:** " . count($messages) . "\n\n";
        $mdContent .= "---\n\n";

        foreach ($messages as $msg) {
            $roleEmoji = $msg['role'] === 'Usuario' ? '👤' : '🤖';
            $mdContent .= "### {$roleEmoji} {$msg['role']} `[{$msg['time']}]`\n\n";
            $mdContent .= $msg['text'] . "\n\n";
            $mdContent .= "---\n\n";
        }

        file_put_contents($mdPath, $mdContent);

        // Copiar también el JSONL crudo actualizado
        $rawDest = $rawOutputDir . '/' . $conv['id'] . '_transcript.jsonl';
        copy($conv['log'], $rawDest);

        $exportedList[] = [
            'file' => $mdFileName,
            'title' => $firstUserMsg,
            'id' => $conv['id'],
            'count' => count($messages),
            'mtime' => date('Y-m-d H:i', $conv['mtime'])
        ];

        echo "  [ACTUALIZADO] {$mdFileName} (" . count($messages) . " mensajes)" . PHP_EOL;
    }
}

// Generar o actualizar INDICE.md
$indicePath = $outputBaseDir . '/INDICE.md';
$indiceContent = "# Índice de Conversaciones Respaldadas\n\n";
$indiceContent .= "- **Zona Horaria:** America/Argentina/Buenos_Aires (UTC-3)\n";
$indiceContent .= "- **Última sincronización:** " . date('Y-m-d H:i:s') . "\n\n";
$indiceContent .= "| Fecha / Hora (Local) | Mensajes | Tema Inicial | Archivo |\n";
$indiceContent .= "| :--- | :---: | :--- | :--- |\n";

foreach ($exportedList as $item) {
    $cleanTitle = htmlspecialchars($item['title']);
    $indiceContent .= "| {$item['mtime']} | {$item['count']} | {$cleanTitle} | [Ver Markdown](./{$item['file']}) |\n";
}

file_put_contents($indicePath, $indiceContent);

echo PHP_EOL . "Sincronización finalizada. " . count($exportedList) . " conversaciones al día." . PHP_EOL;
echo "Índice actualizado en: docs/backup_conversaciones/INDICE.md" . PHP_EOL;
