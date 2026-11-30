<?php
// Copia este fichero como secreto.php y pon aquí el hash de la contraseña de administración.
// En el servidor va fuera de la carpeta web: /var/www/data/reservadeaulas/secreto.php
// (www-data:root, carpeta 700, fichero 600). En local, en api/secreto.php.
// Generarlo en el servidor:  php -r 'echo password_hash("TU_CONTRASEÑA", PASSWORD_DEFAULT);'
declare(strict_types=1);

const ADMIN_PASSWORD_HASH = '$2y$10$CAMBIA_ESTO';
