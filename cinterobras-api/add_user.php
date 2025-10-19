<?php
// add_user.php

// CABECERAS CORS - ¡DEBEN IR AL PRINCIPIO DEL ARCHIVO!
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Permite peticiones desde cualquier origen (para desarrollo)
header('Access-Control-Allow-Methods: POST, OPTIONS'); // Permite los métodos POST y OPTIONS
header('Access-Control-Allow-Headers: Content-Type, Authorization'); // Permite estas cabeceras en la petición

// Responde a las peticiones pre-vuelo (preflight) de CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluimos los archivos necesarios
require_once 'db_connect.php';
require_once 'vendor/autoload.php';

// Usamos las clases de la librería JWT (aunque no se usan aquí, es buena práctica tenerlas)
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Obtenemos los datos enviados desde el frontend (en formato JSON)
 $data = json_decode(file_get_contents("php://input"));

// Verificamos que nos hayan enviado todos los datos necesarios
if (!isset($data->name) || !isset($data->username) || !isset($data->password) || !isset($data->role)) {
    http_response_code(400); // Bad Request
    echo json_encode(['message' => 'Faltan datos requeridos (nombre, usuario, contraseña, rol).']);
    exit();
}

 $name = trim($data->name);
 $username = trim($data->username);
 $password = $data->password;
 $role = $data->role;

// Validar que el rol sea válido
if (!in_array($role, ['pm', 'supervisor'])) {
    http_response_code(400);
    echo json_encode(['message' => 'Rol no válido.']);
    exit();
}

try {
    // 1. Verificar si el nombre de usuario ya existe en la base de datos
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['message' => 'El nombre de usuario ya está en uso.']);
        exit();
    }

    // 2. Hashear la contraseña de forma segura
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // 3. Insertar el nuevo usuario en la base de datos
    $stmt = $pdo->prepare("INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $username, $password_hash, $role])) {
        http_response_code(201); // Created
        echo json_encode(['message' => 'Usuario creado exitosamente.']);
    } else {
        http_response_code(500);
        echo json_encode(['message' => 'No se pudo crear el usuario.']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error del servidor.', 'error' => $e->getMessage()]);
}
?>