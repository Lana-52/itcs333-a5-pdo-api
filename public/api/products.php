<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

// GET
if ($method == 'GET') {

    if ($id != null) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        echo json_encode($product);
    } else {
        $stmt = $pdo->query("SELECT * FROM products");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// POST
elseif ($method == 'POST') {

    $data = json_decode(file_get_contents("php://input"), true);

    $errors = [];

    if (!isset($data['name']) || !is_string($data['name']) || trim($data['name']) == '' || strlen(trim($data['name'])) > 100) {
        $errors['name'] = 'invalid name';
    }

    if (!isset($data['price']) || !is_numeric($data['price']) || !is_finite((float)$data['price']) || $data['price'] < 0) {
        $errors['price'] = 'invalid price';
    }

    $stock = $data['stock'] ?? 0;

    if (!(is_int($stock) || (is_string($stock) && preg_match('/^\d+$/', $stock)))) {
        $errors['stock'] = 'invalid stock';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $errors]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
    $stmt->execute([trim($data['name']), $data['price'], $stock]);

    http_response_code(201);
    echo json_encode([
        'id' => (int)$pdo->lastInsertId(),
        'name' => trim($data['name']),
        'price' => (float)$data['price'],
        'stock' => (int)$stock
    ]);
}

// PUT
elseif ($method == 'PUT') {

    $data = json_decode(file_get_contents("php://input"), true);
    $errors = [];

    if (!isset($data['name']) || !is_string($data['name']) || trim($data['name']) == '' || strlen(trim($data['name'])) > 100) {
        $errors['name'] = 'invalid name';
    }

    if (!isset($data['price']) || !is_numeric($data['price']) || !is_finite((float)$data['price']) || $data['price'] < 0) {
        $errors['price'] = 'invalid price';
    }

    $stock = $data['stock'] ?? 0;

    if (!(is_int($stock) || (is_string($stock) && preg_match('/^\d+$/', $stock)))) {
        $errors['stock'] = 'invalid stock';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $errors]);
        exit;
    }

    $check = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $check->execute([$id]);

    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
    $stmt->execute([trim($data['name']), $data['price'], $stock, $id]);

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
}

// DELETE
elseif ($method == 'DELETE') {

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    } else {
        echo json_encode(['deleted' => true]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
}
