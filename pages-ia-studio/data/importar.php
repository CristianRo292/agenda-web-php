<?php
require __DIR__ . '/../auth/sesion.php';
require __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}
$mysqli = $conn;
$usuario = verificarSesion($mysqli, true, '../auth/login.php');
$usuarioId = (int) $usuario['id'];

// Función auxiliar para responder
function responder(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Leer el cuerpo de la petición
$contenido = file_get_contents('php://input');
if (empty($contenido)) {
    responder(400, ['success' => false, 'message' => 'No se recibió contenido.']);
}

// Decodificar JSON
$datos = json_decode($contenido, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    responder(400, ['success' => false, 'message' => 'El archivo no es JSON válido: ' . json_last_error_msg()]);
}

// Determinar la estructura del JSON (puede venir con metadatos o ser un arreglo directo)
$eventosRaw = null;
if (is_array($datos)) {
    if (isset($datos['eventos']) && is_array($datos['eventos'])) {
        $eventosRaw = $datos['eventos']; // Formato completo con metadatos
    } else {
        $eventosRaw = $datos; // Arreglo directo de eventos
    }
} else {
    responder(400, ['success' => false, 'message' => 'El JSON debe ser un objeto o arreglo.']);
}

if (empty($eventosRaw)) {
    responder(400, ['success' => false, 'message' => 'El archivo no contiene eventos.']);
}

// Obtener las categorías válidas de la BD
$categoriasBD = [];
$resCat = $mysqli->query('SELECT id, nombre FROM categoria');
while ($row = $resCat->fetch_assoc()) {
    $categoriasBD[strtolower($row['nombre'])] = (int) $row['id'];
}

// Validar e insertar cada evento
$insertados = 0;
$omitidos = 0;
$errores = [];

$stmt = $mysqli->prepare(
    "INSERT INTO eventos (usuario_id, titulo, fecha, hora, categoria_id, descripcion)
     VALUES (?, ?, ?, ?, ?, ?)"
);

foreach ($eventosRaw as $index => $evento) {
    // Validar estructura mínima
    if (!is_array($evento)) {
        $errores[] = "Evento #" . ($index + 1) . ": no es un objeto válido.";
        $omitidos++;
        continue;
    }

    $titulo      = trim($evento['titulo'] ?? '');
    $fecha       = trim($evento['fecha'] ?? '');
    $hora        = trim($evento['hora'] ?? '');
    $categoria   = trim($evento['categoria'] ?? '');
    $descripcion = trim($evento['descripcion'] ?? '');

    // Validaciones
    if ($titulo === '' || mb_strlen($titulo) > 120) {
        $errores[] = "Evento #" . ($index + 1) . ": título inválido.";
        $omitidos++;
        continue;
    }

    if ($fecha === '' || !DateTime::createFromFormat('Y-m-d', $fecha)) {
        $errores[] = "Evento #" . ($index + 1) . ": fecha inválida.";
        $omitidos++;
        continue;
    }

    // Validar hora si existe
    if ($hora !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora)) {
        $hora = ''; // Si es inválida, la dejamos vacía
    } elseif (strlen($hora) === 5) {
        $hora = $hora . ':00'; // Normalizar HH:MM a HH:MM:SS
    }

    // Buscar el ID de la categoría (insensible a mayúsculas)
    $catLower = strtolower($categoria);
    if (!isset($categoriasBD[$catLower])) {
        $errores[] = "Evento #" . ($index + 1) . ": categoría '$categoria' no existe.";
        $omitidos++;
        continue;
    }
    $categoriaId = $categoriasBD[$catLower];

    // Recortar descripción si es muy larga
    if (mb_strlen($descripcion) > 500) {
        $descripcion = mb_substr($descripcion, 0, 500);
    }

    // Insertar
    $stmt->bind_param('isssis', $usuarioId, $titulo, $fecha, $hora, $categoriaId, $descripcion);
    if ($stmt->execute()) {
        $insertados++;
    } else {
        $errores[] = "Evento #" . ($index + 1) . ": error al guardar.";
        $omitidos++;
    }
}

$stmt->close();
$mysqli->close();

// Respuesta final
responder(200, [
    'success'    => true,
    'insertados' => $insertados,
    'omitidos'   => $omitidos,
    'total'      => count($eventosRaw),
    'errores'    => $errores,
    'message'    => "Se importaron $insertados evento(s)" . ($omitidos > 0 ? " ($omitidos omitido(s))" : '') . '.',
]);