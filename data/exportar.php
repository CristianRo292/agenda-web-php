<?php
declare(strict_types=1);

require __DIR__ . '/../auth/sesion.php';

// Cargar conexión si aún no existe (por ejemplo, si $usuarioCorreo ya venía en sesión)
if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    require __DIR__ . '/conexion.php';
    if (!isset($mysqli) && isset($conn)) {
        $mysqli = $conn;
    }
}

// Solo permitir GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Método no permitido');
}

// $usuarioId ya viene listo desde sesion.php
$usuarioId = (int) $usuarioId;

// Consultar eventos del usuario con JOIN a categoría
$sql = "SELECT e.id, e.titulo, e.fecha, e.hora, e.descripcion,
               c.nombre AS categoria
          FROM eventos e
          JOIN categoria c ON c.id = e.categoria_id
         WHERE e.usuario_id = ?
         ORDER BY e.fecha ASC, e.hora ASC";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$result = $stmt->get_result();

$eventos = [];
while ($row = $result->fetch_assoc()) {
    $eventos[] = [
        'id'          => (int) $row['id'],
        'titulo'      => $row['titulo'],
        'fecha'       => $row['fecha'],
        'hora'        => $row['hora'],
        'categoria'   => $row['categoria'],
        'descripcion' => $row['descripcion'] ?? '',
    ];
}
$stmt->close();
$mysqli->close();

// Construir el objeto completo a exportar
$datosExportar = [
    'app'        => 'AgendaWeb',
    'version'    => '1.0',
    'usuario'    => $usuarioId,
    'exportado'  => date('c'),
    'total'      => count($eventos),
    'eventos'    => $eventos,
];

// Cabeceras para forzar la descarga
$nombreArchivo = 'agendaweb-eventos-' . date('Y-m-d') . '.json';
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: no-cache, must-revalidate');

echo json_encode($datosExportar, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;