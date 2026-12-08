<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

const CONTACT_RECIPIENT = 'miri@sietevistas.com';

function redirectWithStatus(string $status): void
{
    header('Location: /?contacto=' . rawurlencode($status) . '#contacto', true, 303);
    exit;
}

function postText(string $key, int $maxBytes, bool $multiline = false): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }

    $value = trim(str_replace("\0", '', $value));
    if (preg_match('//u', $value) !== 1 || strlen($value) > $maxBytes) {
        return '';
    }

    if ($multiline) {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    } else {
        $value = preg_replace('/[\x00-\x20\x7F]+/u', ' ', $value) ?? '';
    }

    return trim($value);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

// A filled honeypot is treated as a successful submission without sending email.
if (postText('website', 500) !== '') {
    redirectWithStatus('enviado');
}

$startedAtRaw = $_POST['started_at'] ?? '';
$startedAt = is_string($startedAtRaw) ? filter_var($startedAtRaw, FILTER_VALIDATE_INT) : false;
$elapsedMs = $startedAt === false ? 0 : (int) round(microtime(true) * 1000) - (int) $startedAt;
if ($startedAt === false || $elapsedMs < 1000 || $elapsedMs > 604800000) {
    redirectWithStatus('error');
}

$name = postText('name', 480);
$businessName = postText('business_name', 640);
$email = postText('email', 254);
$phone = postText('phone', 160);
$businessAndGoal = postText('business_and_goal', 12000, true);

if (
    strlen($name) < 2
    || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    || strlen($businessAndGoal) < 5
) {
    redirectWithStatus('error');
}

try {
    $configPath = dirname(__DIR__) . '/private/sietevistas-smtp.php';
    if (!is_file($configPath) || !is_readable($configPath)) {
        throw new RuntimeException('Private SMTP configuration is missing or unreadable.');
    }

    $config = require $configPath;
    if (!is_array($config)) {
        throw new RuntimeException('Private SMTP configuration must return an array.');
    }

    $requiredConfig = ['host', 'username', 'password', 'from_email', 'from_name'];
    foreach ($requiredConfig as $key) {
        if (!isset($config[$key]) || !is_string($config[$key]) || trim($config[$key]) === '') {
            throw new RuntimeException('Private SMTP configuration is incomplete: ' . $key . '.');
        }
    }

    $portValue = $config['port'] ?? null;
    if (
        (!is_int($portValue) && !is_string($portValue))
        || (is_string($portValue) && trim($portValue) === '')
    ) {
        throw new RuntimeException('Private SMTP configuration is incomplete: port.');
    }

    $port = filter_var($portValue, FILTER_VALIDATE_INT);
    if (
        $port === false
        || $port < 1
        || $port > 65535
        || filter_var($config['from_email'], FILTER_VALIDATE_EMAIL) === false
    ) {
        throw new RuntimeException('Private SMTP configuration has invalid values.');
    }

    require_once __DIR__ . '/vendor/phpmailer/src/Exception.php';
    require_once __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/vendor/phpmailer/src/SMTP.php';

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = trim($config['host']);
    $mail->SMTPAuth = true;
    $mail->Username = trim($config['username']);
    $mail->Password = $config['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = (int) $port;
    $mail->Timeout = 12;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->isHTML(false);
    $mail->setFrom(trim($config['from_email']), trim($config['from_name']));
    $mail->addAddress(CONTACT_RECIPIENT);
    $mail->addReplyTo($email, $name);
    $mail->Subject = 'Nueva consulta desde el sitio — Siete Vistas';
    $mail->Body = implode("\n", [
        'Nueva consulta recibida desde el sitio de Siete Vistas.',
        '',
        'Nombre: ' . $name,
        'Negocio: ' . ($businessName !== '' ? $businessName : 'No indicado'),
        'Email: ' . $email,
        'Teléfono/WhatsApp: ' . ($phone !== '' ? $phone : 'No indicado'),
        '',
        'Tipo de negocio y área que quiere mejorar:',
        $businessAndGoal,
    ]);
    $mail->send();
    redirectWithStatus('enviado');
} catch (Throwable $error) {
    error_log('Siete Vistas contact form: ' . $error->getMessage());
    redirectWithStatus('error');
}
