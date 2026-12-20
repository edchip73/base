<?php
// Caminho absoluto da raiz da base de conhecimento
define('BASE_DIR', realpath(__DIR__ . '/base_conhecimento'));

// Extensões permitidas para exibição
define('ALLOWED_EXT', ['pdf']);

// URL pública relativa à pasta em que a aplicação foi instalada.
// O Apache usa /var/www/html como DocumentRoot, portanto o diretório /base
// precisa fazer parte da URL pública.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$scriptDir = $scriptDir === '/' || $scriptDir === '.' ? '' : rtrim($scriptDir, '/');
define('APP_URL', $scriptDir);
define('BASE_URL', APP_URL . '/base_conhecimento');