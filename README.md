# 🚀 Laravel API Base - v2026

Este es mi Boilerplate profesional para APIs robustas. 
Incluye autenticación, roles y despliegue automatizado.

## 🛠️ Tecnologías
- **Laravel 11** & **PHP 8.3**
- **Sanctum:** Autenticación por Tokens/Cookies.
- **Spatie Permissions:** Gestión de Roles y Permisos.
- **CORS:** Configurado para desarrollo local y producción.

## ⚙️ Instalación en 3 Pasos
1. `composer install`
2. `cp .env.example .env` (Configurar DB y SANCTUM_STATEFUL_DOMAINS).
3. `php artisan migrate --seed`

## 📦 Despliegue (Hostinger)
Este repo incluye un script `deploy.sh`. 
En el servidor, simplemente ejecuta: `./deploy.sh`

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
