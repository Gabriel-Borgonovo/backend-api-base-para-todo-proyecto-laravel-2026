#!/bin/bash

# Este comando hace que el script se mueva automáticamente 
# a la carpeta donde esté guardado, sin importar el nombre del dominio.
cd "$(dirname "$0")"

echo "🚀 Iniciando despliegue universal..."

echo "📥 Sincronizando con GitHub..."
git fetch --all
git reset --hard origin/master

echo "📦 Instalando dependencias PHP..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "🗄️ Actualizando base de datos..."
php artisan migrate --force

echo "🧹 Limpiando caché..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:clear

echo "✅ ¡Despliegue completado con éxito!"