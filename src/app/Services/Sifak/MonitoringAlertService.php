<?php

namespace App\Services\Sifak;

use App\Models\Alert;
use App\Models\AlertEscalation;
use App\Models\AlertFollowup;
use App\Models\Dosen;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MonitoringIndicatorResult;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Services\Shared\Audit\AuditService;
use App\Services\Shared\Notification\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * M3 — alert dibuat sesuai tingkat risiko dan notifikasi dikirim ke Dosen PA; scheduler
 * mengeskalasikan alert yang belum ditindaklanjuti dalam batas waktu ke Kaprodi; tindak lanjut
 * dicatat sebelum alert ditutup (Gambar 4.12, Tabel 4.5).
 */
class MonitoringAlertService
{
    public const OPEN_STATUSES = ['open', 'acknowledged', 'escalated'];

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function upsertFromIndicator(MonitoringIndicatorResult $indicator): ?Alert
    {
        if (! in_array($indicator->status, ['yellow', 'red'], true)) {
            return null;
        }

        $snapshot = $indicator->snapshot;
        $rule = $indicator->rule;
        $type = $rule?->code ?? $indicator->indicator;
        $severity = $indicator->status === 'red' ? 'high' : ($rule?->severity ?? 'medium');

        $alert = Alert::query()
            ->where('mahasiswa_id', $snapshot->mahasiswa_id)
            ->where('type', $type)
            ->whereIn('status', array_merge(self::OPEN_STATUSES, ['in_follow_up']))
            ->latest('id')
            ->first() ?? new Alert([
                'tenant_id' => $indicator->tenant_id,
                'mahasiswa_id' => $snapshot->mahasiswa_id,
                'type' => $type,
                'status' => 'open',
            ]);

        $severityIncreased = $alert->exists && $alert->severity !== 'high' && $severity === 'high';

        $alert->fill([
            'monitoring_snapshot_id' => $snapshot->id,
            'rule_id' => $indicator->rule_id,
            'indicator_result_id' => $indicator->id,
            'alert_type' => $type,
            'risk_status' => $indicator->status,
            'severity' => $severity,
            'title' => $this->title($indicator),
            'description' => $indicator->explanation,
            'payload' => [
                'metric_value' => $indicator->metric_value,
                'threshold_value' => $indicator->threshold_value,
                'source_module' => $rule?->source_module,
                'domain' => $rule?->domain,
            ],
        ]);

        // Batas waktu tindak lanjut sesuai tingkat risiko (tinggi: maksimal 3 hari).
        if (! $alert->due_at || $severityIncreased) {
            $alert->due_at = now()->addDays($this->escalationDays($severity));
        }

        $alert->save();

        if (! $alert->notified_at || $severityIncreased) {
            $this->notifyAdvisor($alert);
        }

        return $alert;
    }

    public function acknowledge(Alert $alert, ?int $userId = null): Alert
    {
        $alert->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'acknowledged_by' => $userId,
        ]);

        return $alert;
    }

    /**
     * Catat tindak lanjut; bila $close = true alert langsung ditutup setelah tindak lanjut dicatat.
     */
    public function followUp(Alert $alert, string $note, string $actionType = 'follow_up', ?string $nextActionDate = null, ?int $actorId = null, bool $close = false): AlertFollowup
    {
        if (blank($note)) {
            throw ValidationException::withMessages(['note' => 'Catatan tindak lanjut wajib diisi.']);
        }

        $followup = AlertFollowup::create([
            'tenant_id' => $alert->tenant_id,
            'alert_id' => $alert->id,
            'actor_id' => $actorId,
            'action_type' => $actionType,
            'note' => $note,
            'next_action_date' => $nextActionDate,
            'status' => $close ? 'done' : 'open',
        ]);

        $alert->update(['status' => 'in_follow_up']);
        $this->audit->record('ALERT_FOLLOWED_UP', 'M3', $alert, [], ['followup_id' => $followup->id], $actorId);

        if ($close) {
            $this->resolve($alert->fresh(), $actorId);
        }

        return $followup;
    }

    public function escalate(Alert $alert, string $toRole, string $reason, ?string $fromRole = null, ?int $actorId = null): AlertEscalation
    {
        $escalation = AlertEscalation::create([
            'tenant_id' => $alert->tenant_id,
            'alert_id' => $alert->id,
            'from_role' => $fromRole,
            'to_role' => $toRole,
            'reason' => $reason,
            'escalated_by' => $actorId,
            'escalated_at' => now(),
        ]);

        $alert->update([
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        $this->notifications->notifyMany(
            $this->kaprodiUsers($alert->mahasiswa),
            'ALERT_ESCALATED',
            'Eskalasi Alert Akademik',
            'Alert "' . $alert->title . '" untuk ' . ($alert->mahasiswa?->name ?? 'mahasiswa') . ' (' . ($alert->mahasiswa?->nim ?? '-') . ') dieskalasi: ' . $reason,
            $alert
        );

        $this->audit->record('ALERT_ESCALATED', 'M3', $alert, [], $escalation->toArray(), $actorId);

        return $escalation;
    }

    /**
     * Dijalankan scheduler: alert yang melewati batas waktu tanpa tindak lanjut dieskalasi ke Kaprodi.
     */
    public function escalateOverdue(): int
    {
        $count = 0;

        Alert::query()
            ->with('mahasiswa')
            ->whereIn('status', ['open', 'acknowledged'])
            ->whereNull('escalated_at')
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->whereDoesntHave('followups')
            ->each(function (Alert $alert) use (&$count) {
                $this->escalate(
                    $alert,
                    (string) config('sifak_flow.m3.escalate_to_role', 'kaprodi'),
                    'Belum ditindaklanjuti Dosen PA dalam ' . $this->escalationDays($alert->severity) . ' hari.',
                    'dosen_pa'
                );
                $count++;
            });

        return $count;
    }

    /**
     * Alert hanya dapat ditutup setelah tindak lanjut dicatat.
     */
    public function resolve(Alert $alert, ?int $userId = null): Alert
    {
        if (! $alert->followups()->exists()) {
            throw ValidationException::withMessages(['alert' => 'Catat tindak lanjut terlebih dahulu sebelum alert ditutup.']);
        }

        $alert->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by' => $userId,
            'closed_at' => now(),
            'closed_by' => $userId,
        ]);

        $alert->followups()->where('status', 'open')->update(['status' => 'done']);
        $this->audit->record('ALERT_CLOSED', 'M3', $alert, [], ['status' => 'resolved'], $userId);

        return $alert;
    }

    public function advisorFor(?Mahasiswa $mahasiswa): ?Dosen
    {
        if (! $mahasiswa) {
            return null;
        }

        $dosenPaId = Krs::query()->where('mahasiswa_id', $mahasiswa->id)->whereNotNull('dosen_pa_id')->latest('id')->value('dosen_pa_id')
            ?? TugasAkhir::query()->where('mahasiswa_id', $mahasiswa->id)->latest('id')->value('pembimbing_1_id');

        return $dosenPaId ? Dosen::query()->find($dosenPaId) : null;
    }

    private function notifyAdvisor(Alert $alert): void
    {
        $alert->loadMissing('mahasiswa');
        $advisor = $this->advisorFor($alert->mahasiswa);
        $recipients = collect([$advisor?->user_id]);

        // Tanpa Dosen PA, notifikasi langsung ke Kaprodi agar alert tidak terlewat.
        if (! $advisor?->user_id) {
            $recipients = $this->kaprodiUsers($alert->mahasiswa);
        }

        $this->notifications->notifyMany(
            $recipients,
            'ACADEMIC_ALERT',
            ($alert->severity === 'high' ? '[Risiko Tinggi] ' : '') . $alert->title,
            ($alert->mahasiswa?->name ?? 'Mahasiswa') . ' (' . ($alert->mahasiswa?->nim ?? '-') . '): ' . $alert->description
                . ' Tindak lanjuti sebelum ' . $alert->due_at?->format('d-m-Y') . '.',
            $alert
        );

        if ($alert->mahasiswa?->user_id) {
            $this->notifications->create($alert->mahasiswa->user_id, 'ACADEMIC_ALERT', $alert->title, (string) $alert->description, reference: $alert);
        }

        $alert->forceFill(['notified_at' => now(), 'assigned_to' => $advisor?->user_id ?? $alert->assigned_to])->save();
    }

    /**
     * @return Collection<int, int>
     */
    private function kaprodiUsers(?Mahasiswa $mahasiswa): Collection
    {
        $kaprodiUserId = $mahasiswa?->programStudi?->kaprodi?->user_id;

        $roleUsers = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', config('sifak_flow.m3.escalate_to_role', 'kaprodi')))
            ->when($mahasiswa?->program_studi_id && \Illuminate\Support\Facades\Schema::hasColumn('users', 'program_studi_id'), fn ($query) => $query->where(fn ($inner) => $inner
                ->whereNull('program_studi_id')
                ->orWhere('program_studi_id', $mahasiswa->program_studi_id)))
            ->pluck('id');

        return collect([$kaprodiUserId])->merge($roleUsers)->filter()->unique()->values();
    }

    private function escalationDays(?string $severity): int
    {
        return (int) config('sifak_flow.m3.escalation_days.' . ($severity ?: 'medium'), 7);
    }

    private function title(MonitoringIndicatorResult $indicator): string
    {
        $ruleName = $indicator->rule?->name ?? str($indicator->indicator)->headline()->toString();

        return $indicator->status === 'red'
            ? 'Prioritas: ' . $ruleName
            : 'Perhatian: ' . $ruleName;
    }
}
