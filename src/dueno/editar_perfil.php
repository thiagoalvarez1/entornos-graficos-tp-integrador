<?php
// src/cliente/editar_perfil.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$auth->checkAccess([USER_OWNER]);

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

$message = '';
$message_type = '';

// Obtener datos actuales del usuario
$query = "SELECT nombreUsuario, tipoUsuario, categoriaCliente FROM usuarios WHERE codUsuario = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header('Location: panel.php');
    exit();
}

// Procesar el formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');

    $errors = [];

    if (empty($nombre) || strlen($nombre) < 2) {
        $errors[] = "El nombre debe tener al menos 2 caracteres";
    }

    if (empty($errors)) {
        try {
            $query_update = "UPDATE usuarios SET 
                            nombreUsuario = :nombreUsuario
                            WHERE codUsuario = :user_id";

            $stmt_update = $conn->prepare($query_update);
            $stmt_update->bindParam(':nombreUsuario', $nombre);
            $stmt_update->bindParam(':user_id', $user_id);

            if ($stmt_update->execute()) {
                $message = "Perfil actualizado correctamente";
                $message_type = "success";
                $usuario['nombreUsuario'] = $nombre;

                // Actualizar sesión
                $_SESSION['user_name'] = $nombre;
            } else {
                $message = "Error al actualizar el perfil";
                $message_type = "error";
            }
        } catch (PDOException $e) {
            $message = "Error en la base de datos: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = "error";
    }
}

$pageTitle = "Editar Perfil";
require_once '../includes/header-panel.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card card-panel">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0">
                                <i class="fas fa-user-edit me-2 text-primary"></i>Editar Perfil
                            </h4>
                            <p class="text-muted mb-0 mt-1">Actualiza tu información personal</p>
                        </div>
                        <a href="panel.php" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Volver
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-<?= $message_type == 'success' ? 'success' : 'danger' ?> alert-dismissible fade show"
                            role="alert">
                            <i
                                class="fas <?= $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                            <?= $message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="mt-4">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="nombre" class="form-label fw-semibold">Nombre de Usuario *</label>
                                    <input type="text" class="form-control form-control-lg" id="nombre" name="nombre"
                                        value="<?= htmlspecialchars($usuario['nombreUsuario'] ?? '') ?>"
                                        placeholder="Ingresa tu nombre" required>
                                    <div class="form-text">Este nombre se mostrará en el sistema</div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card bg-light border-0 p-3">
                                    <h6 class="fw-semibold mb-3">Información del Sistema</h6>
                                    <div class="mb-2">
                                        <small class="text-muted">Tipo de Usuario</small>
                                        <div class="d-flex align-items-center mt-1">
                                            <i class="fas fa-user-tag me-2 text-primary"></i>
                                            <span
                                                class="fw-medium"><?= htmlspecialchars($usuario['tipoUsuario'] ?? '') ?></span>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">Categoría</small>
                                        <div class="d-flex align-items-center mt-1">
                                            <i class="fas fa-star me-2 text-warning"></i>
                                            <span
                                                class="fw-medium"><?= htmlspecialchars($usuario['categoriaCliente'] ?? 'Sin categoría') ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-5 pt-3 border-top">
                            <a href="cambiar_password.php" class="btn btn-outline-warning">
                                <i class="fas fa-key me-2"></i>Cambiar Contraseña
                            </a>
                            <div>
                                <button type="reset" class="btn btn-secondary me-2">
                                    <i class="fas fa-undo me-2"></i>Restablecer
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Guardar Cambios
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer-panel.php'; ?>