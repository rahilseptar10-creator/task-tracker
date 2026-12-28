<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Halaman utama: daftar tugas, statistik, peringatan, filter, serta form tambah/ubah
Route::get('/', [TaskController::class, 'index'])->name('tasks.index');

// Menyimpan tugas baru ke database SQLite
Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');

// Memperbarui data tugas yang sudah ada
Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');

// Mengubah status tugas secara cepat (dropdown atau tombol Tandai Selesai / Buka Kembali)
Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.updateStatus');

// Menghapus tugas dari database SQLite
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
