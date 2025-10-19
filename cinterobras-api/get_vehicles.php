<?php
// get_vehicles.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(); }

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
    $user_id = $decoded->data->id;
    $user_role_id = $decoded->data->role_id;
} catch (Exception $e) { 
    http_response_code(401); 
    echo json_encode(['message' => 'Token inválido o expirado.']); 
    exit(); 
}

try {
    if ($user_role_id == 3) {
        // Super Admin: ve todos los vehículos
        $stmt = $pdo->prepare("SELECT v.*, u.name as assigned_user_name FROM vehicles v LEFT JOIN users u ON v.current_user_id = u.id ORDER BY v.license_plate");
        $stmt->execute();
    } else {
        // PM (1) o Supervisor (2): solo los asignados a su user_id
        $stmt = $pdo->prepare("SELECT v.*, u.name as assigned_user_name FROM vehicles v LEFT JOIN users u ON v.current_user_id = u.id WHERE v.current_user_id = ? ORDER BY v.license_plate");
        $stmt->execute([$user_id]);
    }
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    http_response_code(200);
    echo json_encode(['message' => 'Vehículos obtenidos con éxito', 'data' => $vehicles]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error del servidor.', 'error' => $e->getMessage()]);
}
?>