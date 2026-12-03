<?php
declare(strict_types=1);

if (!defined('CLIMASV_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * ClimaSV — Cliente meteorológico Open-Meteo con respaldo local automático
 *
 * Consulta las condiciones actuales por coordenadas para los 14 departamentos
 * de El Salvador, traduce códigos estándar WMO y viento a los 6 estados
 * visuales del portal, y aplica respaldo inmediato a data/clima_mock.php
 * ante cualquier fallo de red o respuesta inválida.
 */

const CLIMASV_OPEN_METEO_URL = 'https://api.open-meteo.com/v1/forecast';
const CLIMASV_ZONA_HORARIA = 'America/El_Salvador';
const CLIMASV_TIMEOUT_SEGUNDOS = 5;
const CLIMASV_UMBRAL_VIENTO_KMH = 25.0;

/**
 * Obtiene el clima actual del departamento desde Open-Meteo o desde el catálogo local.
 *
 * @param string $slugDepartamento Identificador del departamento (ej. 'santa-ana').
 * @param array<string, array<string, mixed>> $catalogoMock Catálogo local de respaldo.
 * @return array<string, mixed>
 */
function obtenerClimaDepartamento(string $slugDepartamento, array $catalogoMock): array
{
    $slug = strtolower(trim($slugDepartamento));
    $datosBase = $catalogoMock[$slug]
        ?? $catalogoMock['santa-ana']
        ?? reset($catalogoMock);

    if (
        !is_array($datosBase) ||
        !isset($datosBase['lat'], $datosBase['lon']) ||
        !is_numeric($datosBase['lat']) ||
        !is_numeric($datosBase['lon'])
    ) {
        return construirRespuestaMock(is_array($datosBase) ? $datosBase : []);
    }

    $urlConsulta = CLIMASV_OPEN_METEO_URL . '?' . http_build_query([
        'latitude' => (float) $datosBase['lat'],
        'longitude' => (float) $datosBase['lon'],
        'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m,weather_code',
        'timezone' => CLIMASV_ZONA_HORARIA,
    ], '', '&', PHP_QUERY_RFC3986);

    $datosApi = consultarJsonOpenMeteo($urlConsulta, CLIMASV_TIMEOUT_SEGUNDOS);
    $actual = (is_array($datosApi) && isset($datosApi['current']) && is_array($datosApi['current']))
        ? $datosApi['current']
        : null;

    if ($actual === null) {
        return construirRespuestaMock($datosBase);
    }

    foreach (['temperature_2m', 'apparent_temperature', 'relative_humidity_2m', 'wind_speed_10m', 'weather_code'] as $campo) {
        if (!isset($actual[$campo]) || !is_numeric($actual[$campo])) {
            return construirRespuestaMock($datosBase);
        }
    }

    $velocidadViento = (float) $actual['wind_speed_10m'];
    $estadoTraducido = traducirEstadoClimatico((int) $actual['weather_code'], $velocidadViento);
    $tiempoApi = (isset($actual['time']) && is_string($actual['time'])) ? $actual['time'] : null;

    return [
        'nombre' => (string) $datosBase['nombre'],
        'temperatura' => (int) round((float) $actual['temperature_2m']),
        'sensacion_termica' => (int) round((float) $actual['apparent_temperature']),
        'humedad' => max(0, min(100, (int) round((float) $actual['relative_humidity_2m']))),
        'viento' => max(0, (int) round($velocidadViento)),
        'estado_texto' => $estadoTraducido['estado_texto'],
        'estado_slug' => $estadoTraducido['estado_slug'],
        'lat' => (float) $datosBase['lat'],
        'lon' => (float) $datosBase['lon'],
        'fuente' => 'api',
        'hora_actualizacion' => formatearHoraActualizacion($tiempoApi),
    ];
}

/**
 * Convierte el código WMO de Open-Meteo y la velocidad del viento a uno de los
 * 6 estado_slug soportados (soleado, parcialmente-nublado, nublado, lluvia, tormenta, viento).
 *
 * @return array{estado_slug: string, estado_texto: string}
 */
function traducirEstadoClimatico(int $weatherCode, float $velocidadViento): array
{
    // 1. Prioridad meteorológica: tormentas eléctricas y precipitaciones
    $precipitacionOTormenta = match ($weatherCode) {
        95 => ['estado_slug' => 'tormenta', 'estado_texto' => 'Tormenta eléctrica'],
        96, 99 => ['estado_slug' => 'tormenta', 'estado_texto' => 'Tormenta fuerte'],
        51 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Llovizna ligera'],
        53 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Llovizna moderada'],
        55, 56, 57 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Llovizna intensa'],
        61 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Lluvia ligera'],
        63 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Lluvia moderada'],
        65, 66, 67 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Lluvia fuerte'],
        80 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Chubascos ligeros'],
        81 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Chubascos moderados'],
        82 => ['estado_slug' => 'lluvia', 'estado_texto' => 'Chubascos fuertes'],
        default => null,
    };

    if ($precipitacionOTormenta !== null) {
        return $precipitacionOTormenta;
    }

    // 2. Cielo sin lluvia con viento sostenido relevante
    if ($velocidadViento >= CLIMASV_UMBRAL_VIENTO_KMH) {
        $textoViento = match (true) {
            $velocidadViento >= 38.0 => 'Vientos fuertes',
            $velocidadViento >= 30.0 => 'Ventoso',
            default => 'Vientos moderados',
        };

        return ['estado_slug' => 'viento', 'estado_texto' => $textoViento];
    }

    // 3. Nubosidad, neblina y cielo despejado
    return match ($weatherCode) {
        0 => ['estado_slug' => 'soleado', 'estado_texto' => 'Soleado'],
        1 => ['estado_slug' => 'soleado', 'estado_texto' => 'Mayormente despejado'],
        2 => ['estado_slug' => 'parcialmente-nublado', 'estado_texto' => 'Parcialmente nublado'],
        3 => ['estado_slug' => 'nublado', 'estado_texto' => 'Nublado'],
        45 => ['estado_slug' => 'nublado', 'estado_texto' => 'Neblina'],
        48 => ['estado_slug' => 'nublado', 'estado_texto' => 'Niebla densa'],
        default => ['estado_slug' => 'parcialmente-nublado', 'estado_texto' => 'Parcialmente nublado'],
    };
}

/**
 * Consulta el endpoint JSON de Open-Meteo manteniendo verificación SSL activa.
 *
 * @return array<string, mixed>|null
 */
function consultarJsonOpenMeteo(string $url, int $timeoutSegundos = CLIMASV_TIMEOUT_SEGUNDOS): ?array
{
    $cuerpoRespuesta = ejecutarPeticionHttp($url, $timeoutSegundos);
    if ($cuerpoRespuesta === null || trim($cuerpoRespuesta) === '') {
        return null;
    }

    $datos = json_decode($cuerpoRespuesta, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($datos) || !empty($datos['error'])) {
        return null;
    }

    return $datos;
}

/**
 * Ejecuta una petición HTTP GET con cURL (o flujo nativo si cURL no está cargado).
 */
function ejecutarPeticionHttp(string $url, int $timeoutSegundos): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSegundos,
            CURLOPT_CONNECTTIMEOUT => $timeoutSegundos,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'ClimaSV/1.0 (Portal Informativo El Salvador)',
        ]);

        $respuesta = curl_exec($ch);
        $errno = curl_errno($ch);
        $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return (is_string($respuesta) && $errno === 0 && $codigoHttp >= 200 && $codigoHttp < 300)
            ? $respuesta
            : null;
    }

    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return null;
    }

    $contexto = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeoutSegundos,
            'ignore_errors' => true,
            'header' => "Accept: application/json\r\nUser-Agent: ClimaSV/1.0 (Portal Informativo El Salvador)\r\n",
        ],
    ]);

    $respuestaStream = @file_get_contents($url, false, $contexto);
    if (!is_string($respuestaStream)) {
        return null;
    }

    if (isset($http_response_header[0]) && !preg_match('#^HTTP/\S+\s+2\d\d\b#', (string) $http_response_header[0])) {
        return null;
    }

    return $respuestaStream;
}

/**
 * Añade los metadatos de respaldo local a la entrada de data/clima_mock.php.
 *
 * @param array<string, mixed> $datosBase
 * @return array<string, mixed>
 */
function construirRespuestaMock(array $datosBase): array
{
    return array_merge($datosBase, [
        'fuente' => 'mock',
        'hora_actualizacion' => formatearHoraActualizacion(null),
    ]);
}

/**
 * Formatea la marca temporal ISO de Open-Meteo o la hora actual de El Salvador en HH:MM.
 */
function formatearHoraActualizacion(?string $tiempoApi = null): string
{
    $zonaHoraria = new DateTimeZone(CLIMASV_ZONA_HORARIA);

    if ($tiempoApi !== null && trim($tiempoApi) !== '') {
        try {
            return (new DateTimeImmutable($tiempoApi, $zonaHoraria))->format('H:i');
        } catch (Throwable) {
            // Si el valor recibido no es parseable, usar la hora local actual
        }
    }

    return (new DateTimeImmutable('now', $zonaHoraria))->format('H:i');
}
