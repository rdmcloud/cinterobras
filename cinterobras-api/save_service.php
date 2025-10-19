<?php
// save_service.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

require_once 'db_connect.php';
require_once 'vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// === 1. Validar token ===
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
    $user_id = $decoded->data->id;
    $user_role_id = $decoded->data->role_id;
    $user_name = $decoded->data->name ?? 'Usuario';
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['message' => 'Token inválido o expirado.']);
    exit();
}

// === 2. Obtener datos del servicio ===
$data = json_decode(file_get_contents("php://input"));

$vehicle_id = $data->vehicle_id ?? null;
$description = trim($data->description ?? '');
$km = isset($data->km) ? (int)$data->km : null;
$date = $data->date ?? date('Y-m-d');

if (!$vehicle_id || empty($description) || $km === null || $km < 0) {
    http_response_code(400);
    echo json_encode(['message' => 'Faltan datos obligatorios: vehículo, descripción y kilometraje.']);
    exit();
}

try {
    // === 3. Verificar permisos sobre el vehículo ===
    if ($user_role_id !== 3) {
        // Solo Super Admin puede registrar en cualquier vehículo
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE id = ? AND current_user_id = ?");
        $stmt->execute([$vehicle_id, $user_id]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['message' => 'No puedes registrar un servicio en este vehículo.']);
            exit();
        }
    }

    // === 4. Insertar el servicio en la tabla `vehicle_history` ===
    $stmt = $pdo->prepare("
        INSERT INTO vehicle_history (vehicle_id, user_id, action, description, km, action_date)
        VALUES (?, ?, 'service', ?, ?, ?)
    ");
    $stmt->execute([$vehicle_id, $user_id, $description, $km, $date]);

    http_response_code(200);
    echo json_encode([
        'message' => 'Servicio registrado correctamente.',
        'success' => true
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'message' => 'Error al registrar el servicio.',
        'error' => $e->getMessage()
    ]);
}
?>