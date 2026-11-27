<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rdm_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->string('subject', 100);
            $table->unsignedTinyInteger('semester'); // 1 s.d. 12
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'subject', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rdm_scores');
    }
};