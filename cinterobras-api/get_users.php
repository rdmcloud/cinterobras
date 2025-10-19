<?php
// get_users.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

require_once 'db_connect.php';
require_once 'vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Token no proporcionado.']);
    exit();
}

$jwt = str_replace('Bearer ', '', $headers['Authorization']);
$secret_key = getenv('JWT_SECRET_KEY') ?: 'pEjemploDeClaveMuyLargaYComplicadaQueNadiePodraAdivinar1234567890+/==';

try {
    $decoded = JWT::decode($jwt, new Key($secret_key, 'HS256'));
    $user_role_id = $decoded->data->role_id;

    if ($user_role_id != 3) {
        http_response_code(403);
        echo json_encode(['message' => 'Solo el administrador puede acceder a esta información.']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE active = 1 ORDER BY name ASC");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode([
        'message' => 'Usuarios obtenidos con éxito',
        'data' => $users
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['message' => 'Token inválido o expirado.', 'error' => $e->getMessage()]);
}
?>