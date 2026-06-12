<?php

use Illuminate\Support\Facades\Route;

// Redirect root ke beranda.php
Route::get('/', function () {
    return redirect('/legacy/beranda.php');
});

// Route untuk file PHP di folder legacy
Route::get('/legacy/{file}.php', function ($file) {
    $filepath = public_path("legacy/{$file}.php");
    if (file_exists($filepath)) {
        return require $filepath;
    }
    abort(404);
});

Route::get('/legacy/{file}', function ($file) {
    $filepath = public_path("legacy/{$file}");
    if (file_exists($filepath) && pathinfo($filepath, PATHINFO_EXTENSION) === 'php') {
        return require $filepath;
    }
    abort(404);
});

Route::get('/legacy', function () {
    return redirect('/legacy/beranda.php');
});

// Route untuk folder uploads
Route::get('/uploads/{file}', function ($file) {
    $filepath = public_path("legacy/uploads/{$file}");
    if (file_exists($filepath)) {
        return response()->file($filepath);
    }
    abort(404);
});
