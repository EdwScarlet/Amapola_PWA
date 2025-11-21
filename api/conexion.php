<?php
// api/conexion.php

// --- Configuración de la Base de Datos ---
$db_host = 'localhost';     // Servidor de la base de datos
$db_user = 'root';          // Usuario de la base de datos (por defecto en XAMPP)
$db_pass = '';              // Contraseña (por defecto en XAMPP es vacía)
$db_name = 'reposteria_db'; // Nombre de la base de datos que creaste

// --- Crear la Conexión ---
try {
    // Usamos PDO para una conexión más segura y moderna
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);

    // Configurar PDO para que lance excepciones en caso de error
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Opcional: Configurar para que los resultados se obtengan como arrays asociativos
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Si la conexión falla, detenemos la ejecución y mostramos un error genérico
    // En un entorno de producción, registrarías el error en un archivo en lugar de mostrarlo
    http_response_code(500); // Internal Server Error
    die(json_encode(['error' => 'Error de conexión a la base de datos.']));
}