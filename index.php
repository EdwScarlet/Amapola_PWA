<?php
// Inicia la sesión para poder manejar variables de sesión y mensajes de error.
session_start();

// Si el usuario ya está logueado, redirigir al dashboard.
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error_msg = '';
// Si la URL tiene un parámetro 'error', muestra un mensaje.
if (isset($_GET['error'])) {
    $error_msg = 'El correo electrónico o la contraseña son incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - Gestor Amapola</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#F26522">
</head>
<body class="bg-brand-cream font-sans flex items-center justify-center min-h-screen py-12 px-4">

    <div class="w-full max-w-md bg-white p-8 rounded-xl border border-brand-brown shadow-lg">
        <div class="text-center mb-8">
            <h1 class="font-serif-display text-3xl sm:text-4xl font-bold text-brand-brown mb-2">Acceso Admin</h1>
            <p class="text-gray-600">Bienvenido al panel de administración de Amapola.</p>
        </div>

        <?php if ($error_msg): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error_msg); ?></span>
            </div>
        <?php endif; ?>

        <!-- El formulario ahora apunta al script de la API -->
        <form action="api/login.php" method="POST">
            <div class="mb-4">
                <label for="email" class="block text-brand-brown text-sm font-bold mb-2">Correo Electrónico</label>
                <!-- Cambiado a type="email" para validación del navegador -->
                <input type="email" id="email" name="email"
                       placeholder="admin@amapola.com"
                       class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-brand-accent-light focus:border-transparent transition duration-200"
                       required>
            </div>

            <div class="mb-6">
                <label for="password" class="block text-brand-brown text-sm font-bold mb-2">Contraseña</label>
                <input type="password" id="password" name="password"
                       placeholder="admin123"
                       class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 mb-3 leading-tight focus:outline-none focus:ring-2 focus:ring-brand-accent-light focus:border-transparent transition duration-200"
                       required>
            </div>

            <div class="flex items-center justify-between">
                <!-- Cambiado de <a> a <button type="submit"> para enviar el formulario -->
                <button type="submit" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-3 px-6 rounded-full focus:outline-none focus:shadow-outline w-full transition duration-300 transform hover:scale-105 text-center">
                    Iniciar Sesión
                </button>
            </div>
        </form>
        <div class="text-center mt-6">
            <!-- El enlace ahora apunta a la carpeta de la landing page -->
            <a href="landing/" class="inline-block align-baseline font-bold text-sm text-brand-brown hover:text-brand-accent transition duration-300">
                ← Volver a la página principal
            </a>
        </div>
    </div>

</body>
</html>
