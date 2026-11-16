<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Proposal Revisi 57 — M1 (BPMN Gambar 4.3, flowchart Gambar 4.10, Tabel 4.5, ERD M1):
 * penguji_sidang menyimpan status persetujuan Kaprodi dan status kesediaan dosen sehingga
 * batas 10 sidang per dosen dapat dihitung dari relasi tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sidang_assignments', function (Blueprint $table) {
            $this->add($table, 'sidang_assignments', 'recommendation_score', fn () => $table->decimal('recommendation_score', 6, 2)->nullable()->after('recommendation_id'));
            $this->add($table, 'sidang_assignments', 'recommendation_reason', fn () => $table->text('recommendation_reason')->nullable()->after('recommendation_score'));
            // Persetujuan (approval) rekomendasi penguji oleh Kaprodi.
            $this->add($table, 'sidang_assignments', 'approval_status', fn () => $table->string('approval_status', 20)->default('pending')->after('status'));
            $this->add($table, 'sidang_assignments', 'approved_by', fn () => $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete());
            $this->add($table, 'sidang_assignments', 'approved_at', fn () => $table->timestamp('approved_at')->nullable()->after('approved_by'));
            // Konfirmasi kesediaan dosen oleh Admin Fakultas atau sistem.
            $this->add($table, 'sidang_assignments', 'willingness_status', fn () => $table->string('willingness_status', 20)->default('pending')->after('approved_at'));
            $this->add($table, 'sidang_assignments', 'contacted_by', fn () => $table->foreignId('contacted_by')->nullable()->after('willingness_status')->constrained('users')->nullOnDelete());
            $this->add($table, 'sidang_assignments', 'contacted_at', fn () => $table->timestamp('contacted_at')->nullable()->after('contacted_by'));
            $this->add($table, 'sidang_assignments', 'responded_at', fn () => $table->timestamp('responded_at')->nullable()->after('contacted_at'));
            $this->add($table, 'sidang_assignments', 'response_note', fn () => $table->text('response_note')->nullable()->after('responded_at'));
        });

        Schema::table('sidang_registrations', function (Blueprint $table) {
            // Alasan pengembalian ke Kaprodi (dosen tidak bersedia / pemeriksaan penetapan gagal).
            $this->add($table, 'sidang_registrations', 'examiner_note', fn () => $table->text('examiner_note')->nullable()->after('rejection_reason'));
            // Dosen yang menyatakan tidak bersedia tidak direkomendasikan lagi untuk pendaftaran ini.
            $this->add($table, 'sidang_registrations', 'declined_dosen_ids', fn () => $table->json('declined_dosen_ids')->nullable()->after('examiner_note'));
        });

        // Data lama: penugasan yang sudah berjalan dianggap disetujui dan bersedia.
        DB::table('sidang_assignments')
            ->whereIn('status', ['assigned', 'confirmed'])
            ->update(['approval_status' => 'approved', 'willingness_status' => 'willing']);
        DB::table('sidang_assignments')->where('status', 'declined')->update(['willingness_status' => 'unwilling']);

        // Status lama "menunggu verifikasi Admin" kini "menunggu persetujuan rekomendasi penguji".
        DB::table('sidang_registrations')
            ->whereIn('status', ['submitted', 'under_verification', 'verified', 'ready_for_plotting'])
            ->update(['status' => 'awaiting_examiner_approval']);

        // Hasil sidang hanya lulus atau tidak lulus.
        if (Schema::hasTable('sidang_results')) {
            DB::table('sidang_results')->where('decision', 'lulus_dengan_revisi')->update(['decision' => 'lulus']);
            DB::table('sidang_results')->whereIn('decision', ['mengulang', 'ditunda'])->update(['decision' => 'tidak_lulus']);
        }
    }

    public function down(): void
    {
        $drop = [
            'sidang_assignments' => ['recommendation_score', 'recommendation_reason', 'approval_status', 'approved_by', 'approved_at', 'willingness_status', 'contacted_by', 'contacted_at', 'responded_at', 'response_note'],
            'sidang_registrations' => ['examiner_note', 'declined_dosen_ids'],
        ];

        foreach ($drop as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns) {
                foreach (['approved_by', 'contacted_by'] as $foreign) {
                    if (in_array($foreign, $columns, true) && Schema::hasColumn($tableName, $foreign)) {
                        $table->dropConstrainedForeignId($foreign);
                    }
                }
            });

            $existing = array_values(array_filter($columns, fn ($column) => ! in_array($column, ['approved_by', 'contacted_by'], true) && Schema::hasColumn($tableName, $column)));

            if ($existing !== []) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($existing));
            }
        }
    }

    private function add(Blueprint $table, string $tableName, string $column, callable $definition): void
    {
        if (! Schema::hasColumn($tableName, $column)) {
            $definition();
        }
    }
};
