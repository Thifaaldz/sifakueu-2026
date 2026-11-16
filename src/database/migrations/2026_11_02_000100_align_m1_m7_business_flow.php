<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom pendukung alur bisnis M1–M7 sesuai BPMN dan flowchart proposal (subbab 4.1.4–4.1.5).
 */
return new class extends Migration
{
    public function up(): void
    {
        // M4: KRS/KHS hasil unggahan SIAKAD.
        Schema::table('krs', function (Blueprint $table) {
            $this->addColumn($table, 'krs', 'source', fn () => $table->string('source', 30)->nullable()->after('status'));
            $this->addColumn($table, 'krs', 'krs_file_id', fn () => $table->unsignedBigInteger('krs_file_id')->nullable());
            $this->addColumn($table, 'krs', 'khs_file_id', fn () => $table->unsignedBigInteger('khs_file_id')->nullable());
            $this->addColumn($table, 'krs', 'ips', fn () => $table->decimal('ips', 4, 2)->nullable());
            $this->addColumn($table, 'krs', 'extracted_payload', fn () => $table->json('extracted_payload')->nullable());
        });

        // M5: rumpun ilmu dosen hasil TF-IDF disimpan pada profil dosen.
        Schema::table('dosens', function (Blueprint $table) {
            $this->addColumn($table, 'dosens', 'rumpun_score', fn () => $table->decimal('rumpun_score', 5, 2)->nullable());
            $this->addColumn($table, 'dosens', 'rumpun_determined_at', fn () => $table->timestamp('rumpun_determined_at')->nullable());
        });

        // M7: rumpun ilmu judul TA, pemilihan dan acc pembimbing, kompilasi dokumen.
        Schema::table('tugas_akhirs', function (Blueprint $table) {
            $this->addColumn($table, 'tugas_akhirs', 'rumpun_ilmu_id', fn () => $table->unsignedBigInteger('rumpun_ilmu_id')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'rumpun_score', fn () => $table->decimal('rumpun_score', 5, 2)->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'rumpun_candidates', fn () => $table->json('rumpun_candidates')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'proposed_pembimbing_id', fn () => $table->unsignedBigInteger('proposed_pembimbing_id')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'supervision_status', fn () => $table->string('supervision_status', 30)->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'supervision_note', fn () => $table->text('supervision_note')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'supervision_responded_at', fn () => $table->timestamp('supervision_responded_at')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'compiled_pdf_file_id', fn () => $table->unsignedBigInteger('compiled_pdf_file_id')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'compiled_docx_file_id', fn () => $table->unsignedBigInteger('compiled_docx_file_id')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'compiled_at', fn () => $table->timestamp('compiled_at')->nullable());
            $this->addColumn($table, 'tugas_akhirs', 'finalized_at', fn () => $table->timestamp('finalized_at')->nullable());
        });

        // M7: isi bab berbasis template; setiap perubahan = versi baru.
        Schema::table('ta_document_versions', function (Blueprint $table) {
            $this->addColumn($table, 'ta_document_versions', 'content', fn () => $table->longText('content')->nullable());
            $this->addColumn($table, 'ta_document_versions', 'score', fn () => $table->decimal('score', 5, 2)->nullable());
        });

        if (Schema::hasTable('ta_document_versions') && Schema::hasColumn('ta_document_versions', 'stored_file_id')) {
            Schema::table('ta_document_versions', function (Blueprint $table) {
                $table->unsignedBigInteger('stored_file_id')->nullable()->change();
            });
        }

        // M2: isi template surat yang telah diisi data pemohon.
        Schema::table('surats', function (Blueprint $table) {
            $this->addColumn($table, 'surats', 'rendered_content', fn () => $table->longText('rendered_content')->nullable());
        });

        // M3: penanda notifikasi Dosen PA dan batas waktu tindak lanjut.
        Schema::table('alerts', function (Blueprint $table) {
            $this->addColumn($table, 'alerts', 'notified_at', fn () => $table->timestamp('notified_at')->nullable());
        });
    }

    public function down(): void
    {
        $drop = [
            'krs' => ['source', 'krs_file_id', 'khs_file_id', 'ips', 'extracted_payload'],
            'dosens' => ['rumpun_score', 'rumpun_determined_at'],
            'tugas_akhirs' => ['rumpun_ilmu_id', 'rumpun_score', 'rumpun_candidates', 'proposed_pembimbing_id', 'supervision_status', 'supervision_note', 'supervision_responded_at', 'compiled_pdf_file_id', 'compiled_docx_file_id', 'compiled_at', 'finalized_at'],
            'ta_document_versions' => ['content', 'score'],
            'surats' => ['rendered_content'],
            'alerts' => ['notified_at'],
        ];

        foreach ($drop as $tableName => $columns) {
            $existing = array_values(array_filter($columns, fn ($column) => Schema::hasColumn($tableName, $column)));

            if ($existing !== []) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($existing));
            }
        }
    }

    private function addColumn(Blueprint $table, string $tableName, string $column, callable $definition): void
    {
        if (! Schema::hasColumn($tableName, $column)) {
            $definition();
        }
    }
};
