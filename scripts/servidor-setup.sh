#!/usr/bin/env bash
# Instala y publica la plataforma en una VM Debian/Ubuntu (ej. Google Compute Engine).
# Uso (en la VM):  curl -fsSL https://raw.githubusercontent.com/Fexxerx/cv-platform/main/scripts/servidor-setup.sh | bash
# Volver a ejecutarlo actualiza el código y reconstruye, sin borrar datos.
set -euo pipefail
REPO="${REPO:-https://github.com/Fexxerx/cv-platform.git}"
DIR="$HOME/cv-platform"

# 1) Docker (repositorio oficial) si no está instalado.
if ! command -v docker >/dev/null; then
  sudo apt-get update -y
  sudo apt-get install -y ca-certificates curl git
  . /etc/os-release
  sudo install -m 0755 -d /etc/apt/keyrings
  sudo curl -fsSL "https://download.docker.com/linux/${ID}/gpg" -o /etc/apt/keyrings/docker.asc
  echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/${ID} ${VERSION_CODENAME} stable" \
    | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
  sudo apt-get update -y
  sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi

# 2) Swap de 2 GB (la VM e2-micro tiene solo 1 GB de RAM).
if ! sudo swapon --show | grep -q /swapfile; then
  sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
  sudo mkswap /swapfile >/dev/null && sudo swapon /swapfile
  grep -q /swapfile /etc/fstab || echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab >/dev/null
fi

# 3) Código fuente.
if [ -d "$DIR/.git" ]; then git -C "$DIR" pull --ff-only; else git clone "$REPO" "$DIR"; fi
cd "$DIR"

# 4) Secretos y dominio (solo la primera vez). El dominio usa sslip.io: IP 1.2.3.4 -> 1-2-3-4.sslip.io
if [ ! -f .env ]; then
  IP=$(curl -fsS -H "Metadata-Flavor: Google" \
    http://metadata.google.internal/computeMetadata/v1/instance/network-interfaces/0/access-configs/0/external-ip 2>/dev/null \
    || curl -fsS https://api.ipify.org)
  rnd() { openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "$1"; }
  cat > .env <<ENV
DOMAIN=${IP//./-}.sslip.io
APP_KEY=base64:$(openssl rand -base64 32)
JWT_SECRET=$(rnd 64)
DB_PASSWORD=$(rnd 24)
DB_ROOT_PASSWORD=$(rnd 24)
SEED_PASSWORD_MICKECHNY=$(rnd 14)
SEED_PASSWORD_FELIPE=$(rnd 14)
ENV
  chmod 600 .env
  echo ">> Se creó $DIR/.env con contraseñas nuevas."
fi

# 5) Construir y levantar.
sudo docker compose -f compose.yaml -f compose.prod.yaml up -d --build

set -a; . ./.env; set +a
echo
echo "=============================================="
echo " Sitio:   https://${DOMAIN}"
echo " Usuarios (solo en este servidor):"
echo "   mickechny@cvteam.test  /  ${SEED_PASSWORD_MICKECHNY}"
echo "   felipe@cvteam.test     /  ${SEED_PASSWORD_FELIPE}"
echo " (Para verlas de nuevo: cat $DIR/.env)"
echo "=============================================="
