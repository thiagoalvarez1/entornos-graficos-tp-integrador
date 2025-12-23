<?php
// includes/EmailSender.php
require_once 'config.php';
require_once 'vendor/autoload.php'; // Si usas PHPMailer via Composer
// O si lo tienes manual:
// require_once 'PHPMailer/PHPMailer.php';
// require_once 'PHPMailer/SMTP.php';
// require_once 'PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class EmailSender
{
    private $mailer;

    public function __construct()
    {
        $this->mailer = new PHPMailer(true);

        try {
            // Configuración del servidor
            $this->mailer->SMTPDebug = SMTP::DEBUG_OFF; // Cambia a DEBUG_SERVER para ver errores
            $this->mailer->isSMTP();
            $this->mailer->Host = SMTP_HOST;
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = SMTP_USERNAME;
            $this->mailer->Password = SMTP_PASSWORD;
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = SMTP_PORT;
            $this->mailer->CharSet = 'UTF-8';

            // Remitente
            $this->mailer->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $this->mailer->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);

        } catch (Exception $e) {
            error_log("Error inicializando PHPMailer: " . $e->getMessage());
        }
    }

    public function sendVerificationEmail($toEmail, $toName, $verificationToken)
    {
        try {
            // Destinatario
            $this->mailer->addAddress($toEmail, $toName);

            // Contenido del email
            $this->mailer->isHTML(true);
            $this->mailer->Subject = 'Verifica tu cuenta - ' . SITE_NAME;

            $verificationUrl = SITE_URL . 'verify-email.php?token=' . $verificationToken;

            $htmlContent = '
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>Verifica tu cuenta</title>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; text-align: center; color: white; border-radius: 10px 10px 0 0; }
                    .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                    .button { display: inline-block; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 5px; font-weight: bold; }
                    .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>' . SITE_NAME . '</h1>
                    </div>
                    <div class="content">
                        <h2>¡Hola ' . htmlspecialchars($toName) . '!</h2>
                        <p>Gracias por registrarte en ' . SITE_NAME . '. Para activar tu cuenta, por favor haz clic en el siguiente botón:</p>
                        
                        <p style="text-align: center; margin: 30px 0;">
                            <a href="' . $verificationUrl . '" class="button">
                                VERIFICAR MI CUENTA
                            </a>
                        </p>
                        
                        <p>O copia y pega este enlace en tu navegador:</p>
                        <p style="background: #eee; padding: 10px; border-radius: 5px; word-break: break-all;">
                            ' . $verificationUrl . '
                        </p>
                        
                        <p><strong>Este enlace expirará en 24 horas.</strong></p>
                        
                        <p>Si no solicitaste este registro, puedes ignorar este mensaje.</p>
                    </div>
                    <div class="footer">
                        <p>© ' . date('Y') . ' ' . SITE_NAME . '. Todos los derechos reservados.</p>
                    </div>
                </div>
            </body>
            </html>';

            $plainContent = "¡Hola $toName!\n\n";
            $plainContent .= "Gracias por registrarte en " . SITE_NAME . ".\n\n";
            $plainContent .= "Para verificar tu cuenta, por favor visita el siguiente enlace:\n";
            $plainContent .= $verificationUrl . "\n\n";
            $plainContent .= "Este enlace expirará en 24 horas.\n\n";
            $plainContent .= "Si no solicitaste este registro, puedes ignorar este mensaje.\n\n";
            $plainContent .= "Saludos,\nEl equipo de " . SITE_NAME;

            $this->mailer->Body = $htmlContent;
            $this->mailer->AltBody = $plainContent;

            // Enviar email
            $this->mailer->send();

            // Guardar log de éxito
            $logMessage = "[" . date('Y-m-d H:i:s') . "] Email enviado exitosamente a: " . $toEmail . "\n";
            file_put_contents('email_success.log', $logMessage, FILE_APPEND);

            return true;

        } catch (Exception $e) {
            // Guardar error en log
            $logMessage = "[" . date('Y-m-d H:i:s') . "] ERROR enviando email a " . $toEmail . ": " . $this->mailer->ErrorInfo . "\n";
            file_put_contents('email_errors.log', $logMessage, FILE_APPEND);

            // También mostrar en debug
            error_log("Error PHPMailer: " . $this->mailer->ErrorInfo);

            return false;
        }
    }

    private function saveVerificationLinkToFile($email, $name, $url, $token)
    {
        $logMessage = "=== FALLBACK - EMAIL NO ENVIADO ===\n";
        $logMessage .= "Para: " . $email . " (" . $name . ")\n";
        $logMessage .= "Link de verificación: " . $url . "\n";
        $logMessage .= "Token: " . $token . "\n";
        $logMessage .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "=================================\n\n";

        file_put_contents('verification_links_fallback.log', $logMessage, FILE_APPEND);
    }

public function sendContactEmail($nombre, $email, $telefono, $asunto, $mensaje)
    {
        try {
            // Mail del administrador
            $this->mailer->addAddress(SMTP_FROM_EMAIL, SITE_NAME . ' - Admin');
        // Responder al usuario
        $this->mailer->addReplyTo($email, $nombre);

        // Asunto del mail
        $this->mailer->Subject = 'Nuevo mensaje de contacto - ' . SITE_NAME;

        // Cuerpo HTML
        $this->mailer->Body = "
            <h2>Nuevo mensaje de contacto</h2>
            <p><strong>Nombre:</strong> {$nombre}</p>
            <p><strong>Email:</strong> {$email}</p>
            <p><strong>Teléfono:</strong> {$telefono}</p>
            <p><strong>Asunto:</strong> {$asunto}</p>
            <hr>
            <p><strong>Mensaje:</strong></p>
            <p>" . nl2br(htmlspecialchars($mensaje)) . "</p>
        ";

        // Texto plano
        $this->mailer->AltBody =
            "Nuevo mensaje de contacto\n\n" .
            "Nombre: {$nombre}\n" .
            "Email: {$email}\n" .
            "Teléfono: {$telefono}\n" .
            "Asunto: {$asunto}\n\n" .
            "Mensaje:\n{$mensaje}";

        $this->mailer->send();
        return true;

    } catch (Exception $e) {
        error_log("Error enviando contacto: " . $this->mailer->ErrorInfo);
        return false;
    }
}

}
?>