<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dosen_profiling_results')) {
            return;
        }

        Schema::create('dosen_profiling_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            // rumpun | mata_kuliah | pembimbing | penguji
            $table->string('category', 30);
            // rumpun_ilmu | mata_kuliah | keahlian
            $table->string('target_type', 30);
            $table->unsignedBigInteger('target_id');
            $table->string('target_name');
            $table->unsignedSmallInteger('ranking');
            $table->decimal('score', 5, 2)->default(0);
            $table->json('components')->nullable();
            $table->json('evidence')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'dosen_id', 'category'], 'dosen_profiling_category_index');
            $table->index(['tenant_id', 'category', 'target_type', 'target_id'], 'dosen_profiling_target_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_profiling_results');
    }
};
