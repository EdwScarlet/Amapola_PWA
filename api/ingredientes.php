<?php
// api/ingredientes.php

header('Content-Type: application/json');
session_start();

// Middleware de autenticación: Verifica si el usuario ha iniciado sesión
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $token_enviado = null;

    // Comprobar si viene en un header
    if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $token_enviado = $_SERVER['HTTP_X_CSRF_TOKEN'];
    } else {
        // O si viene en el cuerpo JSON (para PUT/POST)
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

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Acceso no autorizado.']);
    exit();
}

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
    // Registra el error real en el log del servidor para ti
    error_log('Error de PDO: ' . $e->getMessage()); 
    // Envía un mensaje genérico al cliente
    http_response_code(500);
    echo json_encode(['error' => 'Ocurrió un error interno en el servidor.']);
}

function handle_get($pdo) {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT * FROM ingredientes WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        echo json_encode($stmt->fetch() ?: []);
    } else {
        // Hacemos un JOIN para obtener también el nombre del proveedor
        $sql = "SELECT i.*, p.nombre as proveedor_nombre 
                FROM ingredientes i 
                LEFT JOIN proveedores p ON i.proveedor_id = p.id 
                ORDER BY i.nombre ASC";
        $stmt = $pdo->query($sql);
        echo json_encode($stmt->fetchAll());
    }
}

// CORREGIDO: La función solo recibe $pdo
function handle_post($pdo) { 
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['nombre']) || !isset($data['stock']) || empty($data['unidad_medida'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Nombre, stock y unidad de medida son obligatorios.']);
        return;
    }
    
    $proveedor_id = !empty($data['proveedor_id']) ? $data['proveedor_id'] : null;

    $sql = "INSERT INTO ingredientes (nombre, stock, unidad_medida, proveedor_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['nombre'],
        $data['stock'],
        $data['unidad_medida'],
        $proveedor_id
    ]);

    $lastId = $pdo->lastInsertId();

    // --- AÑADIDO (accediendo a la sesión directamente) ---
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Nuevo Ingrediente 🍞',
        "$nombreUsuario ha añadido un ingrediente: " . $data['nombre'],
        $_SESSION['usuario_id']
    );
    // --- FIN ---

    http_response_code(201);
    echo json_encode(['id' => $lastId, 'message' => 'Ingrediente creado exitosamente.']);
}

// CORREGIDO: La función solo recibe $pdo
function handle_put($pdo) { 
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['id']) || empty($data['nombre']) || !isset($data['stock']) || empty($data['unidad_medida'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID, nombre, stock y unidad de medida son obligatorios.']);
        return;
    }
    
    $proveedor_id = !empty($data['proveedor_id']) ? $data['proveedor_id'] : null;

    $sql = "UPDATE ingredientes SET nombre = ?, stock = ?, unidad_medida = ?, proveedor_id = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['nombre'],
        $data['stock'],
        $data['unidad_medida'],
        $proveedor_id,
        $data['id']
    ]);

    // --- AÑADIDO (accediendo a la sesión directamente) ---
     $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
     sendNotificationToAll(
        'Ingrediente Actualizado ✍️',
        "$nombreUsuario ha actualizado el ingrediente: " . $data['nombre'],
        $_SESSION['usuario_id']
    );
    // --- FIN ---

    echo json_encode(['message' => 'Ingrediente actualizado exitosamente.']);
}

// CORREGIDO: La función solo recibe $pdo
function handle_delete($pdo) { 
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Se requiere el ID del ingrediente.']);
        return;
    }

    $id = $_GET['id'];

    $stmt_get = $pdo->prepare("SELECT nombre FROM ingredientes WHERE id = ?");
    $stmt_get->execute([$id]);
    $nombre = $stmt_get->fetchColumn() ?: "un ingrediente (ID: $id)";

    $stmt = $pdo->prepare("DELETE FROM ingredientes WHERE id = ?");
    $stmt->execute([$id]);

    // --- AÑADIDO (accediendo a la sesión directamente) ---
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Ingrediente Eliminado 🗑️',
        "$nombreUsuario ha eliminado el ingrediente: " . $nombre,
        $_SESSION['usuario_id']
    );
    // --- FIN ---

    echo json_encode(['message' => 'Ingrediente eliminado exitosamente.']);
}
?>