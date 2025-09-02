<?php
header('Content-Type: application/json; charset=UTF-8');
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error'=>'Método no permitido']);
    exit;
}

$clave = trim($_POST['clave'] ?? ''); // -> id

if ($clave === '') {
    http_response_code(400);
    echo json_encode(['error'=>'Clave requerida']);
    exit;
}

$stmt = $pdo->prepare("DELETE FROM personas WHERE id = :id");
$stmt->execute([':id' => $clave]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error'=>'Clave no encontrada'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['message'=>'Eliminado'], JSON_UNESCAPED_UNICODE);
