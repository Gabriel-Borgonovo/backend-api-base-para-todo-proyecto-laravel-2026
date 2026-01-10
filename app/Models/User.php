<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * Atributos asignables masivamente.
     * Se añadió 'profile_image' para el soporte de avatares.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_image',
    ];

    /**
     * Atributos ocultos para la serialización JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Atributos dinámicos que se adjuntan automáticamente al JSON.
     */
    protected $appends = ['profile_image_url'];

    /**
     * Conversión de tipos nativos.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Accesor para obtener la URL completa de la imagen de perfil.
     * Optimizado para Hostinger (Disco Custom).
     */
//    protected function profileImageUrl(): Attribute
//     {
//         return Attribute::get(function () {
//             if ($this->profile_image) {
//                 // asset() genera la URL correcta basándose en APP_URL 
//                 // ya sea en local (localhost:8000) o producción (tusitio.com)
//                 return asset($this->profile_image);
//             }

//             return "https://ui-avatars.com/api/?name=" . urlencode($this->name);
//         });
//     }

   protected function profileImageUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->profile_image) {
                // Usamos asset() para asegurar que pegue el APP_URL completo al inicio
                return asset('storage/' . $this->profile_image);
            }

            return "https://ui-avatars.com/api/?name=" . urlencode($this->name) . "&color=7F9CF5&background=EBF4FF";
        });
    }
}
