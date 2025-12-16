<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$auth->checkAccess(['dueño de local']);

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Obtener el local del dueño
$query = "SELECT codLocal, nombreLocal FROM locales WHERE codUsuario = :user_id AND estado = 'activo'";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$local = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$local) {
    header('Location: mis_promociones.php?error=no_local');
    exit();
}

$local_id = $local['codLocal'];
$local_nombre = $local['nombreLocal'];

// Obtener parámetros de filtro
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01'); // Primer día del mes
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
$filtro_promocion = $_GET['promocion'] ?? 'todas';

// Estadísticas generales (versión simplificada sin usos_promociones)
$stats = [
    'total_usos' => 0,
    'clientes_unicos' => 0,
    'usos_aceptados' => 0,
    'usos_rechazados' => 0,
    'usos_pendientes' => 0
];

// Estadísticas por promoción (versión simplificada)
$query_promociones = "SELECT 
    p.codPromo,
    p.textoPromo,
    p.estadoPromo,
    p.categoriaCliente,
    0 as total_usos,
    0 as usos_aceptados,
    0 as usos_rechazados,
    0 as usos_pendientes
    FROM promociones p
    WHERE p.codLocal = :local_id";

if ($filtro_promocion != 'todas') {
    $query_promociones .= " AND p.codPromo = :filtro_promocion";
}

$query_promociones .= " ORDER BY p.fechaCreacion DESC";

$stmt_promociones = $conn->prepare($query_promociones);
$stmt_promociones->bindParam(':local_id', $local_id);
if ($filtro_promocion != 'todas') {
    $stmt_promociones->bindParam(':filtro_promocion', $filtro_promocion);
}
$stmt_promociones->execute();
$promociones_stats = $stmt_promociones->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de promociones para el filtro
$query_lista_promociones = "SELECT codPromo, textoPromo FROM promociones 
                           WHERE codLocal = :local_id ORDER BY textoPromo";
$stmt_lista = $conn->prepare($query_lista_promociones);
$stmt_lista->bindParam(':local_id', $local_id);
$stmt_lista->execute();
$lista_promociones = $stmt_lista->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas por categoría de cliente (versión simplificada)
$query_categorias = "SELECT 
    p.categoriaCliente,
    0 as total_usos,
    0 as usos_aceptados
    FROM promociones p
    WHERE p.codLocal = :local_id
    GROUP BY p.categoriaCliente ORDER BY p.categoriaCliente";

$stmt_categorias = $conn->prepare($query_categorias);
$stmt_categorias->bindParam(':local_id', $local_id);
$stmt_categorias->execute();
$categorias_stats = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Estadísticas";
require_once '../includes/header-panel.php';
?>

<style>
    :root {
        --primary-purple: #8B5CF6;
        --secondary-purple: #A855F7;
        --accent-green: #10B981;
        --accent-blue: #3B82F6;
        --accent-orange: #F59E0B;
        --accent-red: #EF4444;
        --bg-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --card-bg: rgba(255, 255, 255, 0.95);
        --text-primary: #1F2937;
        --text-secondary: #6B7280;
        --border-color: rgba(255, 255, 255, 0.2);
        --shadow-soft: 0 4px 20px rgba(0, 0, 0, 0.1);
        --shadow-medium: 0 8px 30px rgba(0, 0, 0, 0.12);
    }

    body {
        background: var(--bg-gradient);
        min-height: 100vh;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    .main-content-panel {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
    }

    .dashboard-header {
        background: var(--card-bg);
        border-radius: 24px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
        border: 1px solid var(--border-color);
        backdrop-filter: blur(20px);
    }

    .store-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .store-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }

    .store-details h1 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin: 0;
    }

    .store-subtitle {
        color: var(--text-secondary);
        margin: 0.25rem 0 0 0;
        font-size: 0.875rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 1.75rem;
        box-shadow: var(--shadow-soft);
        border: 1px solid var(--border-color);
        backdrop-filter: blur(20px);
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-purple), var(--secondary-purple));
        border-radius: 20px 20px 0 0;
    }

    .stat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .stat-label {
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-secondary);
    }

    .stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.1rem;
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--text-primary);
        line-height: 1;
        margin-bottom: 0.5rem;
    }

    .stat-change {
        font-size: 0.8rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .stat-change.positive {
        color: var(--accent-green);
    }

    .filter-section {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
        border: 1px solid var(--border-color);
        backdrop-filter: blur(20px);
    }

    .filter-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        align-items: end;
    }

    .filter-group label {
        display: block;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .filter-select,
    .filter-input {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid rgba(139, 92, 246, 0.1);
        border-radius: 12px;
        background: white;
        font-size: 0.875rem;
        transition: all 0.2s ease;
    }

    .filter-select:focus,
    .filter-input:focus {
        outline: none;
        border-color: var(--primary-purple);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
    }

    .btn-filter {
        background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-filter:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
    }

    .content-section {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-soft);
        border: 1px solid var(--border-color);
        backdrop-filter: blur(20px);
    }

    .export-bar {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 1rem;
        margin-top: 1rem;
        align-items: center;
    }

    .export-btn {
        background: linear-gradient(135deg, var(--accent-blue), var(--primary-purple));
        color: #fff;
        border: none;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        justify-content: center;
    }

    .section-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 1.5rem;
    }

    .section-icon {
        width: 32px;
        height: 32px;
        background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 0.9rem;
    }

    .section-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin: 0;
    }

    .progress-container {
        margin-bottom: 1.5rem;
    }

    .progress-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .progress-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .progress-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
    }

    .progress-dot.accepted {
        background: var(--accent-green);
    }

    .progress-dot.rejected {
        background: var(--accent-red);
    }

    .progress-dot.pending {
        background: var(--accent-orange);
    }

    .progress-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-primary);
    }

    .progress-value {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-secondary);
    }

    .progress-bar {
        width: 100%;
        height: 8px;
        background: rgba(139, 92, 246, 0.1);
        border-radius: 4px;
        overflow: hidden;
        margin-top: 0.5rem;
    }

    .progress-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.6s ease;
    }

    .progress-fill.accepted {
        background: var(--accent-green);
    }

    .progress-fill.rejected {
        background: var(--accent-red);
    }

    .progress-fill.pending {
        background: var(--accent-orange);
    }

    .table-modern {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .table-modern thead th {
        background: rgba(139, 92, 246, 0.05);
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.875rem;
        color: var(--text-primary);
        border-bottom: 2px solid rgba(139, 92, 246, 0.1);
    }

    .table-modern thead th:first-child {
        border-radius: 12px 0 0 0;
    }

    .table-modern thead th:last-child {
        border-radius: 0 12px 0 0;
    }

    .table-modern tbody td {
        padding: 1rem;
        border-bottom: 1px solid rgba(139, 92, 246, 0.05);
        font-size: 0.875rem;
        color: var(--text-primary);
    }

    .table-modern tbody tr:hover {
        background: rgba(139, 92, 246, 0.02);
    }

    .badge-modern {
        padding: 0.375rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .badge-success {
        background: rgba(16, 185, 129, 0.1);
        color: var(--accent-green);
    }

    .badge-warning {
        background: rgba(245, 158, 11, 0.1);
        color: var(--accent-orange);
    }

    .badge-danger {
        background: rgba(239, 68, 68, 0.1);
        color: var(--accent-red);
    }

    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: var(--text-secondary);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    @media (max-width: 768px) {
        .main-content-panel {
            padding: 1rem;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .filter-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="main-content-panel">
    <!-- Header -->
    <div class="dashboard-header">
        <div class="store-info">
            <div class="store-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="store-details">
                <h1>Estadísticas</h1>
                <p class="store-subtitle"><?php echo htmlspecialchars($local_nombre); ?></p>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filter-section">
        <form method="GET" class="filter-row" id="filtrosForm" aria-label="Filtros de estadísticas">
            <div class="filter-group">
                <label><i class="fas fa-calendar"></i> Fecha Desde</label>
                <input type="date" name="fecha_desde" class="filter-select" value="<?= $fecha_desde ?>">
            </div>

            <div class="filter-group">
                <label><i class="fas fa-calendar"></i> Fecha Hasta</label>
                <input type="date" name="fecha_hasta" class="filter-select" value="<?= $fecha_hasta ?>">
            </div>

            <div class="filter-group">
                <label><i class="fas fa-tag"></i> Promoción</label>
                <select name="promocion" class="filter-select">
                    <option value="todas">Todas las promociones</option>
                    <?php foreach ($lista_promociones as $promo): ?>
                        <option value="<?= $promo['codPromo'] ?>" <?= $filtro_promocion == $promo['codPromo'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($promo['textoPromo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i> Aplicar
                </button>
            </div>
        </form>
        <div class="export-bar">
            <div>
                <label style="font-weight:600;">Tipo de reporte</label>
                <select id="tipoReporteDueno" class="filter-select" aria-label="Tipo de reporte">
                    <option value="promociones">Promociones</option>
                    <option value="usos">Usos de Promociones</option>
                </select>
            </div>
            <div>
                <label style="font-weight:600;">Columnas</label>
                <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" value="Promoción" checked> <span>Promoción</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" value="Local" checked> <span>Local</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" value="Categoría" checked> <span>Categoría</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" value="Estado" checked> <span>Estado</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" value="Desde" checked> <span>Desde</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" value="Hasta" checked> <span>Hasta</span>
                    </label>
                    <label class="form-check usos-only" style="display:none;">
                        <input class="form-check-input" type="checkbox" value="Fecha"> <span>Fecha</span>
                    </label>
                    <label class="form-check usos-only" style="display:none;">
                        <input class="form-check-input" type="checkbox" value="Cliente"> <span>Cliente</span>
                    </label>
                </div>
            </div>
            <div>
                <button id="btnExportDueno" class="export-btn" aria-label="Descargar PDF">
                    <i class="fas fa-file-pdf"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>

    <!-- Estadísticas Generales -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Total Promociones</div>
                <div class="stat-icon" style="background: var(--accent-blue);">
                    <i class="fas fa-tags"></i>
                </div>
            </div>
            <div class="stat-number"><?= count($promociones_stats) ?></div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up"></i>
                Activas
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Promociones Aprobadas</div>
                <div class="stat-icon" style="background: var(--accent-green);">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <div class="stat-number">
                <?= count(array_filter($promociones_stats, fn($p) => $p['estadoPromo'] == 'aprobada')) ?>
            </div>
            <div class="stat-change positive">
                <i class="fas fa-check"></i>
                Visibles al público
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Tasa de Aprobación</div>
                <div class="stat-icon" style="background: var(--accent-green);">
                    <i class="fas fa-percentage"></i>
                </div>
            </div>
            <div class="stat-number">
                <?php
                $total_promos = count($promociones_stats);
                $aprobadas = count(array_filter($promociones_stats, fn($p) => $p['estadoPromo'] == 'aprobada'));
                $tasa = $total_promos > 0 ? round(($aprobadas / $total_promos) * 100, 1) : 0;
                echo $tasa;
                ?>%
            </div>
            <div class="stat-change positive">
                <i class="fas fa-chart-line"></i>
                <?= $aprobadas ?> de <?= $total_promos ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Pendientes</div>
                <div class="stat-icon" style="background: var(--accent-orange);">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="stat-number">
                <?= count(array_filter($promociones_stats, fn($p) => $p['estadoPromo'] == 'pendiente')) ?>
            </div>
            <div class="stat-change">
                <i class="fas fa-hourglass-half"></i>
                En revisión
            </div>
        </div>
    </div>

    <!-- Distribución de Estados -->
    <div class="content-section">
        <div class="section-header">
            <div class="section-icon">
                <i class="fas fa-chart-pie"></i>
            </div>
            <h3 class="section-title">Distribución de Estados</h3>
        </div>

        <div class="progress-container">
            <?php
            $total_promos = count($promociones_stats);
            $aprobadas = count(array_filter($promociones_stats, fn($p) => $p['estadoPromo'] == 'aprobada'));
            $pendientes = count(array_filter($promociones_stats, fn($p) => $p['estadoPromo'] == 'pendiente'));
            $denegadas = count(array_filter($promociones_stats, fn($p) => $p['estadoPromo'] == 'denegada'));

            $porcentaje_aprobadas = $total_promos > 0 ? ($aprobadas / $total_promos) * 100 : 0;
            $porcentaje_pendientes = $total_promos > 0 ? ($pendientes / $total_promos) * 100 : 0;
            $porcentaje_denegadas = $total_promos > 0 ? ($denegadas / $total_promos) * 100 : 0;
            ?>

            <div class="progress-item">
                <div class="progress-info">
                    <div class="progress-dot accepted"></div>
                    <div class="progress-label">Aprobadas</div>
                </div>
                <div class="progress-value"><?= $aprobadas ?> (<?= round($porcentaje_aprobadas, 1) ?>%)</div>
            </div>
            <div class="progress-bar">
                <div class="progress-fill accepted" style="width: <?= $porcentaje_aprobadas ?>%"></div>
            </div>

            <div class="progress-item">
                <div class="progress-info">
                    <div class="progress-dot pending"></div>
                    <div class="progress-label">Pendientes</div>
                </div>
                <div class="progress-value"><?= $pendientes ?> (<?= round($porcentaje_pendientes, 1) ?>%)</div>
            </div>
            <div class="progress-bar">
                <div class="progress-fill pending" style="width: <?= $porcentaje_pendientes ?>%"></div>
            </div>

            <div class="progress-item">
                <div class="progress-info">
                    <div class="progress-dot rejected"></div>
                    <div class="progress-label">Denegadas</div>
                </div>
                <div class="progress-value"><?= $denegadas ?> (<?= round($porcentaje_denegadas, 1) ?>%)</div>
            </div>
            <div class="progress-bar">
                <div class="progress-fill rejected" style="width: <?= $porcentaje_denegadas ?>%"></div>
            </div>
        </div>
    </div>

    <!-- Estadísticas por Promoción -->
    <div class="content-section">
        <div class="section-header">
            <div class="section-icon">
                <i class="fas fa-tags"></i>
            </div>
            <h3 class="section-title">Estadísticas por Promoción</h3>
        </div>

        <div style="overflow-x: auto;">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Promoción</th>
                        <th>Categoría</th>
                        <th>Estado</th>
                        <th>Vigencia</th>
                        <th>Días Activos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($promociones_stats)): ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i class="fas fa-chart-bar"></i>
                                <p>No hay promociones creadas</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($promociones_stats as $promo): ?>
                            <?php
                            $fecha_hasta = new DateTime($promo['fechaHastaPromo']);
                            $hoy = new DateTime();
                            $dias_restantes = $hoy->diff($fecha_hasta)->days;
                            $dias_total = (new DateTime($promo['fechaDesdePromo']))->diff($fecha_hasta)->days;
                            $dias_transcurridos = (new DateTime($promo['fechaDesdePromo']))->diff($hoy)->days;
                            $dias_transcurridos = min(max($dias_transcurridos, 0), $dias_total);
                            ?>
                            <tr>
                                <td>
                                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; font-weight: 500;">
                                        <?= htmlspecialchars($promo['textoPromo']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-modern badge-<?= strtolower($promo['categoriaCliente']) == 'inicial' ? 'success' : (strtolower($promo['categoriaCliente']) == 'medium' ? 'warning' : 'danger') ?>">
                                        <?= $promo['categoriaCliente'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $badge_class = [
                                        'pendiente' => 'warning',
                                        'aprobada' => 'success',
                                        'denegada' => 'danger'
                                    ][$promo['estadoPromo']] ?? 'warning';
                                    ?>
                                    <span class="badge-modern badge-<?= $badge_class ?>">
                                        <?= ucfirst($promo['estadoPromo']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($promo['estadoPromo'] == 'aprobada'): ?>
                                        <span class="badge-modern badge-<?= $dias_restantes > 7 ? 'success' : ($dias_restantes > 0 ? 'warning' : 'danger') ?>">
                                            <?= $dias_restantes > 0 ? $dias_restantes . ' días' : 'Expirada' ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-modern badge-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($promo['estadoPromo'] == 'aprobada'): ?>
                                        <span class="badge-modern badge-info">
                                            <?= $dias_transcurridos ?>/<?= $dias_total ?> días
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-modern badge-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Estadísticas por Categoría -->
    <div class="content-section">
        <div class="section-header">
            <div class="section-icon">
                <i class="fas fa-users"></i>
            </div>
            <h3 class="section-title">Distribución por Categoría</h3>
        </div>

        <div style="overflow-x: auto;">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th>Total Promociones</th>
                        <th>Aprobadas</th>
                        <th>Tasa de Aprobación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias_stats as $categoria): ?>
                        <?php
                        $promos_categoria = array_filter($promociones_stats, fn($p) => $p['categoriaCliente'] == $categoria['categoriaCliente']);
                        $total_categoria = count($promos_categoria);
                        $aprobadas_categoria = count(array_filter($promos_categoria, fn($p) => $p['estadoPromo'] == 'aprobada'));
                        $tasa_aprobacion = $total_categoria > 0 ? ($aprobadas_categoria / $total_categoria) * 100 : 0;
                        ?>
                        <tr>
                            <td>
                                <span class="badge-modern badge-<?= strtolower($categoria['categoriaCliente']) == 'inicial' ? 'success' : (strtolower($categoria['categoriaCliente']) == 'medium' ? 'warning' : 'danger') ?>">
                                    <?= $categoria['categoriaCliente'] ?>
                                </span>
                            </td>
                            <td><strong><?= $total_categoria ?></strong></td>
                            <td><?= $aprobadas_categoria ?></td>
                            <td>
                                <span class="badge-modern badge-<?= $tasa_aprobacion >= 70 ? 'success' : ($tasa_aprobacion >= 40 ? 'warning' : 'danger') ?>">
                                    <?= round($tasa_aprobacion, 1) ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Animación de las barras de progreso
        const progressBars = document.querySelectorAll('.progress-fill');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const bar = entry.target;
                    const originalWidth = bar.style.width;
                    bar.style.width = '0';
                    setTimeout(() => {
                        bar.style.width = originalWidth;
                    }, 100);
                }
            });
        });

        progressBars.forEach(bar => observer.observe(bar));

        // Animación de números
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(stat => {
            const finalValue = parseInt(stat.textContent);
            if (!isNaN(finalValue)) {
                let currentValue = 0;
                const increment = Math.max(1, finalValue / 30);
                const timer = setInterval(() => {
                    currentValue += increment;
                    if (currentValue >= finalValue) {
                        stat.textContent = finalValue;
                        clearInterval(timer);
                    } else {
                        stat.textContent = Math.floor(currentValue);
                    }
                }, 50);
            }
        });
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tipoSel = document.getElementById('tipoReporteDueno');
        const usosOnly = document.querySelectorAll('.usos-only');
        const btn = document.getElementById('btnExportDueno');
        const filtrosForm = document.getElementById('filtrosForm');

        function syncColumns() {
            const showUsos = tipoSel.value === 'usos';
            usosOnly.forEach(el => el.style.display = showUsos ? '' : 'none');
        }
        tipoSel.addEventListener('change', syncColumns);
        syncColumns();
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const tipo = tipoSel.value;
            const desde = filtrosForm.fecha_desde.value || '';
            const hasta = filtrosForm.fecha_hasta.value || '';
            const columnas = Array.from(document.querySelectorAll('.export-bar .form-check-input:checked')).map(i => i.value);
            const url = `../api/report_data.php?tipo=${encodeURIComponent(tipo)}${desde?`&fecha_desde=${encodeURIComponent(desde)}`:''}${hasta?`&fecha_hasta=${encodeURIComponent(hasta)}`:''}`;
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';
            btn.disabled = true;
            const tryLoadLogo = () => fetch('../img/logo.png').then(r => r.ok ? r.blob() : Promise.reject()).then(b => new Promise(res => {
                const reader = new FileReader();
                reader.onload = () => res(reader.result);
                reader.readAsDataURL(b);
            })).catch(() => null);
            Promise.all([fetch(url, {
                    credentials: 'same-origin'
                }).then(r => r.json()), tryLoadLogo()])
                .then(([data, logo]) => {
                    if (data.error) throw new Error('error');
                    const doc = new window.jspdf.jsPDF({
                        unit: 'pt',
                        format: 'a4'
                    });
                    const title = `${data.site} - ${data.tipo.toUpperCase()} (${new Date().toLocaleDateString()})`;
                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(14);
                    if (logo) {
                        doc.addImage(logo, 'PNG', 40, 28, 24, 24);
                        doc.text(title, 70, 40);
                    } else {
                        doc.text(title, 40, 40);
                    }
                    doc.setFontSize(10);
                    const filtersLine = `Local: <?= htmlspecialchars($local_nombre) ?> · Filtros: ${data.filters.fecha_desde||'-'} a ${data.filters.fecha_hasta||'-'}`;
                    doc.text(filtersLine, 40, 60);
                    const keys = data.rows.length ? Object.keys(data.rows[0]) : columnas;
                    const selected = columnas.length ? keys.filter(k => columnas.includes(k)) : keys;
                    const body = data.rows.map(r => selected.map(k => r[k] ?? ''));
                    doc.autoTable({
                        head: [selected],
                        body,
                        startY: 80,
                        styles: {
                            fontSize: 9,
                            cellPadding: 4
                        },
                        headStyles: {
                            fillColor: [139, 92, 246],
                            textColor: 255
                        },
                        alternateRowStyles: {
                            fillColor: [245, 245, 245]
                        }
                    });
                    const pageCount = doc.internal.getNumberOfPages();
                    for (let i = 1; i <= pageCount; i++) {
                        doc.setPage(i);
                        doc.setFontSize(9);
                        doc.text(`${i} / ${pageCount}`, doc.internal.pageSize.getWidth() - 40, doc.internal.pageSize.getHeight() - 30, {
                            align: 'right'
                        });
                    }
                    doc.save(`reporte_${data.tipo}_${Date.now()}.pdf`);
                })
                .catch(() => {
                    alert('No se pudo generar el PDF');
                })
                .finally(() => {
                    btn.innerHTML = original;
                    btn.disabled = false;
                });
        });
    });
</script>

<?php require_once '../includes/footer-panel.php'; ?>