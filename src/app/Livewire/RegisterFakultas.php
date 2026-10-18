<?php

namespace App\Livewire;

use App\Models\Tenant;
use App\Models\TenantAuditLog;
use App\Services\Sifak\TenantProvisioningService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Formulir registrasi fakultas publik. Pendaftaran disimpan sebagai tenant berstatus
 * "pending"; database dan admin tenant baru dibuat setelah Super Admin menyetujui.
 */
class RegisterFakultas extends Component
{
    public string $institution = '';

    public string $name = '';

    public string $code = '';

    public string $slug = '';

    public string $contact_name = '';

    public string $contact_position = '';

    public string $contact_email = '';

    public string $contact_phone = '';

    public string $notes = '';

    public bool $agree = false;

    public ?string $submittedSubdomain = null;

    protected function rules(): array
    {
        return [
            'institution' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:tenants,code'],
            'slug' => ['required', 'string', 'max:63'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_position' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+\-\s()]{8,32}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'agree' => ['accepted'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'institution' => 'nama universitas',
            'name' => 'nama fakultas',
            'code' => 'kode fakultas',
            'slug' => 'subdomain',
            'contact_name' => 'nama penanggung jawab',
            'contact_position' => 'jabatan',
            'contact_email' => 'email',
            'contact_phone' => 'nomor telepon',
            'notes' => 'catatan',
            'agree' => 'persetujuan',
        ];
    }

    protected function messages(): array
    {
        return [
            'code.unique' => 'Kode fakultas sudah terdaftar.',
            'agree.accepted' => 'Centang persetujuan untuk melanjutkan.',
        ];
    }

    public function updatedCode(string $value): void
    {
        $this->code = Str::upper($value);

        if ($this->slug === '') {
            $this->slug = app(TenantProvisioningService::class)->normalizeSlug($value);
        }
    }

    public function updatedSlug(string $value): void
    {
        $this->slug = app(TenantProvisioningService::class)->normalizeSlug($value);
    }

    public function submit(TenantProvisioningService $provisioning): void
    {
        $throttleKey = 'register-fakultas:' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            throw ValidationException::withMessages([
                'contact_email' => 'Terlalu banyak pendaftaran. Coba lagi dalam ' . ceil(RateLimiter::availableIn($throttleKey) / 60) . ' menit.',
            ]);
        }

        $this->slug = $provisioning->normalizeSlug($this->slug);
        $data = $this->validate();
        $provisioning->validateSlug($this->slug);

        RateLimiter::hit($throttleKey, 3600);

        $tenant = Tenant::create([
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'slug' => $this->slug,
            'subdomain' => $provisioning->subdomain($this->slug),
            'database_name' => $provisioning->databaseName($this->slug),
            'database_connection' => 'tenant',
            'status' => 'pending',
            'settings' => [
                'registration' => [
                    'institution' => $data['institution'],
                    'contact_name' => $data['contact_name'],
                    'contact_position' => $data['contact_position'],
                    'contact_email' => $data['contact_email'],
                    'contact_phone' => $data['contact_phone'],
                    'notes' => $data['notes'],
                    'submitted_at' => now()->toIso8601String(),
                    'ip' => request()->ip(),
                ],
            ],
        ]);

        TenantAuditLog::create([
            'tenant_id' => $tenant->id,
            'action' => 'tenant.registration_submitted',
            'description' => 'Pendaftaran fakultas ' . $tenant->name . ' dari landing page.',
            'properties' => ['contact_email' => $data['contact_email'], 'subdomain' => $tenant->subdomain],
        ]);

        $this->submittedSubdomain = $tenant->subdomain;
        $this->reset(['institution', 'name', 'code', 'slug', 'contact_name', 'contact_position', 'contact_email', 'contact_phone', 'notes', 'agree']);
    }

    public function render()
    {
        return view('livewire.register-fakultas', [
            'baseDomain' => config('sifak.base_domain'),
        ]);
    }
}
