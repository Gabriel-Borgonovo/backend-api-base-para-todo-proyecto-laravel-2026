<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/setup-storage', function () {
    // Si ya existe el enlace o la carpeta, la borramos para evitar conflictos
    if (file_exists(public_path('storage'))) {
        File::delete(public_path('storage'));
    }

    // Creamos el enlace simbólico usando la función de PHP nativa
    symlink(storage_path('app/public'), public_path('storage'));

    return 'Enlace simbólico creado con éxito.';
});