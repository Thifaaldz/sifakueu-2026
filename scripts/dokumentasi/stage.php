<?php
// Menyiapkan state demo untuk screenshot dokumentasi modul (scripts/dokumentasi/shots.cjs).
// Hanya mengubah data akun QA (Rina 2026001002, Budi 2026001003) dan contoh surat/sidang demo.
// Pemakaian: docker compose cp scripts/dokumentasi/stage.php php:/tmp/stage.php && docker compose exec -e STAGE=<base|m1-confirm|m1-change|m7-consult> php php artisan tinker --execute "require '/tmp/stage.php';"

use App\Models\Dosen;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\Semester;
use App\Models\SidangAssignment;
use App\Models\SidangRegistration;
use App\Models\Surat;
use App\Models\TahunAkademik;
use App\Models\TaDocument;
use App\Models\Tenant;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Services\Sifak\KrsKhsUploadService;
use App\Services\Sifak\LetterWorkflowService;
use App\Services\Sifak\SidangVerificationService;
use App\Services\Sifak\TaDocumentService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

$stage = getenv('STAGE') ?: 'base';
$tenant = Tenant::query()->where('status', 'active')->orderBy('id')->firstOrFail();
app(TenantContext::class)->set($tenant);

$rina = Mahasiswa::where('nim', '2026001002')->firstOrFail();
$budi = Mahasiswa::where('nim', '2026001003')->firstOrFail();
$dosenDemo = Dosen::whereHas('user', fn ($q) => $q->where('email', 'dosen.fasilkom@sifak.local'))->firstOrFail();
$kaprodiUser = User::where('email', 'kaprodi.fasilkom@sifak.local')->firstOrFail();
$budiReg = SidangRegistration::where('mahasiswa_id', $budi->id)->latest('id')->firstOrFail();

if ($stage === 'base') {
    // --- M4 -> M3 & M6: Rina (prodi SI, Kurikulum 2022) mengunggah KRS/KHS semester 1-6 dari SIAKAD.
    $si = ProgramStudi::where('code', 'SI')->firstOrFail();
    $rina->update(['program_studi_id' => $si->id, 'semester' => 7, 'sks_lulus' => 0, 'ipk' => 0]);
    Krs::where('mahasiswa_id', $rina->id)->get()->each(function (Krs $krs) {
        $krs->details()->delete();
        $krs->delete();
    });

    $kurikulum = json_decode(file_get_contents(database_path('seeders/data/kurikulum_si_2022.json')), true);
    $grades = ['A', 'A-', 'B+', 'A', 'B', 'A-', 'B+', 'A', 'B+', 'A-', 'B', 'A'];
    $years = [1 => '2023', 2 => '2023', 3 => '2024', 4 => '2024', 5 => '2025', 6 => '2025'];

    foreach (range(1, 6) as $n) {
        $start = (int) $years[$n];
        $ta = TahunAkademik::firstOrCreate(['tenant_id' => $tenant->id, 'code' => $start . '/' . ($start + 1)], ['start_year' => $start, 'end_year' => $start + 1, 'status' => 'closed']);
        $ganjil = $n % 2 === 1;
        $semester = Semester::firstOrCreate(
            ['tenant_id' => $tenant->id, 'code' => $start . '-' . ($ganjil ? 'GANJIL' : 'GENAP')],
            ['tahun_akademik_id' => $ta->id, 'name' => $ganjil ? 'Ganjil' : 'Genap', 'starts_on' => $ganjil ? "$start-09-01" : ($start + 1) . '-02-15', 'ends_on' => $ganjil ? ($start + 1) . '-01-31' : ($start + 1) . '-07-15', 'status' => 'closed']
        );

        $rows = ["nim,semester,kode_mk,nama_mk,sks,nilai"];
        foreach (collect($kurikulum['mata_kuliah'])->where('semester', $n)->where('type', 'wajib')->values() as $i => $mk) {
            $rows[] = implode(',', [$rina->nim, "Semester $n", $mk['code'], '"' . $mk['name'] . '"', $mk['sks'], $grades[($i + $n) % count($grades)]]);
        }
        $path = sys_get_temp_dir() . "/krs_khs_rina_s$n.csv";
        file_put_contents($path, implode("\n", $rows) . "\n");
        $file = new UploadedFile($path, "KRS_KHS_{$rina->nim}_S$n.csv", 'text/csv', null, true);
        Auth::login(User::find($rina->user_id));
        app(KrsKhsUploadService::class)->upload($rina->fresh(), $semester, $file, $file);
    }
    Auth::logout();
    echo 'M4: Rina ' . $rina->fresh()->sks_lulus . " SKS, IPK " . $rina->fresh()->ipk . PHP_EOL;

    // Rumpun ilmu judul TA dihitung ulang dari profil dosen terbaru (TF-IDF + cosine similarity, M5/M7).
    TugasAkhir::where('mahasiswa_id', $budi->id)->update(['topik' => 'Recommender system', 'keywords' => json_encode(['recommender system', 'machine learning', 'data mining', 'student competency'])]);
    TugasAkhir::whereIn('mahasiswa_id', [$rina->id, $budi->id])->get()->each(function (TugasAkhir $ta) {
        $ta->update(['rumpun_ilmu_id' => null, 'rumpun_candidates' => null]);
        app(\App\Services\Sifak\RumpunIlmuService::class)->determineForTugasAkhir($ta->fresh());
        echo 'Rumpun TA ' . $ta->id . ': ' . json_encode($ta->fresh()->rumpun_candidates) . PHP_EOL;
    });

    // --- M1: Rina draft (validasi syarat), Budi menunggu persetujuan rekomendasi penguji oleh Kaprodi.
    SidangRegistration::where('mahasiswa_id', $rina->id)->update(['status' => 'draft', 'rejection_reason' => null]);
    $budiReg->assignments()->delete();
    $budiReg->update(['status' => SidangVerificationService::AWAITING_APPROVAL, 'declined_dosen_ids' => null, 'examiner_note' => null]);
    $proposed = app(SidangVerificationService::class)->proposeExaminers($budiReg->fresh());
    echo 'M1: rekomendasi penguji ' . $proposed->count() . PHP_EOL;

    // --- M7: Rina belum memilih pembimbing; Budi menunggu acc pembimbing (dosen demo).
    TugasAkhir::where('mahasiswa_id', $rina->id)->update(['pembimbing_1_id' => null, 'supervision_status' => null, 'proposed_pembimbing_id' => null]);
    TugasAkhir::where('mahasiswa_id', $budi->id)->update(['pembimbing_1_id' => null, 'supervision_status' => 'pending', 'proposed_pembimbing_id' => $dosenDemo->id]);

    // --- M2: satu surat menunggu persetujuan Kaprodi.
    $surat = Surat::where('status', 'UNDER_VERIFICATION')->first();
    if ($surat) {
        app(LetterWorkflowService::class)->verify($surat, User::where('email', 'admin.prodi.fasilkom@sifak.local')->first(), 'Berkas lengkap.');
    }
    echo 'M2: surat menunggu persetujuan ' . Surat::where('status', 'WAITING_APPROVAL')->count() . PHP_EOL;
}

if ($stage === 'm1-confirm' || $stage === 'm1-change') {
    // Kaprodi telah menyetujui rekomendasi; dosen demo sebagai Penguji 1 dihubungi untuk konfirmasi kesediaan.
    $other = $budiReg->examinerAssignments()->where('dosen_id', '!=', $dosenDemo->id)->orderBy('role')->value('dosen_id')
        ?? Dosen::whereNull('user_id')->value('id');
    foreach (['PENGUJI_1' => $dosenDemo->id, 'PENGUJI_2' => $other] as $role => $dosenId) {
        SidangAssignment::updateOrCreate(
            ['tenant_id' => $tenant->id, 'sidang_registration_id' => $budiReg->id, 'role' => $role],
            ['dosen_id' => $dosenId, 'status' => 'approved', 'approval_status' => 'approved', 'approved_by' => $kaprodiUser->id, 'approved_at' => now(),
                'willingness_status' => 'pending', 'contacted_at' => now(), 'responded_at' => null, 'response_note' => null]
        );
    }
    $budiReg->update(['status' => SidangVerificationService::AWAITING_CONFIRMATION, 'examiner_note' => null, 'declined_dosen_ids' => null]);

    if ($stage === 'm1-change') {
        $declined = $budiReg->examinerAssignments()->where('role', 'PENGUJI_2')->first();
        $declined->update(['willingness_status' => 'unwilling', 'status' => 'declined', 'responded_at' => now(), 'response_note' => 'Sedang tugas luar kota pada pekan sidang.']);
        $budiReg->update([
            'status' => SidangVerificationService::CHANGE_REQUIRED,
            'declined_dosen_ids' => [(int) $declined->dosen_id],
            'examiner_note' => ($declined->dosen?->name ?? 'Dosen') . " tidak bersedia menguji: Sedang tugas luar kota pada pekan sidang.\nTindak lanjut Admin Fakultas: mohon Kaprodi mengganti Penguji 2.",
        ]);
    }
    echo "M1: $stage" . PHP_EOL;
}

if ($stage === 'm7-consult') {
    // Pembimbingan Rina telah di-acc dosen demo; Bab 1 sudah diajukan untuk direview.
    $ta = TugasAkhir::where('mahasiswa_id', $rina->id)->firstOrFail();
    $ta->update(['pembimbing_1_id' => $dosenDemo->id, 'supervision_status' => 'approved', 'proposed_pembimbing_id' => null, 'status' => 'active']);
    Auth::login(User::find($rina->user_id));
    $bab1 = TaDocument::where('tugas_akhir_id', $ta->id)->whereHas('section', fn ($q) => $q->where('code', 'BAB_1'))->first();
    if ($bab1 && $bab1->status !== 'submitted') {
        $service = app(TaDocumentService::class);
        $service->saveContent($bab1, "<h2>1.1 Latar Belakang</h2><p>Keterlambatan kelulusan mahasiswa menjadi perhatian fakultas. Penelitian ini memprediksi risiko akademik mahasiswa menggunakan machine learning berdasarkan data IPK, SKS, dan riwayat studi.</p><h2>1.2 Rumusan Masalah</h2><p>Bagaimana membangun model prediksi risiko akademik yang akurat dan dapat ditindaklanjuti Dosen PA?</p>", 'Draf awal Bab 1 ' . now()->format('H:i:s'));
        $service->submit($bab1->fresh());
    }
    Auth::logout();
    echo 'M7: konsultasi dibuka, Bab 1 diajukan' . PHP_EOL;
}
