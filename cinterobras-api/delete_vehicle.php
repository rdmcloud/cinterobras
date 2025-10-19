<?php
// delete_vehicle.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(); }

require_once 'db_connect.php';

 $data = json_decode(file_get_contents("php://input"));
 $id = $data->id;

if (!$id) {
    http_response_code(400);
    echo json_encode(['message' => 'Falta el ID del vehículo.']);
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM vehiculos WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['message' => 'Vehículo eliminado correctamente.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error al eliminar el vehículo.', 'error' => $e->getMessage()]);
}
?>