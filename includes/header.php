<?php
$vVars = is_file(__DIR__ . '/../assets/css/variables.css')
    ? filemtime(__DIR__ . '/../assets/css/variables.css')
    : '1';
$vStyles = is_file(__DIR__ . '/../assets/css/styles.css')
    ? filemtime(__DIR__ . '/../assets/css/styles.css')
    : '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ClimaSV — <?= htmlspecialchars($climaActual['nombre'], ENT_QUOTES, 'UTF-8') ?> | Clima en El Salvador</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/variables.css?v=<?= htmlspecialchars((string) $vVars, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= htmlspecialchars((string) $vStyles, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="<?= htmlspecialchars($claseClima, ENT_QUOTES, 'UTF-8') ?>">
    <header class="site-header">
        <div class="container header-inner">
            <div class="brand">
                <a href="./" class="brand-link" aria-label="Inicio de ClimaSV">
                    <img src="assets/img/logo-climasv.svg" alt="ClimaSV El Salvador" class="brand-logo" width="184" height="54">
                </a>
                <p class="brand-subtitle">Portal Web Informativo del Clima en El Salvador</p>
            </div>

            <form class="selector-form" method="GET" action="">
                <label for="departamento" class="selector-label">Seleccionar departamento</label>
                <div class="selector-controls">
                    <select id="departamento" name="departamento" class="selector-select">
                        <?php foreach ($departamentos as $slug => $datos): ?>
                            <option
                                value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $slug === $departamentoSeleccionado ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($datos['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="selector-button">Consultar</button>
                </div>
            </form>
        </div>
    </header>