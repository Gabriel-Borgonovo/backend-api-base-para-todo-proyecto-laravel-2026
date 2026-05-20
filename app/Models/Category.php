<?php

namespace App\Models; // O namespace App\Models; según tu estructura

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /**
     * Los atributos que se pueden asignar de forma masiva.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    /**
     * Los atributos que deben ser casteados a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relación: Una categoría tiene muchos comercios.
     * * @return HasMany
     */
    /*public function shops(): HasMany
    {
        // Apunta al modelo Shop que crearemos en el siguiente paso
        return $this->hasMany(Shop::class);
    }*/
}
