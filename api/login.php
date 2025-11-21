<?php
session_start();
require_once 'conexion.php'; // Incluye la conexión a la base de datos ($pdo)

// 1. Verificar que la petición sea de tipo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    die(json_encode(['error' => 'Método no permitido']));
}

// 2. Validar que los datos no estén vacíos
if (empty($_POST['email']) || empty($_POST['password'])) {
    // Redirigir de vuelta al login con un mensaje de error
    header('Location: ../index.php?error=1');
    exit();
}

// 3. Limpiar y obtener los datos
$email = trim($_POST['email']);
$password = $_POST['password'];

try {
    // 4. Buscar al usuario en la base de datos por su email
    $stmt = $pdo->prepare("SELECT id, nombre, password FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // 5. Verificar si el usuario existe Y si la contraseña es correcta
    if ($user && password_verify($password, $user['password'])) {
        // ¡Inicio de sesión exitoso!

        // 6. Regenerar el ID de sesión por seguridad
        session_regenerate_id(true);

        // 7. Generar un nuevo token CSRF
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // 8. Guardar los datos del usuario en la sesión
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario_nombre'] = $user['nombre'];

        // 9. Redirigir al dashboard
        header('Location: ../dashboard.php');
        exit();
    } else {
        // Si el usuario no existe o la contraseña es incorrecta
        header('Location: ../index.php?error=1');
        exit();
    }

} catch (PDOException $e) {
    // Manejar errores de la base de datos
    // En producción, aquí registrarías el error en un log
    header('Location: ../index.php?error=2'); // Error genérico
    exit();
}
