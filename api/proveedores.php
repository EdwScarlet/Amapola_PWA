<?php
// api/proveedores.php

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

// 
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
        $stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        echo json_encode($stmt->fetch() ?: []);
    } else {
        $stmt = $pdo->query("SELECT * FROM proveedores ORDER BY nombre ASC");
        echo json_encode($stmt->fetchAll());
    }
}

// CORREGIDO: La función solo recibe $pdo
function handle_post($pdo) { 
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['nombre'])) {
        http_response_code(400);
        echo json_encode(['error' => 'El nombre del proveedor es obligatorio.']);
        return;
    }

    $sql = "INSERT INTO proveedores (nombre, contacto_nombre, telefono, email) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['nombre'],
        $data['contacto_nombre'] ?? null,
        $data['telefono'] ?? null,
        $data['email'] ?? null
    ]);
    
    $lastId = $pdo->lastInsertId();

    // Accedemos a la sesión directamente
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Nuevo Proveedor 🚚',
        "$nombreUsuario ha añadido al proveedor: " . $data['nombre'],
        $_SESSION['usuario_id']
    );

    http_response_code(201);
    echo json_encode(['id' => $lastId, 'message' => 'Proveedor creado exitosamente.']);
}

// CORREGIDO: La función solo recibe $pdo
function handle_put($pdo) { 
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['id']) || empty($data['nombre'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID y nombre son obligatorios.']);
        return;
    }

    $sql = "UPDATE proveedores SET nombre = ?, contacto_nombre = ?, telefono = ?, email = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['nombre'],
        $data['contacto_nombre'] ?? null,
        $data['telefono'] ?? null,
        $data['email'] ?? null,
        $data['id']
    ]);

    // Accedemos a la sesión directamente
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Proveedor Actualizado ✍️',
        "$nombreUsuario ha actualizado al proveedor: " . $data['nombre'],
        $_SESSION['usuario_id']
    );

    echo json_encode(['message' => 'Proveedor actualizado exitosamente.']);
}

// CORREGIDO: La función solo recibe $pdo
function handle_delete($pdo) { 
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Se requiere el ID del proveedor.']);
        return;
    }
    
    $id = $_GET['id'];
    
    $stmt_get = $pdo->prepare("SELECT nombre FROM proveedores WHERE id = ?");
    $stmt_get->execute([$id]);
    $nombre = $stmt_get->fetchColumn() ?: "un proveedor (ID: $id)";

    $stmt = $pdo->prepare("DELETE FROM proveedores WHERE id = ?");
    $stmt->execute([$id]);

    // Accedemos a la sesión directamente
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    sendNotificationToAll(
        'Proveedor Eliminado 🗑️',
        "$nombreUsuario ha eliminado al proveedor: " . $nombre,
        $_SESSION['usuario_id']
    );

    echo json_encode(['message' => 'Proveedor eliminado exitosamente.']);
}