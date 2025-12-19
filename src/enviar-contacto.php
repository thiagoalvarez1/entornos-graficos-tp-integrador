<?php
require_once 'includes/config.php';
require_once 'includes/EmailSender.php';

// Verificar que llegue por POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contacto.php');
    exit;
}

// Sanitizar datos
$nombre   = trim($_POST['nombre'] ?? '');
$email    = trim($_POST['email'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$asunto   = trim($_POST['asunto'] ?? '');
$mensaje  = trim($_POST['mensaje'] ?? '');

// Validación básica
if (empty($nombre) || empty($email) || empty($asunto) || empty($mensaje)) {
    die('Faltan datos obligatorios');
}

// Enviar mail
$emailSender = new EmailSender();
$result = $emailSender->sendContactEmail(
    $nombre,
    $email,
    $telefono,
    $asunto,
    $mensaje
);

if ($result) {
    header('Location: contacto.php?ok=1');
} else {
    header('Location: contacto.php?error=1');
}
exit;
