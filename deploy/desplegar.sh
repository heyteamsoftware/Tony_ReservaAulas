#!/usr/bin/env bash
# Despliega la app en TGSERVER (servidor del centro).
# Uso (Git Bash, desde la carpeta del proyecto): bash deploy/desplegar.sh
#
# - Necesita deploy/servidor.env (no se sube a git; ver deploy/servidor.ejemplo.env).
# - Antes de sobrescribir, guarda una copia de la carpeta del servidor (código y datos) en COPIAS.
# - Nunca sube la base de datos (data/*.sqlite*) ni los secretos del servidor (api/secreto.php).
# - Deja los ficheros como www-data:www-data, carpetas 2775 y ficheros 664.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f deploy/servidor.env ]; then
  echo "Falta deploy/servidor.env. Cópialo desde deploy/servidor.ejemplo.env y rellénalo." >&2
  exit 1
fi
# shellcheck disable=SC1091
source deploy/servidor.env
: "${SERVIDOR:?Falta SERVIDOR en deploy/servidor.env}"
: "${DESTINO:?Falta DESTINO en deploy/servidor.env}"
: "${COPIAS:?Falta COPIAS en deploy/servidor.env}"
: "${URL_PUBLICA:?Falta URL_PUBLICA en deploy/servidor.env}"

# El servidor Oracle está congelado desde el 30/11/2026: nunca se despliega allí
case "$SERVIDOR $URL_PUBLICA" in
  *duckdns*) echo "Destino no permitido: el servidor Oracle está congelado. Despliega en TGSERVER." >&2; exit 1 ;;
esac

# 1) Paquete local con la app (sin base de datos ni secretos)
PAQUETE="$(mktemp -u)-reservadeaulas.tgz"
tar czf "$PAQUETE" --exclude='data/*.sqlite*' --exclude='api/secreto.php' \
  .htaccess .gitignore index.html admin.html api css js img data
REMOTO="/tmp/reservadeaulas-despliegue-$$.tgz"
scp -q "$PAQUETE" "$SERVIDOR:$REMOTO"
rm -f "$PAQUETE"

# 2) En el servidor: comprobar PHP, copia previa, instalar y permisos
ssh "$SERVIDOR" bash -s -- "$DESTINO" "$COPIAS" "$REMOTO" <<'EN_SERVIDOR'
set -euo pipefail
DESTINO="$1"; COPIAS="$2"; PAQ="$3"
TMP="$(mktemp -d)"
trap 'rm -rf "$PAQ" "$TMP"' EXIT

[ -d "$DESTINO" ] || { echo "No existe $DESTINO en el servidor." >&2; exit 1; }

# Comprobar la sintaxis PHP antes de tocar nada
tar xzf "$PAQ" -C "$TMP"
for f in "$TMP"/api/*.php; do
  php -l "$f" >/dev/null || { echo "Error de sintaxis en $(basename "$f"): no se despliega nada." >&2; exit 1; }
done

# Copia de seguridad de la carpeta actual (código y datos)
mkdir -p "$COPIAS"
COPIA="$COPIAS/$(basename "$DESTINO")-antes-desplegar-$(date +%Y%m%d-%H%M%S).tar.gz"
sudo tar czf "$COPIA" -C "$(dirname "$DESTINO")" "$(basename "$DESTINO")"
sudo chown "$(id -u):$(id -g)" "$COPIA"
echo "Copia previa: $COPIA"

# Instalar (el paquete no lleva la base de datos ni api/secreto.php)
sudo tar xzf "$PAQ" -C "$DESTINO" --no-same-owner

# Permisos de TGSERVER
sudo chown -R www-data:www-data "$DESTINO"
sudo find "$DESTINO" -type d -exec chmod 2775 {} +
sudo find "$DESTINO" -type f -exec chmod 664 {} +
echo "Instalado en $DESTINO"
EN_SERVIDOR

# 3) Probar la dirección pública
echo "Comprobando $URL_PUBLICA"
FALLOS=0
comprobar() {
  local ruta="$1" esperado="$2" codigo
  codigo="$(curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$URL_PUBLICA$ruta")"
  if [ "$codigo" = "$esperado" ]; then
    echo "  OK   $codigo  /$ruta"
  else
    echo "  MAL  $codigo (se esperaba $esperado)  /$ruta"
    FALLOS=$((FALLOS + 1))
  fi
}
comprobar "" 200
comprobar "admin.html" 200
comprobar "api/api.php?accion=config" 200
comprobar "api/secreto.php" 403
comprobar "data/reservas.sqlite" 403

if [ "$FALLOS" -eq 0 ]; then
  echo "Desplegado y comprobado: $URL_PUBLICA"
else
  echo "Hay $FALLOS comprobaciones fallidas. Para volver atrás, usa la copia previa indicada arriba." >&2
  exit 1
fi
