<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cpmks')) {
            Schema::create('cpmks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('mata_kuliah_id')->constrained('mata_kuliahs')->cascadeOnDelete();
                $table->string('code', 32);
                $table->text('description');
                // Persentase kontribusi CPMK terhadap nilai akhir MK.
                $table->decimal('bobot', 5, 2)->default(0);
                $table->unsignedTinyInteger('sequence')->default(1);
                $table->timestamps();
                $table->unique(['tenant_id', 'mata_kuliah_id', 'code']);
            });
        }

        if (! Schema::hasTable('cpl_cpmk')) {
            Schema::create('cpl_cpmk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('cpl_id')->constrained('cpls')->cascadeOnDelete();
                $table->foreignId('cpmk_id')->constrained('cpmks')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['tenant_id', 'cpl_id', 'cpmk_id']);
            });
        }

        if (! Schema::hasTable('sub_cpmks')) {
            Schema::create('sub_cpmks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('cpmk_id')->constrained('cpmks')->cascadeOnDelete();
                $table->string('code', 32);
                $table->text('description');
                $table->text('indikator')->nullable();
                $table->decimal('bobot', 5, 2)->default(0);
                $table->unsignedTinyInteger('sequence')->default(1);
                $table->timestamps();
                $table->unique(['tenant_id', 'cpmk_id', 'code']);
            });
        }

        if (! Schema::hasTable('rps')) {
            Schema::create('rps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('mata_kuliah_id')->constrained('mata_kuliahs')->cascadeOnDelete();
                $table->foreignId('kurikulum_id')->nullable()->constrained('kurikulums')->nullOnDelete();
                $table->foreignId('koordinator_dosen_id')->nullable()->constrained('dosens')->nullOnDelete();
                $table->string('code', 60);
                // obe = RPS berbasis CPL/CPMK/Sub-CPMK; reguler = RPS konvensional (TIU/TIK, pokok bahasan).
                $table->string('jenis', 20);
                $table->string('nama_mk_en')->nullable();
                $table->text('deskripsi')->nullable();
                $table->text('tujuan_umum')->nullable();
                $table->json('bahan_kajian')->nullable();
                $table->json('pustaka_utama')->nullable();
                $table->json('pustaka_pendukung')->nullable();
                $table->json('media_pembelajaran')->nullable();
                $table->json('komponen_penilaian')->nullable();
                $table->unsignedTinyInteger('revisi')->default(0);
                $table->date('tanggal_penyusunan')->nullable();
                $table->string('status', 20)->default('draft');
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
                $table->index(['tenant_id', 'mata_kuliah_id', 'jenis']);
            });
        }

        if (! Schema::hasTable('rps_pertemuans')) {
            Schema::create('rps_pertemuans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('rps_id')->constrained('rps')->cascadeOnDelete();
                $table->foreignId('sub_cpmk_id')->nullable()->constrained('sub_cpmks')->nullOnDelete();
                $table->unsignedTinyInteger('minggu_ke');
                $table->boolean('is_ujian')->default(false);
                $table->text('tujuan_khusus')->nullable();
                $table->string('pokok_bahasan');
                $table->text('materi')->nullable();
                $table->text('indikator')->nullable();
                $table->text('kriteria_penilaian')->nullable();
                $table->string('bentuk_penilaian')->nullable();
                $table->string('metode_pembelajaran')->nullable();
                $table->text('pembelajaran_luring')->nullable();
                $table->text('pembelajaran_daring')->nullable();
                $table->text('pengalaman_belajar')->nullable();
                $table->string('media')->nullable();
                $table->string('referensi')->nullable();
                $table->decimal('bobot', 5, 2)->default(0);
                $table->timestamps();
                $table->unique(['tenant_id', 'rps_id', 'minggu_ke']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rps_pertemuans');
        Schema::dropIfExists('rps');
        Schema::dropIfExists('sub_cpmks');
        Schema::dropIfExists('cpl_cpmk');
        Schema::dropIfExists('cpmks');
    }
};
