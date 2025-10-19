<?php
// save_vehicle.php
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
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['message' => 'Token inválido o expirado.']);
    exit();
}

// === 2. Obtener datos ===
$data = json_decode(file_get_contents("php://input"));

if (!$data) {
    http_response_code(400);
    echo json_encode(['message' => 'Datos inválidos.']);
    exit();
}

$id = $data->id ?? null;
$isEditing = !empty($id);

$make = trim($data->make ?? '');
$model = trim($data->model ?? '');
$license_plate = trim($data->license_plate ?? '');
$year = (int)($data->year ?? 0);
$km = (int)($data->km ?? 0);
$vtv = !empty($data->vtv) ? $data->vtv : null;
$license = !empty($data->license) ? $data->license : null;
$extinguisher = !empty($data->extinguisher) ? $data->extinguisher : null;
$status = $data->status ?? 'disponible';
$assigned_user_id = isset($data->assigned_user_id) ? (int)$data->assigned_user_id : null;
$last_oil_change_km = isset($data->last_oil_change_km) && $data->last_oil_change_km !== '' ? (int)$data->last_oil_change_km : null;
$next_oil_change_km = isset($data->next_oil_change_km) && $data->next_oil_change_km !== '' ? (int)$data->next_oil_change_km : null;

// Validaciones básicas
if (empty($make) || empty($model) || empty($license_plate) || $year < 1900 || $km < 0) {
    http_response_code(400);
    echo json_encode(['message' => 'Faltan datos obligatorios o son inválidos.']);
    exit();
}

try {
    if ($isEditing) {
        // Verificar permisos
        if ($user_role_id !== 3) {
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE id = ? AND current_user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['message' => 'No puedes editar este vehículo.']);
                exit();
            }
        }

        $sql = "UPDATE vehicles SET make=?, model=?, license_plate=?, year=?, km=?, vtv=?, license=?, extinguisher=?, status=?, current_user_id=?, last_oil_change_km=?, next_oil_change_km=? WHERE id=?";
        $params = [$make, $model, $license_plate, $year, $km, $vtv, $license, $extinguisher, $status, $assigned_user_id, $last_oil_change_km, $next_oil_change_km, $id];
        $message = "Vehículo actualizado correctamente.";
    } else {
        // Solo Super Admin puede crear vehículos
        if ($user_role_id !== 3) {
            http_response_code(403);
            echo json_encode(['message' => 'Solo el administrador puede crear vehículos.']);
            exit();
        }

        $sql = "INSERT INTO vehicles (make, model, license_plate, year, km, vtv, license, extinguisher, status, current_user_id, last_oil_change_km, next_oil_change_km) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [$make, $model, $license_plate, $year, $km, $vtv, $license, $extinguisher, $status, $assigned_user_id, $last_oil_change_km, $next_oil_change_km];
        $message = "Vehículo creado correctamente.";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    http_response_code(200);
    echo json_encode(['message' => $message, 'success' => true]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error al guardar el vehículo.', 'error' => $e->getMessage()]);
}
?>