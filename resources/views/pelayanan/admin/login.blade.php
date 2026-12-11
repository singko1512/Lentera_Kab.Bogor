@extends('pelayanan.layouts.admin')

@section('title', $activeAuthMode === 'register' ? 'Register Peserta' : ($activeAuthMode === 'forgot' ? 'Lupa Password Peserta' : $title))

@section('styles')
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

<!-- Tailwind CSS & Config for Login Redesign -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=block" rel="stylesheet"/>
<style>
    .material-symbols-outlined {
        font-family: 'Material Symbols Outlined' !important;
        font-weight: normal;
        font-style: normal;
        font-size: 24px;
        line-height: 1;
        letter-spacing: normal;
        text-transform: none;
        display: inline-block;
        white-space: nowrap;
        word-wrap: normal;
        direction: ltr;
        -webkit-font-feature-settings: 'liga';
        font-feature-settings: 'liga';
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
    }
</style>
<script>
    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                "colors": {
                    "outline": "#737780",
                    "on-surface-variant": "#43474f",
                    "surface-container": "#e5eeff",
                    "outline-variant": "#c3c6d1",
                    "on-primary": "#ffffff",
                    "surface-container-low": "#eff4ff",
                    "on-surface": "#0b1c30",
                    "background": "#f8f9ff",
                    "primary-container": "#003366",
                    "on-primary-container": "#799dd6",
                    "surface-container-lowest": "#ffffff",
                    "secondary": "#115cb9",
                    "primary": "#001e40",
                    "error": "#ba1a1a",
                },
                "spacing": {
                    "stack-sm": "0.5rem",
                    "stack-md": "1rem",
                    "stack-lg": "2rem",
                    "margin-desktop": "2.5rem",
                    "margin-mobile": "1rem"
                },
                "fontFamily": {
                    "body-lg": ["Plus Jakarta Sans"],
                    "headline-lg": ["Plus Jakarta Sans"],
                    "caption": ["Plus Jakarta Sans"],
                    "display-lg": ["Plus Jakarta Sans"],
                    "headline-lg-mobile": ["Plus Jakarta Sans"],
                    "title-lg": ["Plus Jakarta Sans"],
                    "body-md": ["Plus Jakarta Sans"],
                    "label-md": ["Plus Jakarta Sans"],
                    "headline-md": ["Plus Jakarta Sans"]
                }
            }
        }
    }
</script>
<style>
    /* Prevent default admin layout conflicts */
    body { background-color: #f8f9ff !important; margin: 0; padding: 0; overflow-x: hidden; }
    #wrapper, .page-wrapper { margin: 0 !important; padding: 0 !important; width: 100% !important; min-height: 100vh !important; }
    .navbar, footer { display: none !important; }
    
    .ambient-shadow-level-1 {
        box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.05);
    }
    .input-focus-glow:focus {
        box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.2);
    }
</style>
@endsection

@section('content')
<div class="min-h-screen md:h-screen md:overflow-hidden flex flex-col md:flex-row w-full m-0 p-0 relative md:absolute top-0 left-0 bg-background">
    <!-- Left Side: Branding / Imagery -->
    <div class="hidden md:flex flex-col md:w-5/12 lg:w-1/2 bg-primary-container relative overflow-hidden text-on-primary p-margin-desktop justify-between h-full">
        <div class="absolute inset-0 z-0 mix-blend-overlay opacity-30 bg-cover bg-center" style="background-image: url('{{ asset('assets/tugu_pancakarsa.jpg') }}')"></div>
        
        <div class="relative z-10 flex items-center gap-3">
                <img src="{{ asset('assets/images/logo_bakesbangpol_2026.png') }}" alt="Logo Bakesbangpol Kabupaten Bogor" class="h-10 w-auto object-contain">
                <span class="text-[24px] font-bold tracking-tight">BANGGA ONLINE</span>
            </div>
            
            <h1 class="text-[32px] md:text-[48px] font-bold mt-12 max-w-lg leading-tight">
                Mulai Perjalanan Karir Anda Bersama Kami.
            </h1>
            <p class="text-[18px] text-on-primary-container mt-stack-md max-w-md">
                Layanan Integrasi Izin Riset, Magang, dan Rekomendasi <br class="hidden lg:block"> Kabupaten Bogor membuka peluang bagi talenta terbaik untuk berkontribusi dan berkembang.
            </p>
        

    </div>

    <!-- Right Side: Form Content -->
    <div class="w-full md:w-7/12 lg:w-1/2 flex flex-col items-center justify-center p-4 sm:p-6 md:p-margin-desktop bg-background min-h-screen md:h-full overflow-y-auto">
        <div class="w-full max-w-xl bg-surface-container-lowest rounded-xl ambient-shadow-level-1 border-t-4 border-primary-container p-5 sm:p-6 md:p-stack-lg my-auto">
            
            <div class="md:hidden flex items-center gap-2 mb-stack-md text-primary-container">
                <img src="{{ asset('assets/images/logo_bakesbangpol_2026.png') }}" alt="Logo Bakesbangpol Kabupaten Bogor" class="h-9 w-auto object-contain">
                <span class="text-[24px] font-bold">BANGGA ONLINE</span>
            </div>

            <!-- Form Header -->
            <div class="mb-stack-lg">
                <h2 class="text-[24px] md:text-[32px] font-bold text-on-surface mb-2">
                    {{ $activeAuthMode === 'register' ? 'Buat Akun' : ($activeAuthMode === 'forgot' ? 'Lupa Kata Sandi' : $title) }}
                </h2>
                @if($activeAuthMode === 'register')
                    <p class="text-[16px] text-on-surface-variant">
                        Daftar untuk mengakses layanan rekomendasi dan izin Pemerintah Kabupaten Bogor.
                    </p>
                @elseif($activeAuthMode === 'forgot')
                    <p class="text-[16px] text-on-surface-variant">
                        Masukkan Email yang Anda daftarkan. Tautan untuk menyetel ulang kata sandi akan dikirimkan ke email Anda.
                    </p>
                @else
                    <p class="text-[16px] text-on-surface-variant">
                        Masuk untuk mengakses layanan Bangga Online.
                    </p>
                @endif
            </div>

            <!-- Flash Alerts & Link Previews -->
            @if(session('success'))
                <div class="bg-success/15 border border-success/30 text-success p-4 rounded-xl text-sm mb-4 flex flex-col gap-2">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5">check_circle</span>
                        <span>{{ session('success') }}</span>
                    </div>
                    @if(str_contains(session('success'), 'email') || str_contains(session('success'), 'Email'))
                        <div class="mt-2 pt-1">
                            <a href="https://mail.google.com" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2 bg-[#ea4335] hover:bg-[#d93025] text-white font-bold text-xs rounded-xl transition-all shadow-sm">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                    <path d="M24 5.457v13.909c0 .904-.732 1.636-1.636 1.636h-3.819V11.73L12 16.64l-6.545-4.91v9.273H1.636A1.636 1.636 0 0 1 0 19.366V5.457c0-2.023 2.309-3.178 3.927-1.964L12 9.545l8.073-6.052c1.618-1.214 3.927-.059 3.927 1.964z"/>
                                </svg>
                                Buka Gmail
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @if(session('warning'))
                <div class="bg-amber-50 border border-amber-300 text-amber-900 dark:bg-amber-950/40 dark:border-amber-700/50 dark:text-amber-200 p-4 rounded-xl text-sm mb-4 flex flex-col gap-2">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5 text-amber-600 dark:text-amber-400">warning</span>
                        <span>{{ session('warning') }}</span>
                    </div>
                    @if(session('local_activation_url'))
                        <div class="mt-2 pt-1">
                            <a href="{{ session('local_activation_url') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-xl transition-all shadow-sm">
                                <span class="material-symbols-outlined text-[16px]">touch_app</span>
                                Buka Link Aktivasi / Reset (Mode Lokal)
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @if(session('error'))
                <div class="bg-error/15 border border-error/30 text-error p-4 rounded-xl text-sm mb-4 flex flex-col gap-2">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5">warning</span>
                        <span>{{ session('error') }}</span>
                    </div>
                    @if(session('resend_email'))
                        <form action="{{ route('account.activate.resend') }}" method="POST" class="mt-2">
                            @csrf
                            <input type="hidden" name="email" value="{{ session('resend_email') }}">
                            <button type="submit" class="text-xs bg-error text-white px-3.5 py-1.5 rounded-lg font-bold hover:bg-error/90 transition-colors inline-flex items-center gap-1 shadow-sm">
                                <span class="material-symbols-outlined text-[14px]">send</span>
                                Kirim Ulang Link Aktivasi Email
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            @if($activeAuthMode === 'register')
                <!-- REGISTRATION FORM -->
                <form data-turbo="false" action="{{ route('register.store') }}" method="POST" class="flex flex-col gap-stack-md">
                    @csrf
                    <!-- Grid Layout for 2 columns -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Nama Lengkap</label>
                            <input name="nama" type="text" value="{{ old('nama') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('nama')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Email</label>
                            <input name="email" type="email" value="{{ old('email') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('email')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">NIK</label>
                            <input name="nik" type="text" maxlength="16" oninput="this.value = this.value.replace(/[^0-9]/g, '')" value="{{ old('nik') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('nik')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">No WhatsApp</label>
                            <input name="no_hp" type="text" maxlength="15" oninput="this.value = this.value.replace(/[^0-9+]/g, ''); if(this.value.startsWith('0')) this.value = '+62' + this.value.substring(1);" value="{{ old('no_hp') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('no_hp')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Tempat Lahir</label>
                            <input name="tempat_lahir" type="text" value="{{ old('tempat_lahir') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('tempat_lahir')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Tanggal Lahir</label>
                            <input name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('tanggal_lahir')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Asal Kampus / Sekolah</label>
                            <input name="asal_instansi" type="text" value="{{ old('asal_instansi') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('asal_instansi')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Program Studi / Jurusan</label>
                            <input name="program_studi" type="text" value="{{ old('program_studi') }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('program_studi')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2 md:col-span-2">
                            <label class="text-[14px] font-medium text-on-surface">Nomor Induk (NIM / NIS / NISN) <span class="text-on-surface-variant text-[12px] font-normal">(Opsional)</span></label>
                            <input name="nim" type="text" value="{{ old('nim') }}" class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            @error('nim')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2 md:col-span-2">
                            <label class="text-[14px] font-medium text-on-surface">Alamat Lengkap</label>
                            <textarea name="alamat" required rows="2" class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">{{ old('alamat') }}</textarea>
                            <p class="text-xs text-on-surface-variant mt-1">Alamat domisili / tempat tinggal pribadi peserta (bukan alamat kampus/sekolah).</p>
                            @error('alamat')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Kata Sandi</label>
                            <div class="relative flex items-center">
                                <input id="register_password" name="password" type="password" required class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg pl-4 pr-11 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                                <button type="button" onclick="togglePasswordVisibility('register_password', this)" class="absolute right-3 text-on-surface-variant hover:text-on-surface focus:outline-none p-1 flex items-center justify-center rounded transition-colors" title="Tampilkan / Sembunyikan Password">
                                    <span class="material-symbols-outlined text-[20px]">visibility</span>
                                </button>
                            </div>
                            @error('password')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-[14px] font-medium text-on-surface">Konfirmasi Sandi</label>
                            <div class="relative flex items-center">
                                <input id="register_password_confirmation" name="password_confirmation" type="password" required class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg pl-4 pr-11 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                                <button type="button" onclick="togglePasswordVisibility('register_password_confirmation', this)" class="absolute right-3 text-on-surface-variant hover:text-on-surface focus:outline-none p-1 flex items-center justify-center rounded transition-colors" title="Tampilkan / Sembunyikan Password">
                                    <span class="material-symbols-outlined text-[20px]">visibility</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <!-- Cloudflare Turnstile -->
                    <div class="flex justify-center my-2">
                        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.key') }}" data-theme="auto"></div>
                    </div>
                    <button type="submit" class="w-full bg-primary-container text-on-primary text-[14px] font-semibold py-3 px-6 rounded-lg hover:bg-primary transition-colors flex justify-center items-center gap-2 mt-4">
                        Daftar Sekarang
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                    <p class="text-center text-[16px] text-on-surface-variant mt-2">
                        Sudah punya akun? <a href="{{ route('login.form') }}" class="text-secondary font-medium hover:underline">Masuk di sini</a>
                    </p>
                </form>

            @elseif($activeAuthMode === 'forgot')
                <!-- FORGOT PASSWORD FORM -->
                <form data-turbo="false" action="{{ route('password.verify') }}" method="POST" class="flex flex-col gap-stack-md">
                    @csrf
                    <div class="flex flex-col gap-2">
                        <label class="text-[14px] font-medium text-on-surface">Email Terdaftar (Gmail / Email) <span class="text-error">*</span></label>
                        <input name="email" type="email" value="{{ old('email') }}" placeholder="contoh@email.com" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                        @error('email')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="text-[14px] font-medium text-on-surface">NIK (Nomor Induk Kependudukan) <span class="text-on-surface-variant text-[12px] font-normal">(Opsional)</span></label>
                        <input name="nik" type="text" value="{{ old('nik') }}" placeholder="Masukkan 16 digit NIK Anda (jika ada)" class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                        @error('nik')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 mt-4">
                        <button type="submit" class="w-full bg-primary-container text-on-primary text-[14px] font-semibold py-3 px-6 rounded-lg hover:bg-primary transition-colors flex justify-center items-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">send</span>
                            Kirim Tautan Reset ke Email
                        </button>
                        <a href="{{ route('login.form') }}" data-turbo="false" class="w-full bg-white border border-outline text-on-surface text-[14px] font-semibold py-3 px-6 rounded-lg hover:bg-gray-50 transition-colors flex justify-center items-center gap-2">
                            Kembali
                        </a>
                    </div>
                </form>

            @else
                <!-- LOGIN FORM -->
                <form data-turbo="false" action="{{ $action }}" method="POST" class="flex flex-col gap-stack-md">
                    @csrf
                    @if(in_array($loginRole, ['admin', 'superadmin'], true))
                        <input type="hidden" name="expected_role" value="{{ $loginRole }}">
                    @endif
                    @php
                        $loginLabel = 'Username / Email';
                        $loginPlaceholder = 'contoh: user@gmail.com';
                    @endphp
                    <div class="flex flex-col gap-2">
                        <label class="text-[14px] font-medium text-on-surface">{{ $loginLabel }}</label>
                        <input name="login" type="text" value="{{ old('login', old('username', old('email'))) }}" placeholder="{{ $loginPlaceholder }}" required class="bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                        @error('login')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                    </div>
                    
                    <div class="flex flex-col gap-2">
                        <label class="text-[14px] font-medium text-on-surface">Kata Sandi</label>
                        <div class="relative flex items-center">
                            <input id="login_password" name="password" type="password" placeholder="Masukkan Kata Sandi Anda" required class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg pl-4 pr-11 py-3 text-[16px] text-on-surface focus:border-secondary focus:outline-none input-focus-glow transition-all">
                            <button type="button" onclick="togglePasswordVisibility('login_password', this)" class="absolute right-3 text-on-surface-variant hover:text-on-surface focus:outline-none p-1 flex items-center justify-center rounded transition-colors" title="Tampilkan / Sembunyikan Password">
                                <span class="material-symbols-outlined text-[20px]">visibility</span>
                            </button>
                        </div>
                        @error('password')<div class="text-error text-[12px] mt-1">{{ $message }}</div>@enderror
                        @if(! in_array($loginRole, ['admin', 'superadmin'], true))
                            <div class="flex justify-end -mt-0.5">
                                <a href="{{ route('password.request') }}" class="text-[13px] text-secondary font-medium hover:underline">Lupa sandi?</a>
                            </div>
                        @endif
                    </div>

                    <!-- Cloudflare Turnstile -->
                    <div class="flex justify-center my-2">
                        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.key') }}" data-theme="auto"></div>
                    </div>
                    <button type="submit" class="w-full bg-primary-container text-on-primary text-[14px] font-semibold py-3 px-6 rounded-lg hover:bg-primary transition-colors flex justify-center items-center gap-2 mt-3">
                        Masuk Sistem
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                    
                    @if(! in_array($loginRole, ['admin', 'superadmin'], true))
                        <p class="text-center text-[16px] text-on-surface-variant mt-2">
                            Belum punya akun? <a href="{{ route('login.form', ['mode' => 'register']) }}" class="text-secondary font-medium hover:underline">Daftar di sini</a>
                        </p>
                    @endif
                    <div class="mt-4 text-center">
                        <a href="{{ route('home') }}" data-turbo="false" class="inline-flex items-center gap-2 text-[14px] text-outline hover:text-on-surface transition-colors">
                            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                            Kembali ke Beranda
                        </a>
                    </div>
                </form>
            @endif

        </div>
    </div>
</div>

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn ? (btn.querySelector('.material-symbols-outlined') || btn.querySelector('i')) : null;
    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            if (icon.classList.contains('material-symbols-outlined')) {
                icon.textContent = 'visibility_off';
            } else if (icon.classList.contains('fa-eye')) {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }
    } else {
        input.type = 'password';
        if (icon) {
            if (icon.classList.contains('material-symbols-outlined')) {
                icon.textContent = 'visibility';
            } else if (icon.classList.contains('fa-eye-slash')) {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    }
}
</script>
@endsection
