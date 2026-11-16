<?php
declare(strict_types=1);

/** @var string|null $pageTitle */
/** @var string|null $content */
/** @var array<string, mixed> $company */
$title = $pageTitle ?? (string)company('nombre_comercial', 'Sistema de Gestión');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= \App\Core\Security\Csrf::token() ?>">
    <title><?= htmlspecialchars($title, ENT_QUOTES) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="<?= asset((string)company('favicon', company('favicon_path', 'assets/img/logo-murano.png'))) ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>?v=20261013_3">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>?v=20261013_3">
    <link rel="stylesheet" href="<?= asset('assets/css/components.css') ?>?v=20261019_4">
    <?php
    $cleanHex = static function (?string $hex, string $default): string {
        if ($hex === null) return $default;
        $h = trim($hex);
        if (preg_match('/^#?([a-fA-F0-9]{6})([a-fA-F0-9]{2})?$/', $h, $m)) {
            return '#' . strtolower($m[1]);
        }
        if (preg_match('/^#?([a-fA-F0-9]{3})$/', $h, $m)) {
            return '#' . strtolower($m[1][0].$m[1][0].$m[1][1].$m[1][1].$m[1][2].$m[1][2]);
        }
        return $default;
    };
    $hexToRgb = static function (string $hex): string {
        $h = ltrim($hex, '#');
        if (strlen($h) === 6) {
            return hexdec(substr($h, 0, 2)) . ', ' . hexdec(substr($h, 2, 2)) . ', ' . hexdec(substr($h, 4, 2));
        }
        return '217, 119, 6';
    };
    $brandPrimary = $cleanHex((string)company('theme.color_primario', '#d97706'), '#d97706');
    $brandPrimaryHover = $cleanHex((string)company('theme.color_primario_hover', '#b45309'), '#b45309');
    $brandAccent = $cleanHex((string)company('theme.color_accent', '#f59e0b'), '#f59e0b');
    $brandGold = $cleanHex((string)company('theme.color_gold', '#fbbf24'), '#fbbf24');
    $sidebarBg = $cleanHex((string)company('theme.sidebar_bg', '#14171a'), '#14171a');
    $brandPrimaryRgb = $hexToRgb($brandPrimary);
    $brandAccentRgb = $hexToRgb($brandAccent);
    ?>
    <style>
        :root {
            --brand-primary: <?= $brandPrimary ?>;
            --brand-primary-rgb: <?= $brandPrimaryRgb ?>;
            --brand-primary-hover: <?= $brandPrimaryHover ?>;
            --brand-primary-soft: rgba(<?= $brandPrimaryRgb ?>, 0.08);
            --brand-accent: <?= $brandAccent ?>;
            --brand-accent-rgb: <?= $brandAccentRgb ?>;
            --brand-gold: <?= $brandGold ?>;
            --sidebar-bg: <?= $sidebarBg ?>;
            --bg-sidebar: var(--sidebar-bg);
            --sidebar-bg-active: rgba(<?= $brandPrimaryRgb ?>, 0.14);
            --border-focus: var(--brand-accent);
        }
    </style>
    <?php if (!empty($extraCss)): ?>
        <?php foreach ((array)$extraCss as $cssHref): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars(str_starts_with($cssHref, 'http') ? $cssHref : url($cssHref), ENT_QUOTES) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>

<div class="app-shell">
    <!-- SIDEBAR MAESTRO -->
    <?php require __DIR__ . '/sidebar.php'; ?>

    <!-- ÁREA PRINCIPAL -->
    <div class="app-main">
        <!-- HEADER MAESTRO -->
        <?php require __DIR__ . '/header.php'; ?>

        <!-- CONTENIDO INYECTADO ESPECÍFICO -->
        <main class="app-content">
            <?= $content ?? '' ?>
        </main>
    </div>
</div>

<?php if (!empty($extraJs)): ?>
    <?php foreach ((array)$extraJs as $jsSrc): ?>
        <script src="<?= htmlspecialchars(str_starts_with($jsSrc, 'http') ? $jsSrc : url($jsSrc), ENT_QUOTES) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

<script>
window.CSRF_TOKEN = <?= json_encode(\App\Core\Security\Csrf::token()) ?>;
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(function(form) {
        if (!form.querySelector('input[name="_csrf_token"]')) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_csrf_token';
            input.value = window.CSRF_TOKEN;
            form.prepend(input);
        }
    });
});
(function() {
    var origFetch = window.fetch;
    window.fetch = function(url, opts) {
        opts = opts || {};
        var m = (opts.method || 'GET').toUpperCase();
        if (['POST', 'PUT', 'DELETE', 'PATCH'].indexOf(m) !== -1) {
            opts.headers = opts.headers || {};
            if (opts.headers instanceof Headers) {
                if (!opts.headers.has('X-CSRF-TOKEN')) opts.headers.set('X-CSRF-TOKEN', window.CSRF_TOKEN);
            } else if (Array.isArray(opts.headers)) {
                if (!opts.headers.some(function(h){ return h[0].toLowerCase() === 'x-csrf-token'; })) {
                    opts.headers.push(['X-CSRF-TOKEN', window.CSRF_TOKEN]);
                }
            } else {
                var hasCsrfKey = Object.keys(opts.headers).some(function(k) {
                    return k.toLowerCase() === 'x-csrf-token';
                });
                if (!hasCsrfKey) {
                    opts.headers['X-CSRF-TOKEN'] = window.CSRF_TOKEN;
                }
            }
        }
        return origFetch(url, opts);
    };
    var origXhrOpen = XMLHttpRequest.prototype.open;
    var origXhrSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function(method, url) {
        this._csrfMethod = (method || 'GET').toUpperCase();
        return origXhrOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function() {
        if (['POST', 'PUT', 'DELETE', 'PATCH'].indexOf(this._csrfMethod) !== -1) {
            try {
                this.setRequestHeader('X-CSRF-TOKEN', window.CSRF_TOKEN);
            } catch (e) {}
        }
        return origXhrSend.apply(this, arguments);
    };
})();
</script>
</body>
</html>
