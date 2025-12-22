<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$database = new Database();
$conn = $database->getConnection();

// Verificar que el usuario sea cliente
$auth->checkAccess([USER_CLIENT]);

// Obtener ID de la promoción desde la URL
$codPromo = $_GET['id'] ?? null;

if (!$codPromo) {
    header('Location: promociones_disponibles.php?error=no_promocion');
    exit();
}

// Obtener información de la promoción
$query = "SELECT p.*, l.nombreLocal, l.ubicacionLocal, l.rubroLocal
          FROM promociones p
          JOIN locales l ON p.codLocal = l.codLocal
          WHERE p.codPromo = :codPromo AND p.estadoPromo = 'aprobada'";

$stmt = $conn->prepare($query);
$stmt->bindParam(':codPromo', $codPromo, PDO::PARAM_INT);
$stmt->execute();
$promocion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$promocion) {
    header('Location: promociones_disponibles.php?error=promocion_no_valida');
    exit();
}

function getSiteTimezone()
{
    $tz = date_default_timezone_get();
    return $tz ? $tz : 'UTC';
}
function parseDateFlex($value, $tz = null)
{
    $tz = $tz ?: getSiteTimezone();
    $zone = new DateTimeZone($tz);
    if ($value instanceof DateTime) return (clone $value)->setTimezone($zone);
    $formats = ['Y-m-d H:i:s', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y', DateTime::ATOM, 'm/d/Y H:i:s', 'm/d/Y'];
    foreach ($formats as $fmt) {
        $dt = DateTime::createFromFormat($fmt, (string)$value, $zone);
        if ($dt instanceof DateTime) return $dt;
    }
    try {
        return new DateTime((string)$value, $zone);
    } catch (Exception $e) {
        return null;
    }
}
function validatePromoDates($start, $end, $tz = null)
{
    $tz = $tz ?: getSiteTimezone();
    $zone = new DateTimeZone($tz);
    $now = new DateTime('now', $zone);
    $s = parseDateFlex($start, $tz);
    $e = parseDateFlex($end, $tz);
    if (!$s || !$e) return ['valid' => false, 'reason' => 'invalid_format', 'message' => 'Fechas de promoción inválidas', 'now' => $now, 'start' => $s, 'end' => $e];
    if ($now < $s) return ['valid' => false, 'reason' => 'future', 'message' => 'La promoción aún no ha comenzado', 'now' => $now, 'start' => $s, 'end' => $e];
    if ($now > $e) return ['valid' => false, 'reason' => 'expired', 'message' => 'La promoción ha expirado', 'now' => $now, 'start' => $s, 'end' => $e];
    return ['valid' => true, 'reason' => null, 'message' => 'Promoción vigente', 'now' => $now, 'start' => $s, 'end' => $e];
}
function logValidationFailure($promoId, $reason, $details = [])
{
    $path = dirname(__DIR__) . '/logs/promociones_validation.log';
    $entry = '[' . date('Y-m-d H:i:s') . "] promo_id={$promoId} reason={$reason} details=" . json_encode($details) . "\n";
    @file_put_contents($path, $entry, FILE_APPEND);
}

$validation = validatePromoDates($promocion['fechaDesdePromo'], $promocion['fechaHastaPromo']);

// Verificar si el cliente ya solicitó esta promoción
$currentUser = $auth->getCurrentUser();
$codCliente = $currentUser['id'];

function getCategoryOrder()
{
    $default = [
        'Inicial' => 1,
        'Medium' => 2,
        'Premium' => 3
    ];
    return $default;
}
function normalizeCategory($cat)
{
    if (!$cat) return null;
    $cat = trim($cat);
    $cat = mb_convert_case($cat, MB_CASE_TITLE, "UTF-8");
    return $cat;
}
function getClientCategoryFromDB(PDO $conn, $userId)
{
    try {
        $q = "SELECT categoriaCliente FROM usuarios WHERE codUsuario = :id";
        $st = $conn->prepare($q);
        $st->bindParam(':id', $userId, PDO::PARAM_INT);
        $st->execute();
        $cat = $st->fetchColumn();
        $cat = normalizeCategory($cat);
        if ($cat) return $cat;
        $q2 = "SELECT 
                CASE 
                    WHEN COUNT(*) >= 4 THEN 'Premium'
                    WHEN COUNT(*) >= 2 THEN 'Medium'
                    ELSE 'Inicial'
                END as categoria
               FROM uso_promociones 
               WHERE codCliente = :id AND estado = 'aceptada'";
        $st2 = $conn->prepare($q2);
        $st2->bindParam(':id', $userId, PDO::PARAM_INT);
        $st2->execute();
        $calc = $st2->fetchColumn();
        return normalizeCategory($calc ?: 'Inicial');
    } catch (PDOException $e) {
        return 'Inicial';
    }
}
function getPromotionRequiredCategory($promoRow)
{
    $cat = normalizeCategory($promoRow['categoriaCliente'] ?? null);
    return $cat ?: null;
}
function isCategorySufficient($userCat, $requiredCat, $orderMap = null)
{
    if ($requiredCat === null) return true;
    $orderMap = $orderMap ?: getCategoryOrder();
    $u = $orderMap[$userCat] ?? $orderMap['Inicial'];
    $r = $orderMap[$requiredCat] ?? $orderMap['Inicial'];
    return $u >= $r;
}
function logCategoryFailure($promoId, $userId, $userCat, $requiredCat, $reason)
{
    $path = dirname(__DIR__) . '/logs/promociones_category_validation.log';
    $entry = '[' . date('Y-m-d H:i:s') . "] promo_id={$promoId} user_id={$userId} user_cat={$userCat} required={$requiredCat} reason={$reason}\n";
    @file_put_contents($path, $entry, FILE_APPEND);
}

$userCategory = getClientCategoryFromDB($conn, $codCliente);
$requiredCategory = getPromotionRequiredCategory($promocion);
$categoryOk = isCategorySufficient($userCategory, $requiredCategory);

$queryCheck = "SELECT * FROM uso_promociones 
               WHERE codCliente = :codCliente AND codPromo = :codPromo";
$stmtCheck = $conn->prepare($queryCheck);
$stmtCheck->bindParam(':codCliente', $codCliente, PDO::PARAM_INT);
$stmtCheck->bindParam(':codPromo', $codPromo, PDO::PARAM_INT);
$stmtCheck->execute();

if ($stmtCheck->rowCount() > 0) {
    header('Location: mis_promociones.php?error=ya_solicitada');
    exit();
}

// Procesar solicitud
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (!$validation['valid']) {
            logValidationFailure($promocion['codPromo'], $validation['reason'], ['start' => $promocion['fechaDesdePromo'], 'end' => $promocion['fechaHastaPromo'], 'user_id' => $codCliente]);
            $error = $validation['message'];
        } elseif (!$categoryOk) {
            logCategoryFailure($promocion['codPromo'], $codCliente, $userCategory, $requiredCategory, 'insufficient_category');
            $error = "Tu categoría actual ($userCategory) no cumple el requisito mínimo de la promoción" . ($requiredCategory ? " ($requiredCategory)" : "") . ".";
        } else {
            $queryInsert = "INSERT INTO uso_promociones (codCliente, codPromo, fechaUsoPromo, estado) 
                           VALUES (:codCliente, :codPromo, NOW(), 'enviada')";
            $stmtInsert = $conn->prepare($queryInsert);
            $stmtInsert->bindParam(':codCliente', $codCliente, PDO::PARAM_INT);
            $stmtInsert->bindParam(':codPromo', $codPromo, PDO::PARAM_INT);

            if ($stmtInsert->execute()) {
                header('Location: mis_promociones.php?success=solicitud_enviada');
                exit();
            } else {
                $error = "Error al enviar la solicitud";
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$pageTitle = "Solicitar Promoción";
require_once '../includes/header-panel.php';
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<div class="container-fluid py-4">
    <!-- Header de la página -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Solicitar Promoción</h1>
            <p class="text-muted mb-0">Solicita usar esta promoción en el local</p>
        </div>
        <a href="promociones_disponibles.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Volver
        </a>
    </div>

    <!-- Alertas -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <!-- Información de la promoción -->
            <div class="card card-panel mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-tag me-2"></i>Detalles de la Promoción
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="text-primary"><?= htmlspecialchars($promocion['textoPromo']) ?></h4>
                            <div class="mb-3">
                                <span class="badge bg-info">
                                    <i class="fas fa-user me-1"></i>
                                    <?= htmlspecialchars($promocion['categoriaCliente']) ?>
                                </span>
                                <span class="badge bg-secondary ms-2">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= htmlspecialchars($promocion['diasSemana']) ?>
                                </span>
                            </div>
                            <p class="text-muted mb-0">
                                <strong>Vigencia:</strong>
                                <?= date('d/m/Y', strtotime($promocion['fechaDesdePromo'])) ?> -
                                <?= date('d/m/Y', strtotime($promocion['fechaHastaPromo'])) ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="bg-light p-3 rounded">
                                <small class="text-muted">Estado</small>
                                <div class="badge-status <?= $validation['valid'] ? 'badge-approved' : 'badge-danger' ?> mt-1">
                                    <?= ($validation['valid'] && $categoryOk) ? 'Disponible' : 'No disponible' ?>
                                </div>
                                <?php if ($validation['valid'] && !$categoryOk): ?>
                                    <div class="small text-muted mt-2">
                                        Requiere categoría <?= htmlspecialchars($requiredCategory ?? 'Inicial') ?>. Tu categoría: <?= htmlspecialchars($userCategory) ?>.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información del local -->
            <div class="card card-panel">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-store me-2"></i>Información del Local
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><?= htmlspecialchars($promocion['nombreLocal']) ?></h6>
                            <p class="mb-1">
                                <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                <?= htmlspecialchars($promocion['ubicacionLocal']) ?>
                            </p>
                            <p class="mb-0">
                                <i class="fas fa-tag text-muted me-2"></i>
                                <?= htmlspecialchars($promocion['rubroLocal']) ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="bg-light p-3 rounded">
                                <h6 class="mb-2">Instrucciones:</h6>
                                <ul class="small mb-0">
                                    <li>Presenta el código QR en el local</li>
                                    <li>Válido solo en fechas indicadas</li>
                                    <li>Sujeto a disponibilidad del local</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Panel de solicitud -->
            <div class="card card-panel">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-paper-plane me-2"></i>Solicitar Promoción
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-gift fa-3x text-success mb-3"></i>
                        <h5>¿Usar esta promoción?</h5>
                        <p class="text-muted small">
                            Al solicitar, el dueño del local revisará tu solicitud y te notificará el resultado.
                        </p>
                    </div>

                    <form method="POST" id="solicitudForm">
                        <div class="mb-3">
                            <label class="form-label">Cliente</label>
                            <input type="text" class="form-control"
                                value="<?= htmlspecialchars($currentUser['email']) ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Fecha de Solicitud</label>
                            <input type="text" class="form-control" value="<?= date('d/m/Y H:i') ?>" readonly>
                        </div>

                        <div class="alert alert-info small">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Importante:</strong> Esta promoción está sujeta a disponibilidad y aprobación del
                            local.
                        </div>

                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-success btn-lg" id="btnSolicitar">
                                <i class="fas fa-paper-plane me-2"></i>Enviar Solicitud
                            </button>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Verificar que los elementos existan antes de agregar event listeners
        const btnSolicitar = document.getElementById('btnSolicitar');
        const form = document.getElementById('solicitudForm');

        if (btnSolicitar && form) {
            btnSolicitar.addEventListener('click', function() {
                const promocionNombre = "<?= htmlspecialchars($promocion['textoPromo']) ?>";
                const localNombre = "<?= htmlspecialchars($promocion['nombreLocal']) ?>";

                Swal.fire({
                    title: '¿Solicitar promoción?',
                    html: `
                    <div class="text-start">
                        <p>¿Estás seguro de que quieres solicitar esta promoción?</p>
                        <div class="alert alert-warning small mt-3 mb-0">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <strong>Detalles de la solicitud:</strong>
                            <ul class="mb-0 mt-2 ps-3">
                                <li><strong>Promoción:</strong> ${promocionNombre}</li>
                                <li><strong>Local:</strong> ${localNombre}</li>
                                <li>El dueño revisará tu solicitud</li>
                                <li>Recibirás una notificación con el resultado</li>
                            </ul>
                        </div>
                    </div>
                `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-paper-plane me-2"></i>Sí, enviar solicitud',
                    cancelButtonText: '<i class="fas fa-times me-2"></i>Cancelar',
                    reverseButtons: true,
                    backdrop: true,
                    allowOutsideClick: false,
                    customClass: {
                        confirmButton: 'btn btn-success',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Enviar el formulario
                        form.submit();
                    }
                });
            });
        } else {
            console.error('No se encontraron los elementos del formulario');
        }
    });
</script>

<?php require_once '../includes/footer-panel.php'; ?>