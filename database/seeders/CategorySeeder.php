<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Definimos un array con los rubros comerciales típicos
        $categories = [
            'Gastronomía',
            'Indumentaria y Calzado',
            'Panaderías y Confiterías',
            'Supermercados y Almacenes',
            'Estética y Salud',
            'Construcción y Hogar',
            'Servicios Profesionales',
            'Tecnología y Electrónica'
        ];

        foreach ($categories as $categoryName) {
            Category::create([
                'name'        => $categoryName,
                'slug'        => Str::slug($categoryName),
                'description' => "Comercios y locales pertenecientes al rubro de " . strtolower($categoryName) . ".",
                'is_active'   => true,
            ]);
        }
    }
}