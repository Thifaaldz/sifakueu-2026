<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
    @if ($submittedSubdomain)
        <div class="py-8 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </div>
            <h3 class="mt-5 text-xl font-semibold text-slate-900 dark:text-white">Pendaftaran terkirim</h3>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600 dark:text-slate-400">
                Tim SIFAK akan memverifikasi data fakultas Anda dan menghubungi penanggung jawab melalui email.
                Setelah disetujui, fakultas dapat diakses di
                <span class="font-mono font-medium text-slate-900 dark:text-white">{{ $submittedSubdomain }}</span>.
            </p>
            <button type="button" wire:click="$set('submittedSubdomain', null)"
                    class="mt-6 text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                Daftarkan fakultas lain
            </button>
        </div>
    @else
        <form wire:submit="submit" class="space-y-6">
            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Data fakultas</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="institution" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Nama universitas</label>
                        <input id="institution" type="text" wire:model="institution" placeholder="Universitas Esa Unggul"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('institution') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Nama fakultas</label>
                        <input id="name" type="text" wire:model="name" placeholder="Fakultas Ilmu Komputer"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="code" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Kode fakultas</label>
                        <input id="code" type="text" wire:model.blur="code" placeholder="FASILKOM"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="slug" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Subdomain</label>
                        <div class="mt-1.5 flex rounded-lg shadow-sm">
                            <input id="slug" type="text" wire:model.blur="slug" placeholder="fasilkom"
                                   class="block w-full min-w-0 rounded-l-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            <span class="inline-flex items-center rounded-r-lg border border-l-0 border-slate-300 bg-slate-50 px-3 text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400">.{{ $baseDomain }}</span>
                        </div>
                        @error('slug') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Penanggung jawab</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Akan menjadi Admin Fakultas pertama setelah disetujui.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="contact_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Nama lengkap</label>
                        <input id="contact_name" type="text" wire:model="contact_name"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('contact_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact_position" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Jabatan</label>
                        <input id="contact_position" type="text" wire:model="contact_position" placeholder="Kepala TU / Wakil Dekan"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('contact_position') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact_email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email institusi</label>
                        <input id="contact_email" type="email" wire:model="contact_email" placeholder="nama@kampus.ac.id"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('contact_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact_phone" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Nomor telepon / WhatsApp</label>
                        <input id="contact_phone" type="tel" wire:model="contact_phone" placeholder="0812 3456 7890"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('contact_phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea id="notes" rows="3" wire:model="notes" placeholder="Jumlah prodi, perkiraan jumlah mahasiswa, modul yang paling dibutuhkan…"
                                  class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"></textarea>
                        @error('notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <label class="flex items-start gap-3 text-sm text-slate-600 dark:text-slate-400">
                    <input type="checkbox" wire:model="agree" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                    <span>Saya menyatakan data di atas benar dan berwenang mendaftarkan fakultas ini ke SIFAK.</span>
                </label>
                @error('agree') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-60 dark:focus:ring-offset-slate-900">
                <svg wire:loading wire:target="submit" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span wire:loading.remove wire:target="submit">Kirim pendaftaran</span>
                <span wire:loading wire:target="submit">Mengirim…</span>
            </button>
        </form>
    @endif
</div>
