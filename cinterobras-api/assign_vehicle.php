<?php
session_start();
require_once 'db.php';

 $message = '';

// --- LÓGICA DE ASIGNACIÓN ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vehicle_id = $_POST['vehicle_id'];
    $new_user_id = $_POST['user_id'];

    // Usaremos una transacción para asegurar que todas las operaciones se completen
    $conn->begin_transaction();

    try {
        // 1. Cerrar el historial anterior para este vehículo
        $stmt_close_history = $conn->prepare("UPDATE vehicle_history SET unassigned_at = NOW() WHERE vehicle_id = ? AND unassigned_at IS NULL");
        $stmt_close_history->bind_param("i", $vehicle_id);
        $stmt_close_history->execute();
        $stmt_close_history->close();

        // 2. Asignar el nuevo propietario actual en la tabla vehicles
        $stmt_assign_vehicle = $conn->prepare("UPDATE vehicles SET current_user_id = ? WHERE id = ?");
        $stmt_assign_vehicle->bind_param("ii", $new_user_id, $vehicle_id);
        $stmt_assign_vehicle->execute();
        $stmt_assign_vehicle->close();

        // 3. Crear el nuevo registro en el historial
        $stmt_add_history = $conn->prepare("INSERT INTO vehicle_history (vehicle_id, user_id) VALUES (?, ?)");
        $stmt_add_history->bind_param("ii", $vehicle_id, $new_user_id);
        $stmt_add_history->execute();
        $stmt_add_history->close();

        // Si todo salió bien, confirmamos la transacción
        $conn->commit();
        $message = '<div class="alert alert-success">Vehículo asignado correctamente.</div>';

    } catch (Exception $e) {
        // Si algo falló, deshacemos todos los cambios
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error al asignar el vehículo: ' . $e->getMessage() . '</div>';
    }
}

// --- OBTENER LISTAS PARA EL FORMULARIO ---
 $users_result = $conn->query("SELECT id, username FROM users");
 $vehicles_result = $conn->query("SELECT id, make, model, license_plate FROM vehicles");

 $conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Asignar Vehículo</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h1>Asignar Vehículo a Usuario</h1>
        <a href="dashboard.php" class="btn btn-secondary mb-3">Volver al Dashboard</a>
        
        <?php echo $message; ?>

        <form action="assign_vehicle.php" method="POST">
            <div class="form-group">
                <label for="vehicle_id">Seleccionar Vehículo</label>
                <select name="vehicle_id" id="vehicle_id" class="form-control" required>
                    <option value="">-- Elige un vehículo --</option>
                    <?php while ($vehicle = $vehicles_result->fetch_assoc()): ?>
                        <option value="<?php echo $vehicle['id']; ?>">
                            <?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['license_plate'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="user_id">Seleccionar Usuario</label>
                <select name="user_id" id="user_id" class="form-control" required>
                    <option value="">-- Elige un usuario --</option>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                        <option value="<?php echo $user['id']; ?>">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Asignar Vehículo</button>
        </form>
    </div>
</body>
</html>