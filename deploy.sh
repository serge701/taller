#!/bin/bash
# Deploy de Taller en el servidor: trae el código y aplica migraciones pendientes.
# Uso (desde cualquier carpeta):  ~/taller.ninubo.com/deploy.sh
set -e
cd "$(dirname "$0")"

echo "== git pull =="
git pull origin main

echo
echo "== migraciones =="
php migrate.php
