<?php
header('Content-Type: application/json; charset=UTF-8');
require __DIR__ . '/db.php';

// Si viene ?clave=... devuelve un registro; si no, todos
if (isset($_GET['clave']) && $_GET['clave'] !== '') {
    $stmt = $pdo->prepare("SELECT id, name, address, phone FROM personas WHERE id = :id");
    $stmt->execute([':id' => $_GET['clave']]); // mapeo clave -> id (string o int)
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'No encontrado'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    // Mapeo columnas DB -> contrato frontend
    $out = [
        'clave'     => (string)$row['id'],
        'nombre'    => $row['name'],
        'direccion' => $row['address'],
        'telefono'  => $row['phone'],
    ];
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$rows = $pdo->query("SELECT id, name, address, phone FROM personas ORDER BY id")->fetchAll();
$out = array_map(function ($r) {
    return [
        'clave'     => (string)$r['id'],
        'nombre'    => $r['name'],
        'direccion' => $r['address'],
        'telefono'  => $r['phone'],
    ];
}, $rows);

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
