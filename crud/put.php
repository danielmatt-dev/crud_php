<?php
header('Content-Type: application/json; charset=UTF-8');
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error'=>'Método no permitido']);
    exit;
}

// Recibimos contrato frontend (clave= id)
$clave     = trim($_POST['clave'] ?? '');
$nombre    = array_key_exists('nombre', $_POST)    ? trim($_POST['nombre'])    : null;
$direccion = array_key_exists('direccion', $_POST) ? trim($_POST['direccion']) : null;
$telefono  = array_key_exists('telefono', $_POST)  ? trim($_POST['telefono'])  : null;

if ($clave === '') {
    http_response_code(400);
    echo json_encode(['error'=>'Clave requerida']);
    exit;
}

// Construcción dinámica del UPDATE solo con campos enviados y no vacíos
$sets   = [];
$params = [':id' => $clave];

if ($nombre !== null && $nombre !== '')    { $sets[] = 'name = :name';       $params[':name']    = $nombre; }
if ($direccion !== null && $direccion !== '') { $sets[] = 'address = :address'; $params[':address'] = $direccion; }
if ($telefono !== null && $telefono !== '') { $sets[] = 'phone = :phone';     $params[':phone']   = $telefono; }

if (!$sets) {
    echo json_encode(['message'=>'Nada que actualizar']);
    exit;
}

$sql = "UPDATE personas SET " . implode(', ', $sets) . " WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error'=>'Clave no encontrada'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['message'=>'Actualizado'], JSON_UNESCAPED_UNICODE);
