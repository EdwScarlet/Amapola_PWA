<?php
// api/productos.php

// --- Configuración y Seguridad ---
header('Content-Type: application/json');
session_start();

// Middleware de autenticación (¡Movido aquí, lo cual es correcto!)
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401); // 401 Unauthorized
    echo json_encode(['error' => 'Acceso no autorizado. Por favor, inicie sesión.']);
    exit();
} 

// Validación CSRF para peticiones que NO son GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $token_enviado = null;

    if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $token_enviado = $_SERVER['HTTP_X_CSRF_TOKEN'];
    } else {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['csrf_token'])) {
            $token_enviado = $data['csrf_token'];
        }
    }

    if (empty($token_enviado) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token_enviado)) {
        http_response_code(403); // 403 Forbidden
        echo json_encode(['error' => 'Token CSRF inválido.']);
        exit();
    }
}

require_once 'conexion.php';
require_once 'notify.php';

// --- Enrutador de Métodos HTTP ---
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handle_get($pdo);
            break;
        case 'POST':
            handle_post($pdo);
            break;
        case 'PUT':
            handle_put($pdo);
            break;
        case 'DELETE':
            handle_delete($pdo);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
            break;
    }
} catch (PDOException $e) {
    error_log('Error de PDO: ' . $e->getMessage()); 
    http_response_code(500);
    echo json_encode(['error' => 'Ocurrió un error interno en el servidor.']);
}

// --- Manejador para LEER (Read) ---
function handle_get($pdo) {
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        $producto = $stmt->fetch();
        echo json_encode($producto ?: []);
    } else {
        $stmt = $pdo->query("SELECT * FROM productos ORDER BY nombre ASC");
        $productos = $stmt->fetchAll();
        echo json_encode($productos);
    }
}

// --- Manejador para CREAR (Create) ---
function handle_post($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['nombre']) || !isset($data['precio'])) {
        http_response_code(400);
        echo json_encode(['error' => 'El nombre y el precio son obligatorios.']);
        return;
    }

    $sql = "INSERT INTO productos (nombre, descripcion, precio) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['nombre'],
        $data['descripcion'] ?? null,
        $data['precio']
    ]);
    
    $lastId = $pdo->lastInsertId();

    // --- INICIO DE MODIFICACIÓN ---
    // Enviar notificación a todos MENOS al usuario actual
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Nuevo Producto 🍰', 
        "$nombreUsuario ha creado un nuevo producto: " . $data['nombre'],
        $_SESSION['usuario_id'] // ID del usuario a excluir
    );
    // --- FIN DE MODIFICACIÓN ---

    http_response_code(201);
    echo json_encode(['id' => $lastId, 'message' => 'Producto creado exitosamente.']);
}

// --- Manejador para ACTUALIZAR (Update) ---
function handle_put($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['id']) || empty($data['nombre']) || !isset($data['precio'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID, nombre y precio son obligatorios.']);
        return;
    }

    $sql = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['nombre'],
        $data['descripcion'] ?? null,
        $data['precio'],
        $data['id']
    ]);

    // --- INICIO DE MODIFICACIÓN ---
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Producto Actualizado ✍️',
        "$nombreUsuario ha actualizado el producto: " . $data['nombre'],
        $_SESSION['usuario_id']
    );
    // --- FIN DE MODIFICACIÓN ---

    echo json_encode(['message' => 'Producto actualizado exitosamente.']);
}

// --- Manejador para BORRAR (Delete) ---
function handle_delete($pdo) {
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Se requiere el ID del producto a eliminar.']);
        return;
    }

    $id = $_GET['id'];

    // (Opcional) Obtener el nombre antes de borrar para usarlo en la notificación
    $stmt_get = $pdo->prepare("SELECT nombre FROM productos WHERE id = ?");
    $stmt_get->execute([$id]);
    $producto_nombre = $stmt_get->fetchColumn();
    if (!$producto_nombre) $producto_nombre = "un producto (ID: $id)";


    $sql = "DELETE FROM productos WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    // --- INICIO DE MODIFICACIÓN ---
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Producto Eliminado 🗑️',
        "$nombreUsuario ha eliminado: " . $producto_nombre,
        $_SESSION['usuario_id']
    );
    // --- FIN DE MODIFICACIÓN ---

    echo json_encode(['message' => 'Producto eliminado exitosamente.']);
}
?>