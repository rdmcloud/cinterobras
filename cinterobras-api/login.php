<?php
// login.php - Versión Limpia y Corregida

// Cabeceras para permitir la comunicación con tu frontend (CORS)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Responde a las peticiones pre-vuelo (preflight) de CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluimos los archivos necesarios
require_once 'db_connect.php';
require_once 'vendor/autoload.php';

// Usamos las clases de la librería JWT
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Obtenemos los datos enviados desde el frontend (en formato JSON)
 $data = json_decode(file_get_contents("php://input"));

// Verificamos que nos hayan enviado usuario y contraseña
if (!isset($data->username) || !isset($data->password)) {
    http_response_code(400); // Bad Request
    echo json_encode(['message' => 'Faltan el usuario o la contraseña.']);
    exit();
}

 $username = $data->username;
 $password = $data->password;

try {
    // 1. Buscar al usuario en la base de datos
    $stmt = $pdo->prepare("SELECT id, name, username, password_hash, role_id, active FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Verificar si el usuario existe y está activo
    if (!$user || !$user['active']) {
        http_response_code(401); // Unauthorized
        echo json_encode(['message' => 'Credenciales inválidas o usuario inactivo.']);
        exit();
    }

    // 3. Verificar la contraseña (comparar la contraseña enviada con el hash guardado)
    if (password_verify($password, $user['password_hash'])) {
        
        // Si la contraseña es correcta, creamos el token JWT
        $secret_key = getenv('JWT_SECRET_KEY') ?: 'pEjemploDeClaveMuyLargaYComplicadaQueNadiePodraAdivinar1234567890+/==';
        $issuer_claim = "cinterobras";
        $audience_claim = "cinterobras_users";
        $issuedat_claim = time(); 
        $expire_claim = $issuedat_claim + 3600; // El token expira en 1 hora

        $payload = [
            'iss' => $issuer_claim,
            'aud' => $audience_claim,
            'iat' => $issuedat_claim,
            'exp' => $expire_claim,
            'data' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'role_id' => $user['role_id']
            ]
        ];

        $jwt = JWT::encode($payload, $secret_key, 'HS256');

        // 4. Enviar una respuesta de éxito con el token y los datos del usuario
        http_response_code(200);
        echo json_encode([
            'message' => 'Login exitoso',
            'token' => $jwt,
            'user' => $payload['data']
        ]);

    } else {
        // Si la contraseña no coincide
        http_response_code(401);
        echo json_encode(['message' => 'Credenciales inválidas.']);
    }

} catch (Exception $e) {
    // Si ocurre cualquier error en el servidor
    http_response_code(500);
    echo json_encode(['message' => 'Error del servidor.', 'error' => $e->getMessage()]);
}
?>