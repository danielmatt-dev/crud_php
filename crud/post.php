<?php
header('Content-Type: application/json; charset=UTF-8');
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error'=>'Método no permitido']);
    exit;
}

// Contrato frontend -> columnas reales
$clave     = trim($_POST['clave'] ?? '');       // -> id
$nombre    = trim($_POST['nombre'] ?? '');      // -> name
$direccion = trim($_POST['direccion'] ?? '');   // -> address
$telefono  = trim($_POST['telefono'] ?? '');    // -> phone

if ($clave === '' || $nombre === '' || $direccion === '' || $telefono === '') {
    http_response_code(400);
    echo json_encode(['error'=>'Faltan datos obligatorios'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO personas (id, name, address, phone)
        VALUES (:id, :name, :address, :phone)
    ");
    $stmt->execute([
        ':id'      => $clave,
        ':name'    => $nombre,
        ':address' => $direccion,
        ':phone'   => $telefono,
    ]);

    http_response_code(201);
    echo json_encode(['message'=>'Creado'], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    // 23505 = unique_violation (id duplicado)
    if ($e->getCode() === '23505') {
        http_response_code(409);
        echo json_encode(['error'=>'La clave ya existe'], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode(['error'=>'Error en inserción', 'detail'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
}
