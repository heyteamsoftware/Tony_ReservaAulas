<?php
// Configuración del sistema de reservas — CIFP Tony Gallardo
declare(strict_types=1);

date_default_timezone_set('Atlantic/Canary');

const DB_PATH = __DIR__ . '/../data/reservas.sqlite';

// Contraseña de la zona de administración (se compara con password_verify)
// ADMIN_PASSWORD_HASH está en secreto.php (no se sube a git; ver secreto.ejemplo.php).
// En el servidor vive fuera de la carpeta web: /var/www/data/reservadeaulas/secreto.php.
// En una copia local de desarrollo puede estar en api/secreto.php.
$rutaSecreto = null;
foreach ([dirname(__DIR__, 3) . '/data/reservadeaulas/secreto.php', __DIR__ . '/secreto.php'] as $candidato) {
    if (is_file($candidato)) { $rutaSecreto = $candidato; break; }
}
if ($rutaSecreto === null) {
    http_response_code(500);
    exit('Falta secreto.php (ver api/secreto.ejemplo.php).');
}
require $rutaSecreto;
unset($rutaSecreto, $candidato);

const CONTACTO_EMAIL = 'fvazyan@canariaseducacion.es';
const CONTACTO_NOMBRE = 'Coordinación TIC';

// Página para avisar de incidencias en los equipos (ruta relativa al mismo servidor)
const INCIDENCIAS_URL = '/Tony_incidencias/';

// Días hacia atrás que se muestran en "Tus reservas" (para poder avisar de incidencias después de la clase)
const DIAS_RESERVAS_PASADAS = 7;

const MAX_DIAS = 5;              // días distintos por reserva
const MAX_HORAS_POR_RECURSO = 3; // horas por aula y día, por persona

// Ordenadores de los que dispone el carro (ajustar al número real)
const CARRO_ID = 'CARRO';
const CARRO_ORDENADORES = 30;

// Plano 3D del centro (ruta relativa al mismo servidor). Cada aula indica su espacio en el plano
// con 'plano' (el identificador de datos.js del proyecto Tony_Plano3D).
const PLANO_URL = '/Tony_Plano3D/';

const RECURSOS = [
    ['id' => 'INF1',  'nombre' => 'Informática 1', 'corto' => 'Inf. 1', 'plano' => 'p1-info1'],
    ['id' => 'INF2',  'nombre' => 'Informática 2', 'corto' => 'Inf. 2', 'plano' => 'p1-info2'],
    ['id' => 'INF3',  'nombre' => 'Informática 3', 'corto' => 'Inf. 3', 'plano' => 'p1-info3'],
    ['id' => 'CARRO', 'nombre' => 'Ordenadores de Carros', 'corto' => 'Carro', 'plano' => 'p0-inst-elec'],
    // 'aprobacion' => true: las reservas quedan "pendiente" hasta que jefatura de estudios las apruebe
    ['id' => 'EMPR', 'nombre' => 'Emprendimiento', 'corto' => 'Empr.', 'aprobacion' => true, 'plano' => 'p0-emprendimiento'],
];

// Bloqueos temporales: el profesorado no puede reservar el aula entre esas fechas (ambas incluidas).
// La administración sí puede crear reservas. Las reservas ya hechas no se borran.
const BLOQUEOS = [
    ['recurso' => 'INF2', 'desde' => '2026-11-25', 'hasta' => '2026-12-31', 'motivo' => 'En mantenimiento'],
    // Hasta nuevo aviso (inventario): '2099-12-31' significa "sin fecha de fin"
    ['recurso' => 'INF2', 'desde' => '2026-12-17', 'hasta' => '2099-12-31', 'motivo' => 'Bloqueada por inventario'],
    ['recurso' => 'CARRO', 'desde' => '2026-12-17', 'hasta' => '2099-12-31', 'motivo' => 'Bloqueados por inventario'],
];

// 'recreo' => true: se muestra pero no se puede reservar
const FRANJAS = [
    ['id' => 'M1', 'turno' => 'Mañana', 'inicio' => '08:00', 'fin' => '08:55'],
    ['id' => 'M2', 'turno' => 'Mañana', 'inicio' => '08:55', 'fin' => '09:50'],
    ['id' => 'M3', 'turno' => 'Mañana', 'inicio' => '09:50', 'fin' => '10:45'],
    ['id' => 'RM', 'turno' => 'Mañana', 'inicio' => '10:45', 'fin' => '11:15', 'recreo' => true],
    ['id' => 'M4', 'turno' => 'Mañana', 'inicio' => '11:15', 'fin' => '12:10'],
    ['id' => 'M5', 'turno' => 'Mañana', 'inicio' => '12:10', 'fin' => '13:05'],
    ['id' => 'M6', 'turno' => 'Mañana', 'inicio' => '13:05', 'fin' => '14:00'],
    ['id' => 'T1', 'turno' => 'Tarde',  'inicio' => '15:00', 'fin' => '15:55'],
    ['id' => 'T2', 'turno' => 'Tarde',  'inicio' => '15:55', 'fin' => '16:50'],
    ['id' => 'T3', 'turno' => 'Tarde',  'inicio' => '16:50', 'fin' => '17:45'],
    ['id' => 'RT', 'turno' => 'Tarde',  'inicio' => '17:45', 'fin' => '18:15', 'recreo' => true],
    ['id' => 'T4', 'turno' => 'Tarde',  'inicio' => '18:15', 'fin' => '19:10'],
    ['id' => 'T5', 'turno' => 'Tarde',  'inicio' => '19:10', 'fin' => '20:05'],
    ['id' => 'T6', 'turno' => 'Tarde',  'inicio' => '20:05', 'fin' => '21:00'],
];
