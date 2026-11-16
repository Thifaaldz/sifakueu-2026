<?php

namespace App\Services\Sifak;

use App\Models\SidangMinute;
use App\Models\SidangRegistration;
use App\Models\StoredFile;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Storage\TenantStorageService;
use App\Support\Documents\SimplePdf;
use Illuminate\Support\Facades\Auth;

/**
 * M1 — berita acara sidang dalam format PDF (Gambar 4.10: "Job latar belakang: berita acara PDF dibuat").
 */
class SidangDocumentService
{
    public function __construct(
        private readonly TenantStorageService $storage,
        private readonly AuditService $audit,
    ) {}

    public function generateMinutes(SidangRegistration $registration): SidangMinute
    {
        $registration->loadMissing(['mahasiswa', 'type', 'tugasAkhir', 'result', 'assignments.dosen', 'activeSchedule.ruangan', 'revisions']);
        $schedule = $registration->activeSchedule;
        $result = $registration->result;

        $pdf = (new SimplePdf('Berita Acara ' . $registration->registration_number))
            ->heading('BERITA ACARA ' . strtoupper($registration->type?->name ?? 'SIDANG'))
            ->paragraph('Nomor: ' . $registration->registration_number, 10, align: 'center')
            ->space(14)
            ->table([
                'Nama Mahasiswa' => $registration->mahasiswa?->name,
                'NIM' => $registration->mahasiswa?->nim,
                'Judul Tugas Akhir' => $registration->tugasAkhir?->judul,
                'Tanggal' => $schedule?->tanggal?->translatedFormat('d F Y'),
                'Waktu' => $schedule ? substr((string) $schedule->jam_mulai, 0, 5) . ' - ' . substr((string) $schedule->jam_selesai, 0, 5) : '-',
                'Ruang' => $schedule?->ruangan?->name ?? ($schedule?->meeting_url ?: '-'),
            ])
            ->space(10)
            ->paragraph('Tim Sidang', 12, bold: true);

        foreach ($registration->assignments->sortBy('role') as $assignment) {
            $pdf->paragraph('- ' . str_replace('_', ' ', $assignment->role) . ': ' . ($assignment->dosen?->name ?? '-'));
        }

        $pdf->space(10)
            ->paragraph('Hasil Sidang', 12, bold: true)
            ->table([
                'Nilai Akhir' => $result?->final_score,
                'Huruf Mutu' => $result?->final_grade,
                'Keputusan' => str_replace('_', ' ', (string) $result?->decision),
                'Catatan' => $result?->decision_note ?: '-',
            ]);

        if ($registration->revisions->isNotEmpty()) {
            $pdf->space(10)->paragraph('Daftar Revisi', 12, bold: true);

            foreach ($registration->revisions as $index => $revision) {
                $pdf->paragraph(($index + 1) . '. ' . $revision->description . ($revision->deadline ? ' (batas ' . $revision->deadline->format('d-m-Y') . ')' : ''));
            }
        }

        $pdf->space(30)->paragraph('Dokumen ini dibuat otomatis oleh SIFAK pada ' . now()->translatedFormat('d F Y H:i') . '.', 9);

        $content = $pdf->output();
        $relative = ($registration->mahasiswa?->nim ?? $registration->id) . '/minutes/berita_acara_' . now()->format('YmdHis') . '.pdf';
        $path = $this->storage->put('sidang', $relative, $content);

        $file = StoredFile::create([
            'tenant_id' => $registration->tenant_id,
            'module' => 'sidang',
            'owner_type' => SidangRegistration::class,
            'owner_id' => (string) $registration->id,
            'original_name' => 'berita_acara_' . $registration->registration_number . '.pdf',
            'stored_name' => basename($path),
            'disk' => config('filesystems.default'),
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => strlen($content),
            'checksum' => hash('sha256', $content),
            'version' => 1,
            'status' => 'active',
            'uploaded_by' => Auth::id(),
        ]);

        $minute = SidangMinute::updateOrCreate(
            ['tenant_id' => $registration->tenant_id, 'sidang_registration_id' => $registration->id],
            ['document_file_id' => $file->id, 'generated_at' => now(), 'generated_by' => Auth::id(), 'status' => 'generated']
        );

        $this->audit->record('SIDANG_MINUTES_GENERATED', 'M1', $minute, [], $minute->toArray());

        return $minute;
    }
}
