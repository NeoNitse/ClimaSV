<?php
$zonasElSalvador = [
    'Ahuachapán'   => 'Zona Occidental',
    'Santa Ana'    => 'Zona Occidental',
    'Sonsonate'    => 'Zona Occidental',
    'Chalatenango' => 'Zona Central',
    'La Libertad'  => 'Zona Central',
    'San Salvador' => 'Zona Central',
    'Cuscatlán'    => 'Zona Central',
    'La Paz'       => 'Zona Paracentral',
    'Cabañas'      => 'Zona Paracentral',
    'San Vicente'  => 'Zona Paracentral',
    'Usulután'     => 'Zona Oriental',
    'San Miguel'   => 'Zona Oriental',
    'Morazán'      => 'Zona Oriental',
    'La Unión'     => 'Zona Oriental',
];

$nombreDepartamento = trim((string) ($climaActual['nombre'] ?? ''));
$zonaDepartamento = $zonasElSalvador[$nombreDepartamento] ?? null;
$ubicacionTexto = $zonaDepartamento ? ($zonaDepartamento . ' • El Salvador') : 'El Salvador';

$slugClima = preg_replace('/[^a-z0-9\-]/', '', (string) ($climaActual['estado_slug'] ?? 'soleado'));
$rutaSvg = __DIR__ . '/../assets/icons/svg/' . $slugClima . '.svg';
if (!defined('CLIMASV_INIT')) {
    http_response_code(403);
    exit;
}
?>
    <main class="main-content">
        <div class="container content-stack">
            <section class="weather-hero" aria-labelledby="departamento-titulo">
                <div class="weather-hero-info">
                    <span class="weather-badge">Clima actual</span>
                    <h1 id="departamento-titulo" class="weather-department">
                        <?= htmlspecialchars($nombreDepartamento, ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <p class="weather-location-meta">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span><?= htmlspecialchars($ubicacionTexto, ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                </div>

                <div class="weather-hero-reading">
                    <div
                        class="weather-icon-wrap icon-clima-<?= htmlspecialchars($slugClima, ENT_QUOTES, 'UTF-8') ?>"
                        role="img"
                        aria-label="Ícono del clima: <?= htmlspecialchars($climaActual['estado_texto'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <?php if (is_file($rutaSvg)): ?>
                            <?= file_get_contents($rutaSvg) ?>
                        <?php else: ?>
                            <img
                                src="assets/icons/svg/<?= htmlspecialchars($slugClima, ENT_QUOTES, 'UTF-8') ?>.svg"
                                alt=""
                                class="weather-icon"
                                width="96"
                                height="96"
                            >
                        <?php endif; ?>
                    </div>
                    <div class="weather-temp-block">
                        <p class="weather-temperature"><?= htmlspecialchars((string) $climaActual['temperatura'], ENT_QUOTES, 'UTF-8') ?><span class="weather-unit">°C</span></p>
                        <p class="weather-condition">
                            <?= htmlspecialchars($climaActual['estado_texto'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                </div>
            </section>

            <section class="weather-metrics" aria-label="Métricas meteorológicas del departamento">
                <article class="metric-card">
                    <div class="metric-header">
                        <span class="metric-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>
                            </svg>
                        </span>
                        <h2 class="metric-label">Sensación térmica</h2>
                    </div>
                    <p class="metric-value"><?= htmlspecialchars((string) $climaActual['sensacion_termica'], ENT_QUOTES, 'UTF-8') ?><span class="weather-unit">°C</span></p>
                </article>

                <article class="metric-card">
                    <div class="metric-header">
                        <span class="metric-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                            </svg>
                        </span>
                        <h2 class="metric-label">Humedad relativa</h2>
                    </div>
                    <p class="metric-value"><?= htmlspecialchars((string) $climaActual['humedad'], ENT_QUOTES, 'UTF-8') ?><span class="metric-unit">%</span></p>
                </article>

                <article class="metric-card">
                    <div class="metric-header">
                        <span class="metric-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/>
                                <path d="M9.6 4.6A2 2 0 1 1 11 8H2"/>
                                <path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>
                            </svg>
                        </span>
                        <h2 class="metric-label">Velocidad del viento</h2>
                    </div>
                    <p class="metric-value"><?= htmlspecialchars((string) $climaActual['viento'], ENT_QUOTES, 'UTF-8') ?><span class="metric-unit">km/h</span></p>
                </article>

                <article class="metric-card">
                    <div class="metric-header">
                        <span class="metric-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>
                            </svg>
                        </span>
                        <h2 class="metric-label">Condición del cielo</h2>
                    </div>
                    <p class="metric-value metric-value-text"><?= htmlspecialchars($climaActual['estado_texto'], ENT_QUOTES, 'UTF-8') ?></p>
                </article>
            </section>

            <?php $esFuenteApi = ($climaActual['fuente'] ?? 'mock') === 'api'; ?>
            <p class="data-note <?= $esFuenteApi ? 'data-note--live' : 'data-note--mock' ?>" role="status">
                <?php if ($esFuenteApi): ?>
                    Datos en vivo · Open-Meteo (Actualizado <?= htmlspecialchars((string) ($climaActual['hora_actualizacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)
                <?php else: ?>
                    Modo respaldo local · Sin conexión con Open-Meteo
                <?php endif; ?>
            </p>
        </div>
    </main>