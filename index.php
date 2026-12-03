<?php
declare(strict_types=1);

$departamentos = require __DIR__ . '/data/clima_mock.php';

$slugPorDefecto = 'san-salvador';
$departamentoSolicitado = isset($_GET['departamento'])
    ? strtolower(trim((string) $_GET['departamento']))
    : $slugPorDefecto;

if (!array_key_exists($departamentoSolicitado, $departamentos)) {
    $departamentoSolicitado = $slugPorDefecto;
}

$departamentoSeleccionado = $departamentoSolicitado;
$climaActual = $departamentos[$departamentoSeleccionado];
$claseClima = 'clima-' . $climaActual['estado_slug'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/contenido.php';
require __DIR__ . '/includes/footer.php';