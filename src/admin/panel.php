<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$auth->checkAccess(['administrador']);

// Obtener datos para el dashboard
$database = new Database();
$conn = $database->getConnection();

// Estadísticas generales
$query_stats = "SELECT 
    COUNT(DISTINCT l.codLocal) as locales_registrados,
    COUNT(DISTINCT p.codPromo) as promociones_activas,
    COUNT(DISTINCT CASE WHEN u.estado = 'pendiente' AND u.tipoUsuario = 'dueño de local' THEN u.codUsuario END) as duenos_pendientes,
    COUNT(DISTINCT CASE WHEN up.estado = 'enviada' THEN up.codUso END) as solicitudes_pendientes
    FROM locales l
    LEFT JOIN promociones p ON l.codLocal = p.codLocal AND p.estadoPromo = 'aprobada' AND p.fechaHastaPromo >= CURDATE()
    LEFT JOIN usuarios u ON u.tipoUsuario = 'dueño de local'
    LEFT JOIN uso_promociones up ON up.estado = 'enviada'";

$stmt_stats = $conn->prepare($query_stats);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Dueños pendientes de validación
$query_duenos = "SELECT 
    u.codUsuario,
    u.nombreUsuario,
    u.nombreUsuario AS email,
    l.nombreLocal,
    u.fechaRegistro
    FROM usuarios u
    LEFT JOIN locales l ON u.codUsuario = l.codUsuario
    WHERE u.tipoUsuario = 'dueño de local' 
    AND u.estado = 'pendiente'
    ORDER BY u.fechaRegistro DESC
    LIMIT 5";

$stmt_duenos = $conn->prepare($query_duenos);
$stmt_duenos->execute();
$duenos_pendientes = $stmt_duenos->fetchAll(PDO::FETCH_ASSOC);

// Novedades recientes
$query_novedades = "SELECT 
    textoNovedad,
    fechaCreacion
    FROM novedades 
    ORDER BY fechaCreacion DESC
    LIMIT 3";

$stmt_novedades = $conn->prepare($query_novedades);
$stmt_novedades->execute();
$novedades_recientes = $stmt_novedades->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Panel Administrador";
require_once '../includes/header-panel.php';
?>
<link rel="stylesheet" href="../css/panel-admin.css">
<style>
    :root {
        --primary-purple: #8B5CF6;
        --secondary-purple: #A855F7;
        --accent-green: #10B981;
        --accent-blue: #3B82F6;
        --accent-orange: #F59E0B;
        --accent-red: #EF4444;
        --card-bg: rgba(255, 255, 255, 0.95);
        --text-primary: #1F2937;
        --text-secondary: #6B7280;
        --border-color: rgba(255, 255, 255, 0.2);
        --shadow-soft: 0 4px 20px rgba(0, 0, 0, 0.1);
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
        color: #fff;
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
        color: #fff;
        font-size: 1.1rem;
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--text-primary);
        line-height: 1;
        margin-bottom: 0.5rem;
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
        color: #fff;
        font-size: 0.9rem;
    }

    .section-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin: 0;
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

    .table-modern tbody td {
        padding: 1rem;
        border-bottom: 1px solid rgba(139, 92, 246, 0.05);
        font-size: 0.875rem;
        color: var(--text-primary);
    }

    .table-modern tbody tr:hover {
        background: rgba(139, 92, 246, 0.02);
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

    @media (max-width:768px) {
        .main-content-panel {
            padding: 1rem;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
<div class="main-content-panel">
    <div class="dashboard-header">
        <div class="store-info">
            <div class="store-icon"><i class="fas fa-tachometer-alt"></i></div>
            <div class="store-details">
                <h1>Panel de Administración</h1>
                <p class="store-subtitle">Gestión completa del sistema Bandera Shopping</p>
            </div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Locales Registrados</div>
                <div class="stat-icon" style="background: var(--accent-blue);"><i class="fas fa-store"></i></div>
            </div>
            <div class="stat-number"><?= $stats['locales_registrados'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Promociones Activas</div>
                <div class="stat-icon" style="background: var(--accent-green);"><i class="fas fa-tags"></i></div>
            </div>
            <div class="stat-number"><?= $stats['promociones_activas'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Solicitudes Pendientes</div>
                <div class="stat-icon" style="background: var(--accent-orange);"><i class="fas fa-clipboard-list"></i></div>
            </div>
            <div class="stat-number"><?= $stats['solicitudes_pendientes'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-label">Dueños por Validar</div>
                <div class="stat-icon" style="background: var(--accent-red);"><i class="fas fa-user-check"></i></div>
            </div>
            <div class="stat-number"><?= $stats['duenos_pendientes'] ?? 0 ?></div>
        </div>
    </div>

    <div class="row">
        <!-- Dueños por Validar -->
        <div class="content-section">
            <div class="section-header">
                <div class="section-icon"><i class="fas fa-user-check"></i></div>
                <h3 class="section-title">Dueños por Validar</h3>
                <div class="ms-auto"><a href="validar-duenos.php" class="btn btn-sm btn-outline-primary">Ver todos</a></div>
            </div>
            <div>
                <?php if (empty($duenos_pendientes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>No hay solicitudes de dueños pendientes de validación</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Local</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($duenos_pendientes as $dueno): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($dueno['nombreUsuario']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($dueno['email']) ?></td>
                                        <td>
                                            <?php if ($dueno['nombreLocal']): ?>
                                                <span class="badge bg-info"><?= htmlspecialchars($dueno['nombreLocal']) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Sin local</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="procesar_validacion.php" class="d-inline">
                                                <input type="hidden" name="usuario_id" value="<?= $dueno['codUsuario'] ?>">
                                                <input type="hidden" name="accion" value="aprobar">
                                                <button type="submit" class="btn btn-success btn-sm"
                                                    onclick="return confirm('¿Aprobar a <?= htmlspecialchars($dueno['nombreUsuario']) ?>?')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="procesar_validacion.php" class="d-inline ms-1">
                                                <input type="hidden" name="usuario_id" value="<?= $dueno['codUsuario'] ?>">
                                                <input type="hidden" name="accion" value="rechazar">
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('¿Rechazar a <?= htmlspecialchars($dueno['nombreUsuario']) ?>?')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Novedades Recientes -->
        <div class="content-section">
            <div class="section-header">
                <div class="section-icon"><i class="fas fa-bullhorn"></i></div>
                <h3 class="section-title">Novedades Recientes</h3>
                <div class="ms-auto"><a href="gestion_novedades.php" class="btn btn-sm btn-outline-primary">Gestionar</a></div>
            </div>
            <?php if (empty($novedades_recientes)): ?>
                <div class="empty-state">
                    <i class="fas fa-bullhorn"></i>
                    <p>No hay novedades. Crea la primera del sistema.</p>
                    <a href="crear_novedad.php" class="btn btn-primary mt-2"><i class="fas fa-plus me-2"></i>Crear Novedad</a>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($novedades_recientes as $novedad): ?>
                        <div class="list-group-item px-0">
                            <h6 class="mb-2"><?= htmlspecialchars($novedad['textoNovedad']) ?></h6>
                            <small class="text-muted"><i class="fas fa-calendar me-1"></i><?= date('d/m/Y H:i', strtotime($novedad['fechaCreacion'])) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="content-section">
        <div class="section-header">
            <div class="section-icon"><i class="fas fa-bolt"></i></div>
            <h3 class="section-title">Acciones Rápidas</h3>
        </div>
        <div class="stats-grid" style="margin-bottom:0;">
            <a href="gestion-locales.php" class="stat-card" style="text-decoration:none;">
                <div class="stat-header">
                    <div class="stat-label">Gestión</div>
                    <div class="stat-icon" style="background: var(--accent-blue);"><i class="fas fa-store"></i></div>
                </div>
                <div class="stat-number" style="font-size:1.25rem;">Gestionar Locales</div>
            </a>
            <a href="gestion_promociones.php" class="stat-card" style="text-decoration:none;">
                <div class="stat-header">
                    <div class="stat-label">Promociones</div>
                    <div class="stat-icon" style="background: var(--accent-green);"><i class="fas fa-tags"></i></div>
                </div>
                <div class="stat-number" style="font-size:1.25rem;">Promociones</div>
            </a>
            <a href="gestion_novedades.php" class="stat-card" style="text-decoration:none;">
                <div class="stat-header">
                    <div class="stat-label">Comunicación</div>
                    <div class="stat-icon" style="background: var(--accent-blue);"><i class="fas fa-bullhorn"></i></div>
                </div>
                <div class="stat-number" style="font-size:1.25rem;">Novedades</div>
            </a>
            <a href="reportes.php" class="stat-card" style="text-decoration:none;">
                <div class="stat-header">
                    <div class="stat-label">Analítica</div>
                    <div class="stat-icon" style="background: var(--accent-orange);"><i class="fas fa-chart-bar"></i></div>
                </div>
                <div class="stat-number" style="font-size:1.25rem;">Reportes</div>
            </a>
        </div>
    </div>

    <div class="content-section">
        <div class="section-header">
            <div class="section-icon"><i class="fas fa-info-circle"></i></div>
            <h3 class="section-title">Información del Sistema</h3>
        </div>
        <div class="stats-grid" style="margin-bottom:0;">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-label">Usuarios Registrados</div>
                    <div class="stat-icon" style="background: var(--accent-blue);"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-number">150+</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-label">Promociones Creadas</div>
                    <div class="stat-icon" style="background: var(--accent-green);"><i class="fas fa-shopping-bag"></i></div>
                </div>
                <div class="stat-number">500+</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-label">Satisfacción del Sistema</div>
                    <div class="stat-icon" style="background: var(--accent-blue);"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="stat-number">95%</div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(stat => {
            const finalValue = parseInt(stat.textContent);
            if (!isNaN(finalValue) && finalValue > 0) {
                let currentValue = 0;
                const increment = Math.ceil(finalValue / 30);
                const timer = setInterval(() => {
                    currentValue += increment;
                    if (currentValue >= finalValue) {
                        stat.textContent = finalValue;
                        clearInterval(timer);
                    } else {
                        stat.textContent = currentValue;
                    }
                }, 50);
            }
        });

        const cards = document.querySelectorAll('.stat-card, .content-section');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        const animatedCards = document.querySelectorAll('.stat-card, .content-section');
        animatedCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';

            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Confirmación para acciones
        const actionButtons = document.querySelectorAll('.btn-danger, .btn-success');
        actionButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('¿Estás seguro de que quieres realizar esta acción?')) {
                    e.preventDefault();
                }
            });
        });
    });
</script>
<?php require_once '../includes/footer-panel.php'; ?>