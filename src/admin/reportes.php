<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$auth->checkAccess(['administrador']);

// Obtener datos para reportes
$database = new Database();
$conn = $database->getConnection();

// Estadísticas generales
$query_stats = "SELECT 
    COUNT(DISTINCT CASE WHEN u.tipoUsuario = 'cliente' THEN u.codUsuario END) as total_clientes,
    COUNT(DISTINCT CASE WHEN u.tipoUsuario = 'dueño de local' THEN u.codUsuario END) as total_duenos,
    COUNT(DISTINCT CASE WHEN p.estadoPromo = 'aprobada' AND p.fechaHastaPromo >= CURDATE() THEN p.codPromo END) as promociones_activas,
    COUNT(DISTINCT CASE WHEN DATE(up.fechaUsoPromo) = CURDATE() THEN up.codUso END) as usos_hoy
    FROM usuarios u
    LEFT JOIN promociones p ON 1=1
    LEFT JOIN uso_promociones up ON 1=1";

$stmt_stats = $conn->prepare($query_stats);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Top promociones más usadas
$query_top_promos = "SELECT 
    p.textoPromo,
    l.nombreLocal,
    COUNT(up.codUso) as total_usos
    FROM promociones p
    JOIN locales l ON p.codLocal = l.codLocal
    LEFT JOIN uso_promociones up ON p.codPromo = up.codPromo
    WHERE p.estadoPromo = 'aprobada'
    GROUP BY p.codPromo
    ORDER BY total_usos DESC
    LIMIT 5";

$stmt_top_promos = $conn->prepare($query_top_promos);
$stmt_top_promos->execute();
$top_promociones = $stmt_top_promos->fetchAll(PDO::FETCH_ASSOC);

// Procesar generación de reportes
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generar_reporte'])) {
}

$pageTitle = "Reportes y Estadísticas";
require_once '../includes/header-panel.php';
?>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Reportes y Estadísticas</h1>
            <p class="text-muted mb-0">Análisis completo del sistema Bandera Shopping</p>
        </div>
    </div>

    <!-- Alertas -->
    <?php if (isset($_SESSION['reporte_generado'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= $_SESSION['reporte_generado'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['reporte_generado']); ?>
    <?php endif; ?>

    <!-- Estadísticas generales -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card card-panel h-100">
                <div class="card-body text-center">
                    <div class="text-primary mb-2">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h3 class="text-primary"><?= $stats['total_clientes'] ?? 0 ?></h3>
                    <p class="text-muted mb-0">Total Clientes</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card card-panel h-100">
                <div class="card-body text-center">
                    <div class="text-success mb-2">
                        <i class="fas fa-store fa-2x"></i>
                    </div>
                    <h3 class="text-success"><?= $stats['total_duenos'] ?? 0 ?></h3>
                    <p class="text-muted mb-0">Dueños de Locales</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card card-panel h-100">
                <div class="card-body text-center">
                    <div class="text-info mb-2">
                        <i class="fas fa-tags fa-2x"></i>
                    </div>
                    <h3 class="text-info"><?= $stats['promociones_activas'] ?? 0 ?></h3>
                    <p class="text-muted mb-0">Promociones Activas</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card card-panel h-100">
                <div class="card-body text-center">
                    <div class="text-warning mb-2">
                        <i class="fas fa-ticket-alt fa-2x"></i>
                    </div>
                    <h3 class="text-warning"><?= $stats['usos_hoy'] ?? 0 ?></h3>
                    <p class="text-muted mb-0">Usos Hoy</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Top Promociones -->
        <div class="col-lg-6 mb-4">
            <div class="card card-panel h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-trophy me-2"></i>Top 5 Promociones Más Usadas
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($top_promociones)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No hay datos de uso</h5>
                            <p class="text-muted">Las estadísticas de uso aparecerán aquí</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Promoción</th>
                                        <th>Local</th>
                                        <th>Usos</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_promociones as $promo): ?>
                                        <tr>
                                            <td>
                                                <small><?= htmlspecialchars($promo['textoPromo']) ?></small>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-info"><?= htmlspecialchars($promo['nombreLocal']) ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning">
                                                    <i class="fas fa-fire me-1"></i>
                                                    <?= $promo['total_usos'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Generar Reportes -->
        <div class="col-lg-6 mb-4">
            <div class="card card-panel h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-download me-2"></i>Generar Reportes
                    </h5>
                </div>
                <div class="card-body">
                    <form id="reporteForm" aria-describedby="reporteHelp">
                        <div class="mb-3">
                            <label class="form-label">Tipo de Reporte</label>
                            <select name="tipo_reporte" class="form-select" required aria-label="Seleccionar tipo de reporte">
                                <option value="">Seleccionar tipo...</option>
                                <option value="promociones">Promociones del Sistema</option>
                                <option value="usuarios">Usuarios Registrados</option>
                                <option value="locales">Locales Comerciales</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Formato</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="formato" value="pdf" id="pdf"
                                    checked>
                                <label class="form-check-label" for="pdf">
                                    <i class="fas fa-file-pdf text-danger me-1"></i> PDF
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rango de Fechas (Opcional)</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <input type="date" name="fecha_desde" class="form-control" placeholder="Desde" aria-label="Fecha desde">
                                </div>
                                <div class="col-md-6">
                                    <input type="date" name="fecha_hasta" class="form-control" placeholder="Hasta" aria-label="Fecha hasta">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Columnas a incluir</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columnas[]" value="Promoción" id="colPromo" checked>
                                        <label class="form-check-label" for="colPromo">Promoción</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columnas[]" value="Local" id="colLocal" checked>
                                        <label class="form-check-label" for="colLocal">Local</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columnas[]" value="Categoría" id="colCategoria" checked>
                                        <label class="form-check-label" for="colCategoria">Categoría</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columnas[]" value="Estado" id="colEstado" checked>
                                        <label class="form-check-label" for="colEstado">Estado</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columnas[]" value="Desde" id="colDesde" checked>
                                        <label class="form-check-label" for="colDesde">Desde</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columnas[]" value="Hasta" id="colHasta" checked>
                                        <label class="form-check-label" for="colHasta">Hasta</label>
                                    </div>
                                </div>
                            </div>
                            <small id="reporteHelp" class="form-text text-muted">Las columnas aplican según el tipo de reporte seleccionado.</small>
                        </div>

                        <button type="submit" name="generar_reporte" class="btn btn-primary w-100" aria-label="Generar reporte PDF">
                            <i class="fas fa-download me-2"></i>Generar Reporte
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <!-- Estadísticas Detalladas -->
    <div class="row">
        <div class="col-12">
            <div class="card card-panel">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i>Estadísticas Detalladas
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <div class="bg-light p-3 rounded">
                                <i class="fas fa-calendar-day fa-2x text-primary mb-2"></i>
                                <h5 class="text-primary"><?= $stats['usos_hoy'] ?? 0 ?></h5>
                                <p class="text-muted mb-0">Usos Hoy</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="bg-light p-3 rounded">
                                <i class="fas fa-calendar-week fa-2x text-success mb-2"></i>
                                <h5 class="text-success"><?= ($stats['usos_hoy'] ?? 0) * 7 ?></h5>
                                <p class="text-muted mb-0">Usos Esta Semana (estimado)</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="bg-light p-3 rounded">
                                <i class="fas fa-percentage fa-2x text-info mb-2"></i>
                                <h5 class="text-info">85%</h5>
                                <p class="text-muted mb-0">Tasa de Éxito</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Animación de números en estadísticas
        const statNumbers = document.querySelectorAll('.card-panel h3');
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

        // Exportación a PDF con feedback
        const reporteForm = document.getElementById('reporteForm');
        reporteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const tipo = this.tipo_reporte.value;
            if (!tipo) {
                alert('Por favor selecciona un tipo de reporte');
                return;
            }
            const desde = this.fecha_desde.value || '';
            const hasta = this.fecha_hasta.value || '';
            const columnas = Array.from(this.querySelectorAll('input[name="columnas[]"]:checked')).map(i => i.value);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generando...';
            submitBtn.disabled = true;
            const statusLive = document.createElement('div');
            statusLive.setAttribute('role', 'status');
            statusLive.setAttribute('aria-live', 'polite');
            statusLive.className = 'visually-hidden';
            statusLive.textContent = 'Generando reporte';
            this.appendChild(statusLive);
            const url = `../api/report_data.php?tipo=${encodeURIComponent(tipo)}${desde?`&fecha_desde=${encodeURIComponent(desde)}`:''}${hasta?`&fecha_hasta=${encodeURIComponent(hasta)}`:''}` + (columnas.length ? `&` + columnas.map(c => `columnas[]=${encodeURIComponent(c)}`).join('&') : '');
            const tryLoadLogo = () => fetch('../img/logo.png').then(r => r.ok ? r.blob() : Promise.reject()).then(b => new Promise(res => {
                const reader = new FileReader();
                reader.onload = () => res(reader.result);
                reader.readAsDataURL(b);
            })).catch(() => null);
            Promise.all([fetch(url, {
                    credentials: 'same-origin'
                }).then(r => r.json()), tryLoadLogo()])
                .then(([data, logo]) => {
                    if (data.error) throw new Error('Error al obtener datos');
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
                    const filtersLine = `Filtros: ${data.filters.fecha_desde||'-'} a ${data.filters.fecha_hasta||'-'}`;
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
                            fillColor: [60, 141, 188],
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
                    alert('No se pudo generar el PDF. Intenta nuevamente.');
                })
                .finally(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    statusLive.remove();
                });
        });

        // Efectos hover para las tarjetas
        const cards = document.querySelectorAll('.card');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Configuración de fechas por defecto
        const today = new Date();
        const lastWeek = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);

        document.querySelector('input[name="fecha_desde"]').valueAsDate = lastWeek;
        document.querySelector('input[name="fecha_hasta"]').valueAsDate = today;
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>

<?php require_once '../includes/footer-panel.php'; ?>