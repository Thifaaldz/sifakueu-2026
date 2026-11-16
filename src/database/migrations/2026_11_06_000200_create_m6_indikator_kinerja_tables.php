<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Proposal Revisi 57 — M6 (ERD Gambar 4.22): satu CPL memiliki banyak indikator kinerja (IK),
 * CPMK dipetakan ke IK beserta bobotnya melalui pemetaan_cpmk_ik, nilai mahasiswa dipetakan
 * melalui CPMK dan IK menjadi skor_ik_mahasiswa, lalu skor CPL diperoleh dari skor IK.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('indikator_kinerjas')) {
            Schema::create('indikator_kinerjas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('cpl_id')->constrained('cpls')->cascadeOnDelete();
                $table->string('code', 40);
                $table->text('description');
                $table->decimal('bobot', 6, 2)->default(1);
                $table->unsignedInteger('sequence')->default(1);
                $table->timestamps();
                $table->unique(['tenant_id', 'cpl_id', 'code'], 'ik_unique_code');
            });
        }

        if (! Schema::hasTable('cpmk_ik')) {
            Schema::create('cpmk_ik', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('cpmk_id')->constrained('cpmks')->cascadeOnDelete();
                $table->foreignId('indikator_kinerja_id')->constrained('indikator_kinerjas')->cascadeOnDelete();
                $table->decimal('bobot', 6, 2)->default(1);
                $table->timestamps();
                $table->unique(['cpmk_id', 'indikator_kinerja_id'], 'cpmk_ik_unique');
            });
        }

        if (! Schema::hasTable('mahasiswa_ik_scores')) {
            Schema::create('mahasiswa_ik_scores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
                $table->foreignId('indikator_kinerja_id')->constrained('indikator_kinerjas')->cascadeOnDelete();
                $table->decimal('score', 6, 2)->default(0);
                $table->timestamp('calculated_at')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();
                $table->unique(['mahasiswa_id', 'indikator_kinerja_id'], 'mahasiswa_ik_unique');
            });
        }

        $this->backfillDefaultIndicators();
    }

    /**
     * Dataset RPS belum memuat daftar IK resmi per CPL. Agar perhitungan CPMK → IK → CPL tetap
     * berjalan, setiap CPL yang belum memiliki IK diberi satu IK bawaan, dan pemetaan CPMK → CPL
     * yang sudah ada diturunkan menjadi pemetaan CPMK → IK. Prodi dapat menambah/mengubah IK
     * dan bobot pemetaannya melalui menu Indikator Kinerja.
     */
    private function backfillDefaultIndicators(): void
    {
        if (! Schema::hasTable('cpls')) {
            return;
        }

        $now = now();

        DB::table('cpls')->orderBy('id')->get(['id', 'tenant_id', 'code', 'description', 'name'])->each(function ($cpl) use ($now) {
            $exists = DB::table('indikator_kinerjas')->where('cpl_id', $cpl->id)->exists();

            if (! $exists) {
                DB::table('indikator_kinerjas')->insert([
                    'tenant_id' => $cpl->tenant_id,
                    'cpl_id' => $cpl->id,
                    'code' => ($cpl->code ?: 'CPL' . $cpl->id) . '.IK1',
                    'description' => $cpl->description ?: ($cpl->name ?: 'Indikator kinerja ' . $cpl->code),
                    'bobot' => 1,
                    'sequence' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        if (! Schema::hasTable('cpl_cpmk')) {
            return;
        }

        DB::table('cpl_cpmk')->orderBy('id')->get(['tenant_id', 'cpl_id', 'cpmk_id'])->each(function ($row) use ($now) {
            $indicatorIds = DB::table('indikator_kinerjas')->where('cpl_id', $row->cpl_id)->pluck('id');

            foreach ($indicatorIds as $indicatorId) {
                DB::table('cpmk_ik')->updateOrInsert(
                    ['cpmk_id' => $row->cpmk_id, 'indikator_kinerja_id' => $indicatorId],
                    ['tenant_id' => $row->tenant_id, 'bobot' => 1, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_ik_scores');
        Schema::dropIfExists('cpmk_ik');
        Schema::dropIfExists('indikator_kinerjas');
    }
};
