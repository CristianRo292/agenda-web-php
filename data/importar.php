<?php
declare(strict_types=1);

require __DIR__ . '/../auth/sesion.php';

if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    require __DIR__ . '/conexion.php';
    if (!isset($mysqli) && isset($conn) && ($conn instanceof mysqli)) {
        $mysqli = $conn;
    }
}

header('Content-Type: application/json; charset=utf-8');

function responder(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['success' => false, 'message' => 'Método no permitido']);
}

if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    responder(500, ['success' => false, 'message' => 'Error de conexión a la base de datos.']);
}

// $usuarioId ya viene validado desde sesion.php
$usuarioId = (int) $usuarioId;

// Leer el cuerpo de la petición
$contenido = file_get_contents('php://input');
if ($contenido === false || trim($contenido) === '') {
    responder(400, ['success' => false, 'message' => 'No se recibió contenido.']);
}

// Decodificar JSON
$datos = json_decode($contenido, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    responder(400, ['success' => false, 'message' => 'El archivo no es JSON válido: ' . json_last_error_msg()]);
}

// Determinar estructura (objeto con "eventos" o arreglo directo)
$eventosRaw = null;
if (is_array($datos)) {
    if (isset($datos['eventos']) && is_array($datos['eventos'])) {
        $eventosRaw = $datos['eventos'];
    } else {
        $eventosRaw = $datos;
    }
} else {
    responder(400, ['success' => false, 'message' => 'El JSON debe ser un objeto o arreglo.']);
}

if (empty($eventosRaw)) {
    responder(400, ['success' => false, 'message' => 'El archivo no contiene eventos.']);
}

// Obtener categorías válidas de la BD
$categoriasBD = [];
$resCat = $mysqli->query('SELECT id, nombre FROM categoria');
if ($resCat) {
    while ($row = $resCat->fetch_assoc()) {
        $categoriasBD[mb_strtolower(trim($row['nombre']))] = (int) $row['id'];
    }
}

$insertados = 0;
$omitidos = 0;
$errores = [];

$stmt = $mysqli->prepare(
    "INSERT INTO eventos (usuario_id, titulo, fecha, hora, categoria_id, descripcion)
     VALUES (?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    responder(500, ['success' => false, 'message' => 'Error al preparar la consulta.']);
}

foreach ($eventosRaw as $index => $evento) {
    if (!is_array($evento)) {
        $errores[] = 'Evento #' . ($index + 1) . ': no es un objeto válido.';
        $omitidos++;
        continue;
    }

    $titulo      = trim((string) ($evento['titulo'] ?? ''));
    $fecha       = trim((string) ($evento['fecha'] ?? ''));
    $hora        = trim((string) ($evento['hora'] ?? ''));
    $categoria   = trim((string) ($evento['categoria'] ?? ''));
    $descripcion = (string) ($evento['descripcion'] ?? '');

    if ($titulo === '' || mb_strlen($titulo) > 120) {
        $errores[] = 'Evento #' . ($index + 1) . ': título inválido.';
        $omitidos++;
        continue;
    }

    $dtFecha = DateTime::createFromFormat('Y-m-d', $fecha);
    if ($fecha === '' || !$dtFecha || $dtFecha->format('Y-m-d') !== $fecha) {
        $errores[] = 'Evento #' . ($index + 1) . ': fecha inválida.';
        $omitidos++;
        continue;
    }

    if ($hora === '' || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora)) {
        $hora = '00:00:00';
    } elseif (strlen($hora) === 5) {
        $hora .= ':00';
    }

    $catLower = mb_strtolower($categoria);
    if (!isset($categoriasBD[$catLower])) {
        $errores[] = "Evento #" . ($index + 1) . ": categoría '$categoria' no existe.";
        $omitidos++;
        continue;
    }
    $categoriaId = $categoriasBD[$catLower];

    if (mb_strlen($descripcion) > 500) {
        $descripcion = mb_substr($descripcion, 0, 500);
    }

    $stmt->bind_param('isssis', $usuarioId, $titulo, $fecha, $hora, $categoriaId, $descripcion);
    if ($stmt->execute()) {
        $insertados++;
    } else {
        $errores[] = 'Evento #' . ($index + 1) . ': error al guardar.';
        $omitidos++;
    }
}

$stmt->close();
$mysqli->close();

responder(200, [
    'success'    => true,
    'insertados' => $insertados,
    'omitidos'   => $omitidos,
    'total'      => count($eventosRaw),
    'errores'    => $errores,
    'message'    => "Se importaron $insertados evento(s)" . ($omitidos > 0 ? " ($omitidos omitido(s))" : '') . '.',
]);