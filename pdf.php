<?php
require_once __DIR__ . '/config.php';

$relative = $_GET['file'] ?? '';
$relative = str_replace('\\', '/', $relative);

if (!is_string($relative) || $relative === '' || str_contains($relative, "\0")
    || preg_match('#(^|/)\.\.(/|$)#', $relative)) {
    http_response_code(400);
    exit('Arquivo inválido.');
}

$candidate = realpath(BASE_DIR . '/' . ltrim($relative, '/'));
$baseReal = rtrim(realpath(BASE_DIR), DIRECTORY_SEPARATOR);

if ($candidate === false
    || strncasecmp($candidate, $baseReal . DIRECTORY_SEPARATOR, strlen($baseReal) + 1) !== 0
    || strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) !== 'pdf') {
    http_response_code(404);
    exit('PDF não encontrado.');
}

$pdfName = basename($candidate);
$pdfUrl = BASE_URL . '/' . implode('/', array_map('rawurlencode', explode('/', substr($candidate, strlen($baseReal) + 1))));
$iconUrl = APP_URL . '/luknet.png';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pdfName, ENT_QUOTES, 'UTF-8') ?></title>
    <link type="image/png" sizes="96x96" rel="icon" href="<?= htmlspecialchars($iconUrl, ENT_QUOTES, 'UTF-8') ?>">
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; overflow: hidden; }
        body { background: #52585d; }
        .viewer {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }
    </style>
</head>
<body>
    <embed class="viewer" src="<?= htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8') ?>#toolbar=1&amp;navpanes=0" type="application/pdf">
</body>
</html>
