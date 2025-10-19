<?php
session_start();
require_once 'db.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Obtener el ID del vehículo desde la URL y validarlo
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    echo "ID de vehículo no válido.";
    exit;
}
 $vehicle_id = $_GET['id'];

// Consulta para obtener el historial, uniendo las tres tablas
 $stmt = $conn->prepare("
    SELECT 
        vh.assigned_at, 
        vh.unassigned_at, 
        u.username, 
        v.make, 
        v.model, 
        v.license_plate
    FROM vehicle_history vh
    JOIN users u ON vh.user_id = u.id
    JOIN vehicles v ON vh.vehicle_id = v.id
    WHERE vh.vehicle_id = ?
    ORDER BY vh.assigned_at DESC
");
 $stmt->bind_param("i", $vehicle_id);
 $stmt->execute();
 $history = $stmt->get_result();
 $stmt->close();
 $conn->close();

// Obtener info del vehículo para el título
 $vehicle_info = $history->fetch_assoc();
 $history->data_seek(0); // Reiniciar el puntero del resultado para poder usarlo de nuevo en el bucle
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial del Vehículo</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <a href="dashboard.php" class="btn btn-secondary mb-3">Volver al Dashboard</a>
        
        <?php if ($vehicle_info): ?>
            <h1>Historial de: <?php echo htmlspecialchars($vehicle_info['make'] . ' ' . $vehicle_info['model']); ?></h1>
            <p class="lead">Matrícula: <?php echo htmlspecialchars($vehicle_info['license_plate']); ?></p>
            
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Propietario</th>
                        <th>Fecha de Asignación</th>
                        <th>Fecha de Desasignación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo date('d-m-Y H:i', strtotime($row['assigned_at'])); ?></td>
                            <td>
                                <?php 
                                if ($row['unassigned_at'] === null) {
                                    echo '<span class="badge badge-success">Propietario Actual</span>';
                                } else {
                                    echo date('d-m-Y H:i', strtotime($row['unassigned_at']));
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No se encontró historial para este vehículo.</p>
        <?php endif; ?>
    </div>
</body>
</html>