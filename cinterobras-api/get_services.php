<?php
// get_services.php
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

// === 2. Obtener ID del vehículo desde la URL (query string) ===
if (!isset($_GET['vehicle_id'])) {
    http_response_code(400);
    echo json_encode(['message' => 'ID de vehículo no especificado.']);
    exit();
}

$vehicle_id = (int)$_GET['vehicle_id'];

try {
    // === 3. Verificar permisos sobre el vehículo ===
    if ($user_role_id !== 3) {
        // Solo Super Admin puede ver historial de cualquier vehículo
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE id = ? AND current_user_id = ?");
        $stmt->execute([$vehicle_id, $user_id]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['message' => 'No tienes permiso para ver el historial de este vehículo.']);
            exit();
        }
    }

    // === 4. Obtener historial desde `vehicle_history` ===
    $stmt = $pdo->prepare("
        SELECT 
            vh.*, 
            u.name as user_name,
            CASE 
                WHEN vh.action = 'km_update' THEN 'Actualización de Kilometraje'
                WHEN vh.action = 'service' THEN 'Servicio Técnico'
                ELSE 'Otro'
            END as action_label
        FROM vehicle_history vh
        LEFT JOIN users u ON vh.user_id = u.id
        WHERE vh.vehicle_id = ?
        ORDER BY vh.action_date DESC, vh.id DESC
    ");
    $stmt->execute([$vehicle_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode([
        'message' => 'Historial obtenido con éxito',
        'data' => $history
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'message' => 'Error al obtener el historial.',
        'error' => $e->getMessage()
    ]);
}
?>