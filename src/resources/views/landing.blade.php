@php
    $modules = [
        ['code' => 'M1', 'title' => 'Sidang Sempro & TA', 'desc' => 'Validasi syarat otomatis, rekomendasi penguji (rumpun ilmu, maks. 10 sidang) yang disetujui Kaprodi dan dikonfirmasi kesediaannya, jadwal bebas bentrok, hingga berita acara PDF.', 'icon' => 'M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342'],
        ['code' => 'M2', 'title' => 'Surat Menyurat', 'desc' => 'Pengajuan berbasis template, persetujuan berjenjang, nomor otomatis, penerbitan surat PDF, dan arsip digital.', 'icon' => 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75'],
        ['code' => 'M3', 'title' => 'Monitoring & Alert', 'desc' => 'Rule engine IPK, SKS lulus, dan status sempro; alert ke Dosen PA dan eskalasi otomatis ke Kaprodi.', 'icon' => 'M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0'],
        ['code' => 'M4', 'title' => 'KRS & KHS', 'desc' => 'Unggah KRS & KHS hasil unduhan SIAKAD, ekstraksi data, dan validasi otomatis terhadap akun serta kurikulum tenant.', 'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
        ['code' => 'M5', 'title' => 'Profiling Dosen', 'desc' => 'Rumpun ilmu dosen dari publikasi (TF-IDF), dasar rekomendasi pengampu, penguji, dan pembimbing.', 'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
        ['code' => 'M6', 'title' => 'Profiling Mahasiswa', 'desc' => 'Capaian IK dan CPL dari RPS dan nilai KHS, keahlian target, serta tiga profil lulusan teratas beserta gap CPL.', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z'],
        ['code' => 'M7', 'title' => 'Dokumen TA & Repositori', 'desc' => 'Rekomendasi pembimbing, bab berbasis template dengan versi, kompilasi PDF/DOCX, dan repositori setelah lulus.', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z'],
    ];

    $roles = [
        ['name' => 'Admin Fakultas', 'desc' => 'Verifikasi sidang, surat, plotting, jadwal'],
        ['name' => 'Mahasiswa', 'desc' => 'KRS, surat, sidang, dokumen TA'],
        ['name' => 'Dosen', 'desc' => 'Profil, bimbingan, penguji, tindak lanjut alert'],
        ['name' => 'Kaprodi, Dekan, Wakil Dekan', 'desc' => 'Akses penuh M1–M7 dan dasbor'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIFAK — Sistem Informasi Akademik Terintegrasi</title>
    <meta name="description" content="SIFAK menyatukan sidang, surat, KRS, monitoring akademik, profiling dosen & mahasiswa, serta repositori TA dalam satu platform multi-universitas.">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet"/>

    <script>
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-white font-['Instrument_Sans',ui-sans-serif,system-ui,sans-serif] text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">

<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-950/80">
    <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
        <a href="#" class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">S</span>
            <span class="text-lg font-semibold tracking-tight">SIFAK</span>
        </a>
        <div class="hidden items-center gap-8 text-sm text-slate-600 md:flex dark:text-slate-400">
            <a href="#fitur" class="hover:text-slate-900 dark:hover:text-white">Fitur</a>
            <a href="#cara-kerja" class="hover:text-slate-900 dark:hover:text-white">Cara kerja</a>
            <a href="#daftar" class="hover:text-slate-900 dark:hover:text-white">Daftar universitas</a>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" aria-label="Ganti tema"
                    onclick="const d=document.documentElement.classList.toggle('dark');localStorage.setItem('theme',d?'dark':'light')"
                    class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
                <svg class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" /></svg>
                <svg class="hidden h-5 w-5 dark:block" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" /></svg>
            </button>
            <a href="{{ url('/login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 sm:inline-block dark:text-slate-300 dark:hover:bg-slate-800">Masuk</a>
            <a href="#daftar" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Daftar</a>
        </div>
    </nav>
</header>

<main>
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 -top-40 -z-10 flex justify-center blur-3xl" aria-hidden="true">
            <div class="aspect-[1155/678] w-[60rem] bg-gradient-to-tr from-indigo-300 to-sky-200 opacity-40 dark:from-indigo-700 dark:to-sky-800 dark:opacity-25"
                 style="clip-path: polygon(74% 44%, 100% 61%, 97% 26%, 85% 0%, 80% 2%, 72% 32%, 60% 62%, 52% 68%, 47% 58%, 45% 34%, 27% 76%, 0% 64%, 17% 100%, 27% 76%, 76% 97%, 74% 44%)"></div>
        </div>
        <div class="mx-auto max-w-6xl px-4 pb-20 pt-20 text-center sm:px-6 sm:pt-28">
            <span class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span> Platform multi-universitas
            </span>
            <h1 class="mx-auto mt-6 max-w-3xl text-4xl font-bold tracking-tight sm:text-6xl">
                Satu sistem untuk seluruh proses akademik universitas
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-slate-600 dark:text-slate-400">
                SIFAK menyatukan sidang, surat menyurat, KRS, monitoring akademik, profiling dosen dan mahasiswa,
                serta repositori tugas akhir. Setiap universitas mendapat subdomain dan database sendiri, dengan fakultas dan prodi di dalamnya.
            </p>
            <div class="mt-10 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="#daftar" class="w-full rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 sm:w-auto">Daftarkan universitas</a>
                <a href="#fitur" class="w-full rounded-lg border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-900">Lihat fitur</a>
            </div>
            <dl class="mx-auto mt-16 grid max-w-3xl grid-cols-2 gap-6 sm:grid-cols-4">
                <div><dt class="text-sm text-slate-500 dark:text-slate-400">Modul terintegrasi</dt><dd class="mt-1 text-3xl font-bold">7</dd></div>
                <div><dt class="text-sm text-slate-500 dark:text-slate-400">Panel per peran</dt><dd class="mt-1 text-3xl font-bold">4</dd></div>
                <div><dt class="text-sm text-slate-500 dark:text-slate-400">Peran pengguna</dt><dd class="mt-1 text-3xl font-bold">14</dd></div>
                <div><dt class="text-sm text-slate-500 dark:text-slate-400">Database per universitas</dt><dd class="mt-1 text-3xl font-bold">1:1</dd></div>
            </dl>
        </div>
    </section>

    {{-- Fitur --}}
    <section id="fitur" class="scroll-mt-20 border-t border-slate-200 bg-slate-50 py-20 sm:py-28 dark:border-slate-800 dark:bg-slate-900/40">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">Fitur</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Tujuh modul, satu alur data</h2>
                <p class="mt-4 text-slate-600 dark:text-slate-400">Data KRS, nilai, dan progres TA mengalir antarmodul. Profil dosen dipakai untuk rekomendasi pengampu, penguji, dan pembimbing, progres TA memicu alert, dan semuanya muncul di dashboard pimpinan.</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $module)
                    <div class="group rounded-2xl border border-slate-200 bg-white p-6 transition hover:-translate-y-0.5 hover:shadow-lg dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $module['icon'] }}" /></svg>
                            </span>
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $module['code'] }}</span>
                        </div>
                        <h3 class="mt-5 font-semibold">{{ $module['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-400">{{ $module['desc'] }}</p>
                    </div>
                @endforeach
                <div class="rounded-2xl border border-dashed border-indigo-300 bg-indigo-50/60 p-6 dark:border-indigo-500/30 dark:bg-indigo-500/5">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" /></svg>
                    </span>
                    <h3 class="mt-5 font-semibold">Multi-tenant universitas</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-400">Setiap universitas terisolasi: subdomain, database, pengguna, dan peran sendiri. Di dalamnya, data dipisah per fakultas dan prodi.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Peran --}}
    <section class="py-20 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">Untuk semua peran</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Satu login, panel sesuai peran</h2>
                    <p class="mt-4 text-slate-600 dark:text-slate-400">Pengguna masuk lewat satu halaman login, lalu diarahkan otomatis ke panel yang sesuai. Hak akses diatur per peran, mulai dari mahasiswa sampai dekan.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($roles as $role)
                        <div class="rounded-xl border border-slate-200 p-5 dark:border-slate-800">
                            <p class="font-semibold">{{ $role['name'] }}</p>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $role['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Cara kerja --}}
    <section id="cara-kerja" class="scroll-mt-20 border-y border-slate-200 bg-slate-50 py-20 sm:py-24 dark:border-slate-800 dark:bg-slate-900/40">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">Cara kerja</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Dari pendaftaran sampai siap dipakai</h2>
            </div>
            <ol class="mt-12 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['Kirim pendaftaran', 'Isi data universitas dan penanggung jawab melalui formulir di bawah.'],
                    ['Verifikasi Super Admin', 'Tim SIFAK memeriksa data, lalu membuat database dan akun Admin Universitas.'],
                    ['Mulai gunakan', 'Admin mengisi master data (prodi, dosen, mahasiswa), lalu modul M1–M7 siap dipakai.'],
                ] as $i => [$title, $desc])
                    <li class="relative rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-4 font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-400">{{ $desc }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Registrasi --}}
    <section id="daftar" class="scroll-mt-20 py-20 sm:py-28">
        <div class="mx-auto grid max-w-6xl gap-12 px-4 sm:px-6 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">Registrasi universitas</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Daftarkan universitas Anda</h2>
                <p class="mt-4 text-slate-600 dark:text-slate-400">Pendaftaran akan ditinjau oleh Super Admin. Setelah disetujui, universitas Anda mendapat:</p>
                <ul class="mt-6 space-y-3 text-sm text-slate-700 dark:text-slate-300">
                    @foreach (['Subdomain khusus, misalnya ueu.' . config('sifak.base_domain'), 'Database terpisah untuk data universitas', 'Akun Admin Universitas untuk mengelola fakultas & prodi', 'Akses ke seluruh modul M1–M7'] as $benefit)
                        <li class="flex gap-3">
                            <svg class="h-5 w-5 flex-none text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
                <p class="mt-8 text-sm text-slate-500 dark:text-slate-400">Sudah punya akun? <a href="{{ url('/login') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Masuk di sini</a></p>
            </div>
            <div class="lg:col-span-3">
                <livewire:register-universitas />
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-slate-200 py-10 dark:border-slate-800">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 text-sm text-slate-500 sm:flex-row sm:px-6 dark:text-slate-400">
        <p>&copy; {{ date('Y') }} SIFAK — Sistem Informasi Akademik Terintegrasi</p>
        <div class="flex gap-6">
            <a href="#fitur" class="hover:text-slate-900 dark:hover:text-white">Fitur</a>
            <a href="#daftar" class="hover:text-slate-900 dark:hover:text-white">Daftar</a>
            <a href="{{ url('/login') }}" class="hover:text-slate-900 dark:hover:text-white">Masuk</a>
        </div>
    </div>
</footer>

@livewireScripts
</body>
</html>
