# Reserva de Salas y Ordenadores — CIFP Tony Gallardo

- Web: https://cifptonygallardo.sargo-kanyu.ts.net/reservadeaulas/
- Administración: https://cifptonygallardo.sargo-kanyu.ts.net/reservadeaulas/admin.html
- Servidor: TGSERVER, carpeta `/var/www/html/reservadeaulas/` (desde el 30/11/2026).

## Cómo funciona
1. El profesorado escribe su nombre y su ciclo, elige el aula y pulsa las horas libres del calendario.
2. Puede tener hasta 5 días con reservas a la vez (las pasadas no cuentan) y 3 horas por aula y día.
3. Cada reserva queda ligada al navegador que la hizo: solo ese equipo puede editarla o quitarla.
4. Emprendimiento requiere la aprobación de jefatura de estudios: la reserva queda «Pendiente de aprobación» hasta que se apruebe desde la administración.
5. Un aula se puede bloquear temporalmente (por ejemplo, por mantenimiento) en `BLOQUEOS` de `api/config.php`.

## Ajustes
- **Contraseña de administración y secretos:** `secreto.php`, que no se sube a git ni se despliega.
  En el servidor está fuera de la carpeta web: `/var/www/data/reservadeaulas/secreto.php`
  (propietario `www-data:root`, carpeta 700, fichero 600). En una copia local puede estar en `api/secreto.php`.
  Copia `api/secreto.ejemplo.php` y pon el hash. Para generarlo:
  `php -r 'echo password_hash("TU_CONTRASEÑA", PASSWORD_DEFAULT);'`
- **Aulas, franjas, límites, bloqueos, correo de contacto y ordenadores del carro:** `api/config.php`.

## Desplegar cambios
1. Crea `deploy/servidor.env` a partir de `deploy/servidor.ejemplo.env` (no se sube a git).
2. Desde Git Bash, en esta carpeta:

       bash deploy/desplegar.sh

El script comprueba el PHP, guarda una copia de la carpeta del servidor antes de tocar nada,
instala los ficheros con los permisos del servidor (www-data, carpetas 2775, ficheros 664) y
prueba la dirección pública. No toca la base de datos (`data/reservas.sqlite`) ni `api/secreto.php`.
