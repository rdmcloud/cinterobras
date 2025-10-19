<?php
// update_km.php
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

// === 2. Obtener datos ===
$data = json_decode(file_get_contents("php://input"));

$id = $data->id ?? null;
$newKm = isset($data->newKm) ? (int)$data->newKm : null;
$date = $data->date ?? date('Y-m-d');
$observations = trim($data->observations ?? '');

if (!$id || $newKm === null || $newKm < 0) {
    http_response_code(400);
    echo json_encode(['message' => 'Datos inválidos: se requiere ID y kilometraje válido.']);
    exit();
}

try {
    // Verificar que el vehículo exista y pertenezca al usuario (si no es admin)
    if ($user_role_id !== 3) {
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE id = ? AND current_user_id = ?");
        $stmt->execute([$id, $user_id]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['message' => 'No puedes actualizar este vehículo.']);
            exit();
        }
    }

    // Registrar en vehicle_history
    $stmt = $pdo->prepare("
        INSERT INTO vehicle_history (vehicle_id, user_id, action, km, observations, action_date)
        VALUES (?, ?, 'km_update', ?, ?, NOW())
    ");
    $stmt->execute([$id, $user_id, $newKm, $observations]);

    // Actualizar KM en vehicles
    $stmt = $pdo->prepare("UPDATE vehicles SET km = ? WHERE id = ?");
    $stmt->execute([$newKm, $id]);

    http_response_code(200);
    echo json_encode(['message' => 'Kilometraje actualizado correctamente.']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error al actualizar el kilometraje.', 'error' => $e->getMessage()]);
}
?>