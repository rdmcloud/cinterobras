<?php
// =============================================================================
// BLOQUE DE LÓGICA PHP (VERSIÓN JWT)
// =============================================================================
require_once 'db_connect.php'; // Asegúrate que este nombre sea correcto
require_once 'vendor/autoload.php'; // Carga la librería de JWT

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Clave secreta (debe ser idéntica a la de login.php)
 $secret_key = 'pEjemploDeClaveMuyLargaYComplicadaQueNadiePodraAdivinar1234567890+/==';

 $user = null;
 $vehicle = null;

// 1. Obtener y validar el token desde la URL
 $token = $_GET['token'] ?? '';

if (empty($token)) {
    // No hay token, redirigir al login
    header('Location: index.html');
    exit;
}

try {
    // 2. Decodificar el token
    $decoded = JWT::decode($token, new Key($secret_key, 'HS256'));
    $user_data = (array) $decoded->data;
    $user_id = $user_data['id'];
    $username = $user_data['name'];
    $user_role = $user_data['role'];

    // 3. Si el token es válido, obtener los datos del vehículo
    $stmt = $conn->prepare("SELECT id, make, model, year, license_plate FROM vehicles WHERE current_user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $vehicle = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    // El token es inválido o ha expirado
    // En un caso real, aquí podrías borrar el token del almacenamiento del cliente
    header('Location: index.html?error=invalid_token');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinterobras · Portal Interno</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ... (Pega aquí todo el CSS que ya tenías, no cambia) ... */
        :root { --color-primary: #1A4B8A; --color-primary-light: #285EA8; --color-primary-dark: #153A6B; --color-accent: #3B82F6; --color-text-dark: #1F2937; --color-text-medium: #4B5563; --color-text-light: #6B7280; --color-background-light: #F9FAFB; --color-background-surface: #FFFFFF; --color-sidebar-bg: #F3F4F6; --color-hover: #F0F4F8; --color-border: #E5E7EB; --color-border-hover: #D1D5DB; --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05); --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.04); --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); --shadow-card-hover: 0 12px 24px -8px rgba(26, 75, 138, 0.18); --font-family: 'Inter', 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; --font-weight-normal: 400; --font-weight-medium: 500; --font-weight-semibold: 600; --font-weight-bold: 700; --spacing-xs: 0.25rem; --spacing-sm: 0.5rem; --spacing-md: 1rem; --spacing-lg: 1.5rem; --spacing-xl: 2rem; --spacing-2xl: 3rem; --radius-sm: 6px; --radius-md: 10px; --radius-lg: 14px; --radius-xl: 20px; --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1); --transition-base: 250ms cubic-bezier(0.4, 0, 0.2, 1); --transition-smooth: 350ms cubic-bezier(0.4, 0, 0.2, 1); }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: var(--font-family); background-color: var(--color-background-light); color: var(--color-text-dark); line-height: 1.6; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
        .app-container { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, var(--color-sidebar-bg) 0%, #FAFBFC 100%); padding: var(--spacing-lg) 0; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 2px 0 12px rgba(0, 0, 0, 0.04); position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: transparent; }
        .sidebar::-webkit-scrollbar-thumb { background: var(--color-border); border-radius: 10px; }
        .logo-area { padding: 0 var(--spacing-lg) var(--spacing-xl); text-align: center; }
        .logo-text { font-size: 1.35rem; font-weight: var(--font-weight-bold); background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; text-transform: uppercase; letter-spacing: 0.5px; }
        .user-info { padding: 0 var(--spacing-lg); margin-bottom: var(--spacing-lg); }
        .user-card { background: linear-gradient(135deg, rgba(26, 75, 138, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%); border-radius: var(--radius-md); padding: 12px; display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 40px; height: 40px; background: var(--color-primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .user-details h4 { font-size: 0.9rem; color: var(--color-text-dark); font-weight: var(--font-weight-semibold); }
        .user-role { font-size: 0.75rem; color: var(--color-text-medium); background: white; padding: 2px 8px; border-radius: 12px; display: inline-block; margin-top: 2px; }
        .main-nav { flex-grow: 1; padding: 0 var(--spacing-md); }
        .nav-item { display: flex; align-items: center; padding: 12px 16px; margin-bottom: 4px; color: var(--color-text-medium); text-decoration: none; font-weight: var(--font-weight-medium); font-size: 0.95rem; border-radius: var(--radius-md); transition: all var(--transition-base); position: relative; overflow: hidden; }
        .nav-item::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--color-primary); transform: scaleY(0); transition: transform var(--transition-base); }
        .nav-item i { margin-right: 12px; width: 20px; font-size: 1.1rem; color: var(--color-text-light); transition: color var(--transition-base); }
        .nav-item:hover { background-color: var(--color-hover); color: var(--color-text-dark); transform: translateX(2px); }
        .nav-item:hover i { color: var(--color-primary); }
        .nav-item.active { background: linear-gradient(90deg, rgba(26, 75, 138, 0.08) 0%, transparent 100%); color: var(--color-primary); font-weight: var(--font-weight-semibold); }
        .nav-item.active::before { transform: scaleY(1); }
        .nav-item.active i { color: var(--color-primary); }
        .nav-divider { height: 1px; background: var(--color-border); margin: var(--spacing-md) var(--spacing-lg); }
        .btn-logout { display: flex; align-items: center; padding: 12px 16px; margin: 0 var(--spacing-md); color: #DC2626; background: transparent; border: 1px solid var(--color-border); border-radius: var(--radius-md); font-weight: var(--font-weight-medium); font-size: 0.95rem; cursor: pointer; transition: all var(--transition-base); }
        .btn-logout i { margin-right: 12px; }
        .btn-logout:hover { background: #FEE2E2; border-color: #DC2626; }
        .menu-toggle { display: none; position: fixed; top: 20px; left: 20px; z-index: 1001; background: var(--color-primary); color: white; border: none; padding: 12px; border-radius: var(--radius-md); cursor: pointer; box-shadow: var(--shadow-lg); transition: all var(--transition-base); }
        .menu-toggle:hover { transform: scale(1.05); }
        .menu-toggle i { font-size: 1.2rem; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.5); z-index: 999; }
        .content-area { flex-grow: 1; padding: var(--spacing-xl) var(--spacing-2xl); background-color: var(--color-background-surface); overflow-x: hidden; }
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-2xl); padding-bottom: var(--spacing-lg); border-bottom: 2px solid var(--color-border); }
        .page-title { font-size: 2rem; font-weight: var(--font-weight-bold); color: var(--color-text-dark); letter-spacing: -0.02em; display: flex; align-items: center; gap: 12px; }
        .page-title::before { content: ''; width: 5px; height: 32px; background: linear-gradient(180deg, var(--color-primary), var(--color-accent)); border-radius: 10px; }
        .header-actions { display: flex; align-items: center; gap: var(--spacing-md); }
        .search-box { position: relative; }
        .search-box input { padding: 10px 16px 10px 42px; border: 1.5px solid var(--color-border); border-radius: var(--radius-md); width: 280px; font-size: 0.9rem; background-color: var(--color-background-light); transition: all var(--transition-base); font-family: var(--font-family); }
        .search-box input:focus { outline: none; border-color: var(--color-primary); background-color: white; box-shadow: 0 0 0 3px rgba(26, 75, 138, 0.1); }
        .search-box input::placeholder { color: var(--color-text-light); }
        .search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--color-text-medium); font-size: 1rem; pointer-events: none; }
        .tools-group-title { font-size: 1.1rem; font-weight: var(--font-weight-semibold); color: var(--color-text-dark); margin: var(--spacing-xl) 0 var(--spacing-lg) 0; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 12px; position: relative; }
        .tools-group-title::before { content: ''; width: 4px; height: 24px; background: linear-gradient(180deg, var(--color-primary), var(--color-accent)); border-radius: 2px; box-shadow: 0 2px 8px rgba(26, 75, 138, 0.3); }
        .tools-group-title::after { content: ''; flex: 1; height: 2px; background: linear-gradient(90deg, var(--color-border) 0%, transparent 100%); }
        .category-count { font-size: 0.75rem; font-weight: var(--font-weight-medium); color: var(--color-text-light); background: var(--color-background-light); padding: 4px 10px; border-radius: 12px; text-transform: none; letter-spacing: normal; }
        .card-group { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--spacing-lg); margin-bottom: var(--spacing-2xl); }
        .tool-card { display: block; background: linear-gradient(135deg, #FFFFFF 0%, #FAFBFC 100%); padding: var(--spacing-xl); border-radius: var(--radius-lg); text-decoration: none; transition: all var(--transition-smooth); box-shadow: var(--shadow-sm); border: 1.5px solid var(--color-border); position: relative; overflow: hidden; }
        .tool-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, var(--color-primary) 0%, var(--color-accent) 100%); transform: scaleX(0); transform-origin: left; transition: transform var(--transition-smooth); }
        .tool-card:hover::before { transform: scaleX(1); }
        .tool-card:hover { transform: translateY(-6px) scale(1.02); box-shadow: var(--shadow-card-hover); border-color: var(--color-primary); }
        .card-icon { font-size: 2.5rem; color: var(--color-primary); margin-bottom: var(--spacing-md); display: inline-block; transition: all var(--transition-smooth); position: relative; }
        .tool-card:hover .card-icon { transform: scale(1.15) rotate(5deg); color: var(--color-accent); }
        .card-title { font-size: 1.25rem; font-weight: var(--font-weight-semibold); color: var(--color-text-dark); margin-bottom: var(--spacing-sm); transition: color var(--transition-base); line-height: 1.3; }
        .tool-card:hover .card-title { color: var(--color-primary); }
        .card-desc { font-size: 0.9rem; color: var(--color-text-medium); line-height: 1.6; }
        .footer { margin-top: var(--spacing-2xl); padding-top: var(--spacing-lg); border-top: 1px solid var(--color-border); text-align: center; color: var(--color-text-light); font-size: 0.85rem; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .tool-card { animation: fadeIn 0.5s ease-out backwards; }
        .tool-card:nth-child(1) { animation-delay: 0.05s; }
        .tool-card:nth-child(2) { animation-delay: 0.1s; }
        .tool-card:nth-child(3) { animation-delay: 0.15s; }
        .tool-card:nth-child(4) { animation-delay: 0.2s; }
        .tool-card:nth-child(5) { animation-delay: 0.25s; }
        .tool-card:nth-child(6) { animation-delay: 0.3s; }
        @media (max-width: 900px) { .menu-toggle { display: block; } .sidebar { position: fixed; left: -280px; top: 0; height: 100vh; z-index: 1000; transition: left var(--transition-smooth); width: 280px; } .sidebar.is-open { left: 0; box-shadow: var(--shadow-xl); } .sidebar-overlay.is-open { display: block; } .content-area { padding: var(--spacing-lg); padding-top: 80px; } .top-header { flex-direction: column; align-items: flex-start; gap: var(--spacing-md); } .header-actions { width: 100%; } .search-box input { width: 100%; } .card-group { grid-template-columns: 1fr; } .page-title { font-size: 1.5rem; } }
        .content-section { display: none; }
        .content-section.active { display: block; }
        .nav-item.restricted { display: none; }
        .role-badge { position: absolute; top: 10px; right: 10px; background: var(--color-primary); color: white; font-size: 0.7rem; padding: 3px 8px; border-radius: 12px; font-weight: var(--font-weight-medium); text-transform: uppercase; letter-spacing: 0.5px; }
        .role-badge.supervisor { background: var(--color-accent); }
        .access-restricted { background: #FEF3C7; border: 1px solid #F59E0B; border-radius: var(--radius-md); padding: var(--spacing-md); margin-bottom: var(--spacing-lg); display: flex; align-items: center; gap: var(--spacing-md); }
        .access-restricted i { color: #F59E0B; font-size: 1.2rem; }
        .access-restricted p { color: #92400E; font-size: 0.9rem; margin: 0; }
    </style>
</head>
<body>
    <div class="app-container">
        <button class="menu-toggle" id="menuToggle" aria-label="Abrir menú"><i class="fas fa-bars"></i></button>
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <aside class="sidebar" id="sidebar">
            <div>
                <div class="logo-area"><div class="logo-text">Cinterobras</div></div>
                <div class="user-info">
                    <div class="user-card">
                        <div class="user-avatar"><i class="fas fa-user"></i></div>
                        <div class="user-details">
                            <h4 id="userName"><?php echo htmlspecialchars($username); ?></h4>
                            <span class="user-role" id="userRole"><?php echo htmlspecialchars(ucfirst($user_role)); ?></span>
                        </div>
                    </div>
                </div>
                <nav class="main-nav">
                    <a href="#" class="nav-item restricted" data-section="pms" data-role="pm"><i class="fas fa-chart-line"></i><span>Área PMs</span></a>
                    <a href="#" class="nav-item restricted" data-section="gestion-usuarios" data-role="pm"><i class="fas fa-user-plus"></i><span>Gestión de Usuarios</span></a>
                    <a href="#" class="nav-item active" data-section="supervisores"><i class="fas fa-hard-hat"></i><span>Área Supervisores</span></a>
                    <div class="nav-divider"></div>
                    <a href="#" class="nav-item" data-section="comunes"><i class="fas fa-folder-open"></i><span>Recursos Comunes</span></a>
                    <a href="#"><i class="fas fa-question-circle"></i><span>Ayuda</span></a>
                </nav>
            </div>
            <div style="padding: 0 1rem;">
                <button class="btn-logout" id="btnLogout"><i class="fas fa-sign-out-alt"></i><span>Cerrar sesión</span></button>
            </div>
        </aside>

        <main class="content-area">
            <header class="top-header">
                <h1 class="page-title" id="pageTitle">Área Supervisores</h1>
                <div class="header-actions">
                    <div class="search-box"><i class="fas fa-search"></i><input type="search" id="searchInput" placeholder="Buscar herramientas..." autocomplete="off"></div>
                </div>
            </header>

            <!-- SECCIÓN PARA SUPERVISORES -->
            <div class="content-section active" id="section-supervisores">
                <h3 class="tools-group-title">Logística <span class="category-count">2 herramientas</span></h3>
                <div class="card-group">
                    <a href="#" class="tool-card" onclick="showVehicleSection(); return false;" data-keywords="vehículos logística movilidad supervisores"><span class="role-badge supervisor">Supervisor</span><i class="fas fa-truck card-icon"></i><h3 class="card-title">Vehículos</h3><p class="card-desc">Reservas, asignaciones y estado de vehículos.</p></a>
                    <a href="#reserva-alojamiento" class="tool-card" data-keywords="alojamiento hospedaje logística supervisores"><span class="role-badge supervisor">Supervisor</span><i class="fas fa-home card-icon"></i><h3 class="card-title">Reserva de Alojamiento</h3><p class="card-desc">Gestión de hospedaje en obra.</p></a>
                </div>
                <!-- ... (Pega aquí el resto de las secciones que tenías) ... -->
            </div>

            <!-- ========== SECCIÓN: MI VEHÍCULO ========== -->
            <div class="content-section" id="section-vehiculos">
                <div id="vehicle-details-container">
                    <!-- El contenido del vehículo se inyectará aquí con JavaScript -->
                </div>
            </div>

            <footer class="footer">© 2024 Cinterobras. Portal Interno</footer>
        </main>
    </div>

    <script>
        // PUENTE DE DATOS DE PHP A JAVASCRIPT
        const userVehicleData = <?php echo json_encode($vehicle); ?>;
        const currentUserRole = '<?php echo $user_role; ?>';

        // Función para mostrar la sección de vehículos
        function showVehicleSection() {
            document.querySelectorAll('.content-section').forEach(section => section.classList.remove('active'));
            document.querySelectorAll('.nav-item').forEach(item => item.classList.remove('active'));
            
            const vehicleSection = document.getElementById('section-vehiculos');
            vehicleSection.classList.add('active');
            document.getElementById('pageTitle').textContent = 'Mi Vehículo Asignado';

            const container = document.getElementById('vehicle-details-container');
            if (userVehicleData) {
                container.innerHTML = `
                    <h3 class="tools-group-title">Datos de tu Vehículo</h3>
                    <div class="card-group">
                        <div class="tool-card" style="cursor: default;">
                            <i class="fas fa-truck card-icon"></i>
                            <h3 class="card-title">${userVehicleData.make} ${userVehicleData.model}</h3>
                            <p class="card-desc"><strong>Año:</strong> ${userVehicleData.year}<br><strong>Matrícula:</strong> ${userVehicleData.license_plate}</p>
                            <a href="vehicle_history.php?id=${userVehicleData.id}" class="btn btn-info" style="margin-top: 1rem; text-decoration: none; display: inline-block; padding: 10px 15px; border-radius: var(--radius-md); background: var(--color-accent); color: white;"><i class="fas fa-history"></i> Ver Historial Completo</a>
                        </div>
                    </div>`;
            } else {
                container.innerHTML = `<div class="access-restricted"><i class="fas fa-car"></i><p>No tienes ningún vehículo asignado en este momento. Contacta a un administrador si crees que esto es un error.</p></div>`;
            }
        }

        // ... (El resto del JavaScript para menú, búsqueda, etc., puede permanecer igual) ...
        document.getElementById('btnLogout').addEventListener('click', function() {
            if (confirm('¿Estás seguro que deseas cerrar sesión?')) {
                window.location.replace('index.html');
            }
        });
    </script>
</body>
</html>