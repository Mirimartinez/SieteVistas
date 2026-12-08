<?php
/**
 * PLANTILLA — no pongas credenciales reales en este archivo ni en el repo.
 *
 * Copiá este archivo a ../private/sietevistas-smtp.php (FUERA de public_html,
 * un nivel arriba), completá los datos desde tu cuenta de correo en Ferozo
 * y no lo subas a Git: ya está en .gitignore.
 *
 * contact.php lo carga desde: dirname(__DIR__) . '/private/sietevistas-smtp.php'
 */
return [
    // Host SMTP exacto que muestra Ferozo para tu cuenta.
    'host' => 'c2721844.ferozo.com',
    'port' => 465,
    'username' => 'miri@sietevistas.com',
    'password' => 'COMPLETAR',
    'from_email' => 'miri@sietevistas.com',
    'from_name' => 'Siete Vistas',
];
