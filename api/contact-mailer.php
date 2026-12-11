<?php
/**
 * Script de envío de correos para el formulario de contacto de Barcino Meats
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'type' => 'error',
        'text' => 'Invalid request method.'
    ]);
    exit;
}

// Honeypot anti-spam: si un bot rellena este campo oculto, simulamos éxito sin enviar correo
if (!empty($_POST['website'])) {
    echo json_encode([
        'type' => 'success',
        'text' => 'Thank you! Your message has been sent successfully.'
    ]);
    exit;
}

require_once __DIR__ . "/PHPMailer/Exception.php";
require_once __DIR__ . "/PHPMailer/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/SMTP.php";

$firstName = isset($_POST['firstName']) ? trim(strip_tags((string)$_POST['firstName'])) : '';
$lastName  = isset($_POST['lastName']) ? trim(strip_tags((string)$_POST['lastName'])) : '';
$email     = isset($_POST['userEmail']) ? trim((string)filter_var($_POST['userEmail'], FILTER_SANITIZE_EMAIL)) : '';
$phone     = isset($_POST['userPhone']) ? trim(strip_tags((string)$_POST['userPhone'])) : '';
$message   = isset($_POST['userMessage']) ? trim(strip_tags((string)$_POST['userMessage'])) : '';

if ($firstName === '' || $lastName === '' || $email === '' || $phone === '' || $message === '') {
    http_response_code(400);
    echo json_encode([
        'type' => 'error',
        'text' => 'Please provide all required fields.'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'type' => 'error',
        'text' => 'Please enter a valid email address.'
    ]);
    exit;
}

$safeFirstName = htmlspecialchars($firstName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeLastName  = htmlspecialchars($lastName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeEmail     = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safePhone     = htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeMessage   = nl2br(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));

$mail = new PHPMailer(true);
$recipient = "pedro@barcinomeats.co.uk";

try {
    $mail->CharSet = 'UTF-8';

    // Remitente del propio dominio para mejorar entregabilidad (SPF/DMARC) y Reply-To del visitante
    $mail->setFrom('web@barcinomeats.co.uk', 'Barcino Meats Website');
    $mail->addAddress($recipient, 'Barcino Meats');
    $mail->addReplyTo($email, "$firstName $lastName");

    $mail->isHTML(true);
    $mail->Subject = "New contact request from: $firstName $lastName";
    $mail->Body    = "
        <h3>New Contact Message</h3>
        <p><strong>Name:</strong> {$safeFirstName} {$safeLastName}</p>
        <p><strong>Email:</strong> {$safeEmail}</p>
        <p><strong>Phone:</strong> {$safePhone}</p>
        <p><strong>Message:</strong><br>{$safeMessage}</p>
    ";
    $mail->AltBody = "New Contact Message\n"
        . "Name: {$firstName} {$lastName}\n"
        . "Email: {$email}\n"
        . "Phone: {$phone}\n\n"
        . "Message:\n{$message}\n";

    $mail->send();

    echo json_encode([
        'type' => 'success',
        'text' => 'Thank you! Your message has been sent successfully.'
    ]);
} catch (Exception $e) {
    error_log('Barcino contact-mailer error: ' . $mail->ErrorInfo);
    http_response_code(500);
    echo json_encode([
        'type' => 'error',
        'text' => 'Unable to send your message right now. Please try again or email pedro@barcinomeats.co.uk.'
    ]);
}
