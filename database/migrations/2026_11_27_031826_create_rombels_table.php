<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rombels', function (Blueprint $table) {
            $table->id();
            $table->string('tingkat', 2)->index(); // 1 s.d. 6
            $table->string('kode', 20)->unique();  // 1-A, 1-B, dst.
            $table->foreignId('wali_guru_id')
                ->nullable()
                ->constrained('gurus')
                ->nullOnDelete();
            $table->string('wali_nama')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rombels');
    }
};