<?php
declare(strict_types=1);

/**
 * ClimaSV — Integración con la API meteorológica de Open-Meteo (Fase 4 - Bloque 1)
 *
 * Consulta las condiciones actuales por coordenadas geográficas para cada
 * departamento de El Salvador, traduce los códigos meteorológicos estándar WMO
 * y la velocidad del viento a los 6 estados visuales del portal, y aplica
 * respaldo automático al catálogo simulado local ante cualquier fallo de red
 * o respuesta inválida.
 */

const CLIMASV_OPEN_METEO_URL = 'https://api.open-meteo.com/v1/forecast';
const CLIMASV_ZONA_HORARIA = 'America/El_Salvador';
const CLIMASV_TIMEOUT_SEGUNDOS = 5;
const CLIMASV_UMBRAL_VIENTO_KMH = 25.0;

/**
 * Obtiene el clima actual de un departamento consultando Open-Meteo,
 * o devuelve los datos locales de respaldo si falla la red o la validación.
 *
 * @param string $slugDepartamento Identificador del departamento (ej. 'santa-ana').
 * @param array<string, array<string, mixed>> $catalogoMock Catálogo local de respaldo.
 * @return array<string, mixed> Arreglo asociativo listo para includes/contenido.php.
 */
function obtenerClimaDepartamento(string $slugDepartamento, array $catalogoMock): array
{
    $slugNormalizado = strtolower(trim($slugDepartamento));
    $datosBase = resolverRespaldoDepartamento($slugNormalizado, $catalogoMock);

    // Validar que existan coordenadas numéricas válidas antes de consultar la API
    if (
        !isset($datosBase['lat'], $datosBase['lon']) ||
        !is_numeric($datosBase['lat']) ||
        !is_numeric($datosBase['lon'])
    ) {
        return construirRespuestaMock($datosBase);
    }

    $parametrosConsulta = [
        'latitude' => (float) $datosBase['lat'],
        'longitude' => (float) $datosBase['lon'],
        'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m,weather_code',
        'timezone' => CLIMASV_ZONA_HORARIA,
    ];

    $urlConsulta = CLIMASV_OPEN_METEO_URL . '?' . http_build_query(
        $parametrosConsulta,
        '',
        '&',
        PHP_QUERY_RFC3986
    );

    $datosApi = consultarJsonOpenMeteo($urlConsulta, CLIMASV_TIMEOUT_SEGUNDOS);

    if ($datosApi === null || !isset($datosApi['current']) || !is_array($datosApi['current'])) {
        return construirRespuestaMock($datosBase);
    }

    $actual = $datosApi['current'];
    $camposRequeridos = [
        'temperature_2m',
        'apparent_temperature',
        'relative_humidity_2m',
        'wind_speed_10m',
        'weather_code',
    ];

    foreach ($camposRequeridos as $campo) {
        if (!isset($actual[$campo]) || !is_numeric($actual[$campo])) {
            return construirRespuestaMock($datosBase);
        }
    }

    $velocidadViento = (float) $actual['wind_speed_10m'];
    $codigoWmo = (int) $actual['weather_code'];
    $estadoTraducido = traducirEstadoClimatico($codigoWmo, $velocidadViento);

    $tiempoDevuelto = (isset($actual['time']) && is_string($actual['time']))
        ? $actual['time']
        : null;

    return [
        'nombre' => (string) ($datosBase['nombre'] ?? 'El Salvador'),
        'temperatura' => (int) round((float) $actual['temperature_2m']),
        'sensacion_termica' => (int) round((float) $actual['apparent_temperature']),
        'humedad' => max(0, min(100, (int) round((float) $actual['relative_humidity_2m']))),
        'viento' => max(0, (int) round($velocidadViento)),
        'estado_texto' => $estadoTraducido['estado_texto'],
        'estado_slug' => $estadoTraducido['estado_slug'],
        'lat' => (float) $datosBase['lat'],
        'lon' => (float) $datosBase['lon'],
        'fuente' => 'api',
        'hora_actualizacion' => formatearHoraActualizacion($tiempoDevuelto),
    ];
}

/**
 * Traduce el código meteorológico estándar WMO de Open-Meteo y la velocidad
 * del viento a exactamente uno de los 6 estado_slug soportados por ClimaSV
 * junto con su descripción legible en español.
 *
 * Estados permitidos:
 * - soleado
 * - parcialmente-nublado
 * - nublado
 * - lluvia
 * - tormenta
 * - viento
 *
 * @param int $weatherCode Código meteorológico WMO (0-99).
 * @param float $velocidadViento Velocidad del viento a 10 m en km/h.
 * @return array{estado_slug: string, estado_texto: string}
 */
function traducirEstadoClimatico(int $weatherCode, float $velocidadViento): array
{
    // 1. Prioridad máxima: tormentas eléctricas (con o sin granizo)
    if (in_array($weatherCode, [95, 96, 99], true)) {
        $textoTormenta = ($weatherCode === 95)
            ? 'Tormenta eléctrica'
            : 'Tormenta fuerte';

        return [
            'estado_slug' => 'tormenta',
            'estado_texto' => $textoTormenta,
        ];
    }

    // 2. Segunda prioridad: precipitaciones (llovizna, lluvia o chubascos)
    switch ($weatherCode) {
        case 51:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Llovizna ligera'];
        case 53:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Llovizna moderada'];
        case 55:
        case 56:
        case 57:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Llovizna intensa'];
        case 61:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Lluvia ligera'];
        case 63:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Lluvia moderada'];
        case 65:
        case 66:
        case 67:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Lluvia fuerte'];
        case 71:
        case 73:
        case 75:
        case 77:
        case 85:
        case 86:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Precipitación fría'];
        case 80:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Chubascos ligeros'];
        case 81:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Chubascos moderados'];
        case 82:
            return ['estado_slug' => 'lluvia', 'estado_texto' => 'Chubascos fuertes'];
    }

    // 3. Sin precipitación ni tormenta: evaluar condición de viento significativo
    if ($velocidadViento >= CLIMASV_UMBRAL_VIENTO_KMH) {
        if ($velocidadViento >= 38.0) {
            $textoViento = 'Vientos fuertes';
        } elseif ($velocidadViento >= 30.0) {
            $textoViento = 'Ventoso';
        } else {
            $textoViento = 'Vientos moderados';
        }

        return [
            'estado_slug' => 'viento',
            'estado_texto' => $textoViento,
        ];
    }

    // 4. Condiciones de nubosidad o cielo despejado con viento en calma/normal
    switch ($weatherCode) {
        case 0:
            return ['estado_slug' => 'soleado', 'estado_texto' => 'Soleado'];
        case 1:
            return ['estado_slug' => 'soleado', 'estado_texto' => 'Mayormente despejado'];
        case 2:
            return ['estado_slug' => 'parcialmente-nublado', 'estado_texto' => 'Parcialmente nublado'];
        case 3:
            return ['estado_slug' => 'nublado', 'estado_texto' => 'Nublado'];
        case 45:
            return ['estado_slug' => 'nublado', 'estado_texto' => 'Neblina'];
        case 48:
            return ['estado_slug' => 'nublado', 'estado_texto' => 'Niebla densa'];
        default:
            return ['estado_slug' => 'parcialmente-nublado', 'estado_texto' => 'Parcialmente nublado'];
    }
}

/**
 * Realiza la petición HTTP GET a Open-Meteo con timeout corto y decodifica el JSON.
 * Devuelve null ante cualquier error de conexión, código HTTP no exitoso o JSON inválido.
 *
 * @param string $url URL completa del endpoint de Open-Meteo.
 * @param int $timeoutSegundos Tiempo máximo de espera en segundos.
 * @return array<string, mixed>|null
 */
function consultarJsonOpenMeteo(string $url, int $timeoutSegundos = CLIMASV_TIMEOUT_SEGUNDOS): ?array
{
    $cuerpoRespuesta = ejecutarPeticionHttp($url, $timeoutSegundos);

    if ($cuerpoRespuesta === null || trim($cuerpoRespuesta) === '') {
        return null;
    }

    $datos = json_decode($cuerpoRespuesta, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($datos)) {
        return null;
    }

    if (!empty($datos['error'])) {
        return null;
    }

    return $datos;
}

/**
 * Ejecuta una petición HTTP GET pura en PHP usando cURL (preferido) o flujos nativos.
 *
 * @param string $url Dirección a consultar.
 * @param int $timeoutSegundos Límite de espera en segundos.
 * @return string|null Cuerpo de la respuesta si el estado es HTTP 200, o null si falla.
 */
function ejecutarPeticionHttp(string $url, int $timeoutSegundos): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeoutSegundos,
                CURLOPT_CONNECTTIMEOUT => $timeoutSegundos,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 2,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_USERAGENT => 'ClimaSV/1.0 (Portal Informativo El Salvador)',
            ]);

            $respuesta = curl_exec($ch);
            $codigoErrno = curl_errno($ch);
            $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (is_string($respuesta) && $codigoErrno === 0 && $codigoHttp >= 200 && $codigoHttp < 300) {
                return $respuesta;
            }

            // Si falló por red/timeout/HTTP, no reintentar para respetar el timeout de 5 s.
            // Solo se intenta con stream nativo si cURL carece de almacén local de certificados CA (60 o 77).
            if (!in_array($codigoErrno, [60, 77], true)) {
                return null;
            }
        }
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

    // Verificar código HTTP 2xx en los encabezados de respuesta del flujo
    if (isset($http_response_header) && is_array($http_response_header)) {
        $lineaEstado = (string) ($http_response_header[0] ?? '');
        if ($lineaEstado !== '' && !preg_match('#^HTTP/\S+\s+2\d\d\b#', $lineaEstado)) {
            return null;
        }
    }

    return $respuestaStream;
}

/**
 * Selecciona la entrada de respaldo correspondiente al departamento solicitado
 * garantizando que siempre se retorne una estructura válida.
 *
 * @param string $slug Identificador normalizado del departamento.
 * @param array<string, array<string, mixed>> $catalogoMock Catálogo local de referencia.
 * @return array<string, mixed>
 */
function resolverRespaldoDepartamento(string $slug, array $catalogoMock): array
{
    if (isset($catalogoMock[$slug]) && is_array($catalogoMock[$slug])) {
        return $catalogoMock[$slug];
    }

    if (isset($catalogoMock['santa-ana']) && is_array($catalogoMock['santa-ana'])) {
        return $catalogoMock['santa-ana'];
    }

    $primero = reset($catalogoMock);
    if (is_array($primero)) {
        return $primero;
    }

    return [
        'nombre' => 'Santa Ana',
        'temperatura' => 26,
        'sensacion_termica' => 28,
        'humedad' => 64,
        'viento' => 15,
        'estado_texto' => 'Parcialmente nublado',
        'estado_slug' => 'parcialmente-nublado',
        'lat' => 13.9942,
        'lon' => -89.5597,
    ];
}

/**
 * Construye el arreglo de salida a partir del respaldo local (mock)
 * conservando todas las claves esperadas por la vista y añadiendo metadatos.
 *
 * @param array<string, mixed> $datosBase Datos simulados del departamento.
 * @return array<string, mixed>
 */
function construirRespuestaMock(array $datosBase): array
{
    $slugsPermitidos = [
        'soleado',
        'parcialmente-nublado',
        'nublado',
        'lluvia',
        'tormenta',
        'viento',
    ];

    $estadoSlug = (isset($datosBase['estado_slug']) && in_array($datosBase['estado_slug'], $slugsPermitidos, true))
        ? (string) $datosBase['estado_slug']
        : 'parcialmente-nublado';

    return [
        'nombre' => (string) ($datosBase['nombre'] ?? 'Santa Ana'),
        'temperatura' => (int) ($datosBase['temperatura'] ?? 26),
        'sensacion_termica' => (int) ($datosBase['sensacion_termica'] ?? 28),
        'humedad' => (int) ($datosBase['humedad'] ?? 64),
        'viento' => (int) ($datosBase['viento'] ?? 15),
        'estado_texto' => (string) ($datosBase['estado_texto'] ?? 'Parcialmente nublado'),
        'estado_slug' => $estadoSlug,
        'lat' => isset($datosBase['lat']) ? (float) $datosBase['lat'] : 13.9942,
        'lon' => isset($datosBase['lon']) ? (float) $datosBase['lon'] : -89.5597,
        'fuente' => 'mock',
        'hora_actualizacion' => formatearHoraActualizacion(null),
    ];
}

/**
 * Formatea la hora devuelta por Open-Meteo (ISO 8601) o la hora local de El Salvador
 * en formato legible HH:MM (24 horas).
 *
 * @param string|null $tiempoApi Marca temporal devuelta en current.time (ej. '2026-12-02T17:15').
 * @return string Hora formateada (ej. '17:15').
 */
function formatearHoraActualizacion(?string $tiempoApi = null): string
{
    $zonaHoraria = new DateTimeZone(CLIMASV_ZONA_HORARIA);

    if ($tiempoApi !== null && trim($tiempoApi) !== '') {
        try {
            $fecha = new DateTimeImmutable($tiempoApi, $zonaHoraria);
            return $fecha->format('H:i');
        } catch (Exception $e) {
            // Si el formato recibido no es parseable, usar la hora local actual
        }
    }

    $ahora = new DateTimeImmutable('now', $zonaHoraria);
    return $ahora->format('H:i');
}
