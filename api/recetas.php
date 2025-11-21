<?php
// api/recetas.php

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
    if (!isset($_GET['producto_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Se requiere el ID del producto.']);
        return;
    }

    $producto_id = $_GET['producto_id'];
    $sql = "SELECT r.id, r.cantidad, i.nombre as ingrediente_nombre, i.unidad_medida
            FROM recetas r
            JOIN ingredientes i ON r.ingrediente_id = i.id
            WHERE r.producto_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$producto_id]);
    echo json_encode($stmt->fetchAll());
}

// Función auxiliar para obtener nombres para las notificaciones
function getRecipeNames($pdo, $producto_id, $ingrediente_id) {
    $stmt_prod = $pdo->prepare("SELECT nombre FROM productos WHERE id = ?");
    $stmt_prod->execute([$producto_id]);
    $prod_nombre = $stmt_prod->fetchColumn() ?: 'producto desconocido';

    $stmt_ing = $pdo->prepare("SELECT nombre FROM ingredientes WHERE id = ?");
    $stmt_ing->execute([$ingrediente_id]);
    $ing_nombre = $stmt_ing->fetchColumn() ?: 'ingrediente desconocido';
    
    return ['producto' => $prod_nombre, 'ingrediente' => $ing_nombre];
}

// CORREGIDO: La función solo recibe $pdo
function handle_post($pdo) { 
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['producto_id']) || empty($data['ingrediente_id']) || !isset($data['cantidad'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Producto, ingrediente y cantidad son obligatorios.']);
        return;
    }
    
    // ... (Lógica de duplicados se mantiene) ...
    $stmt = $pdo->prepare("SELECT id FROM recetas WHERE producto_id = ? AND ingrediente_id = ?");
    $stmt->execute([$data['producto_id'], $data['ingrediente_id']]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['error' => 'Este ingrediente ya existe en la receta.']);
        return;
    }

    $sql = "INSERT INTO recetas (producto_id, ingrediente_id, cantidad) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['producto_id'],
        $data['ingrediente_id'],
        $data['cantidad']
    ]);
    
    $lastId = $pdo->lastInsertId();

    // --- AÑADIDO (accediendo a la sesión directamente) ---
    $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
    $names = getRecipeNames($pdo, $data['producto_id'], $data['ingrediente_id']);
    sendNotificationToAll(
        'Receta Actualizada 📋',
        "$nombreUsuario añadió '{$names['ingrediente']}' a la receta de '{$names['producto']}'.",
        $_SESSION['usuario_id']
    );
    // --- FIN ---

    http_response_code(201);
    echo json_encode(['id' => $lastId, 'message' => 'Ingrediente añadido a la receta.']);
}

// CORREGIDO: La función solo recibe $pdo
function handle_put($pdo) { 
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['id']) || !isset($data['cantidad'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de receta y cantidad son obligatorios.']);
        return;
    }

    $stmt_get = $pdo->prepare("SELECT producto_id, ingrediente_id FROM recetas WHERE id = ?");
    $stmt_get->execute([$data['id']]);
    $ids = $stmt_get->fetch();

    $sql = "UPDATE recetas SET cantidad = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['cantidad'], $data['id']]);

    // --- AÑADIDO (accediendo a la sesión directamente) ---
    if ($ids) {
        $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
        $names = getRecipeNames($pdo, $ids['producto_id'], $ids['ingrediente_id']);
         sendNotificationToAll(
            'Receta Actualizada ✍️',
            "$nombreUsuario actualizó la cantidad de '{$names['ingrediente']}' en '{$names['producto']}'.",
            $_SESSION['usuario_id']
        );
    }
    // --- FIN ---

    echo json_encode(['message' => 'Cantidad actualizada exitosamente.']);
}

// CORREGIDO: La función solo recibe $pdo
function handle_delete($pdo) { 
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Se requiere el ID de la receta.']);
        return;
    }
    
    $id = $_GET['id'];

    $stmt_get = $pdo->prepare("SELECT producto_id, ingrediente_id FROM recetas WHERE id = ?");
    $stmt_get->execute([$id]);
    $ids = $stmt_get->fetch();

    $stmt = $pdo->prepare("DELETE FROM recetas WHERE id = ?");
    $stmt->execute([$id]);

    // --- AÑADIDO (accediendo a la sesión directamente) ---
    if ($ids) {
        $nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Alguien';
        $names = getRecipeNames($pdo, $ids['producto_id'], $ids['ingrediente_id']);
         sendNotificationToAll(
            'Receta Actualizada 🗑️',
            "$nombreUsuario quitó '{$names['ingrediente']}' de la receta de '{$names['producto']}'.",
            $_SESSION['usuario_id']
        );
    }
    // --- FIN ---

    echo json_encode(['message' => 'Ingrediente eliminado de la receta.']);
}
?>