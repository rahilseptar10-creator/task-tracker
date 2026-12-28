<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel tasks di database SQLite untuk menyimpan tugas kuliah.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 120);
            $table->string('mata_kuliah', 80);
            $table->date('deadline')->index();
            // Nilai status: belum, dikerjakan, atau selesai
            $table->string('status', 20)->default('belum')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel tasks saat migrasi di-rollback.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
