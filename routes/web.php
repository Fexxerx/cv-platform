<?php

use Illuminate\Support\Facades\Route;

// El Front-End (HTML/CSS/JS) vive en /public y lo sirve Apache directamente.
// Esta ruta solo asegura que "/" entregue la página de inicio.
Route::get('/', fn () => response()->file(public_path('index.html')));
