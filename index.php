<?php
declare(strict_types=1);

define('CLIMASV_INIT', true);

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once __DIR__ . '/data/clima_mock.php';
require_once __DIR__ . '/includes/clima_api.php';

$departamentoPorDefecto = 'santa-ana';
$parametroDepartamento = (isset($_GET['departamento']) && is_string($_GET['departamento']))
    ? strtolower(trim($_GET['departamento']))
    : '';

$departamentoSeleccionado = array_key_exists($parametroDepartamento, $departamentos)
    ? $parametroDepartamento
    : $departamentoPorDefecto;

$climaActual = obtenerClimaDepartamento($departamentoSeleccionado, $departamentos);

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/contenido.php';
include __DIR__ . '/includes/footer.php';
