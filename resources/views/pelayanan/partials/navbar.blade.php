<style>
    /* Clean Open Center Navigation Links with Fluid Sliding Indicator & Dividers */
    .nav-sliding-wrapper {
        position: relative;
        padding: 4px 8px;
        background: transparent;
        border: none;
        box-shadow: none;
        display: inline-flex;
        align-items: center;
        gap: 0 !important;
    }

    .nav-divider {
        color: #d1d5db;
        font-weight: 300;
        font-size: 1.2rem;
        margin: 0 18px;
        user-select: none;
        pointer-events: none;
        line-height: 1;
        transition: color 0.3s ease, opacity 0.3s ease;
        opacity: 0.75;
    }

    html.dark .nav-divider {
        color: rgba(255, 255, 255, 0.22);
    }

    /* Fluid Organic Liquid Sliding Indicator - Hardware Accelerated 120FPS */
    .nav-sliding-pill {
        position: absolute;
        top: 0;
        left: 0;
        width: 0;
        height: 0;
        border-radius: 12px;
        background: color-mix(in srgb, var(--primary) 12%, transparent);
        border: 1px solid color-mix(in srgb, var(--primary) 20%, transparent);
        box-shadow: 0 4px 14px color-mix(in srgb, var(--primary) 10%, transparent);
        pointer-events: none;
        opacity: 0;
        z-index: 1;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
        transform-style: preserve-3d;
        will-change: transform, width, height, opacity;
        /* Ultra smooth Apple-style spring ease-out bezier curve */
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                    width 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                    height 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                    opacity 0.2s ease;
    }

    .nav-sliding-pill::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 15%;
        width: 70%;
        height: 3px;
        background: var(--primary);
        border-radius: 99px;
        box-shadow: 0 0 10px color-mix(in srgb, var(--primary) 70%, transparent);
    }

    html.dark .nav-sliding-pill {
        background: color-mix(in srgb, var(--primary-light) 15%, transparent);
        border-color: color-mix(in srgb, var(--primary-light) 25%, transparent);
        box-shadow: 0 4px 16px color-mix(in srgb, var(--primary-light) 15%, transparent);
    }
    
    html.dark .nav-sliding-pill::after {
        background: var(--primary-light);
        box-shadow: 0 0 10px color-mix(in srgb, var(--primary-light) 70%, transparent);
    }

    .nav-center-link {
        position: relative;
        z-index: 2;
        padding: 6px 16px;
        border-radius: 14px;
        color: var(--text-light, #43474f);
        font-weight: 700;
        font-size: 1.02rem;
        letter-spacing: -0.01em;
        transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none !important;
        cursor: pointer;
    }

    html.dark .nav-center-link {
        color: var(--text, #eaf1ff);
    }

    .nav-center-link:hover,
    .nav-center-link.active-nav {
        color: var(--primary) !important;
        transform: translateY(-2px) scale(1.04);
        text-shadow: 0 2px 10px color-mix(in srgb, var(--primary) 15%, transparent);
    }

    html.dark .nav-center-link:hover,
    html.dark .nav-center-link.active-nav {
        color: var(--primary-light) !important;
        text-shadow: 0 2px 12px color-mix(in srgb, var(--primary-light) 25%, transparent);
    }

    .nav-blue-glow-btn {
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
    }
    .nav-blue-glow-btn:hover {
        background: rgba(17, 92, 185, 0.1) !important;
        color: #115cb9 !important;
        transform: translateY(-2px) scale(1.06) !important;
        box-shadow: 0 4px 12px rgba(17, 92, 185, 0.15) !important;
    }
    .nav-blue-glow-btn:hover {
        background: rgba(17, 92, 185, 0.1) !important;
        color: #115cb9 !important;
        transform: translateY(-2px) scale(1.06) !important;
        box-shadow: 0 4px 12px rgba(17, 92, 185, 0.15) !important;
    }

    /* View Transitions for Smooth Circular Theme Expand */
    ::view-transition-old(root),
    ::view-transition-new(root) {
        animation: none;
        mix-blend-mode: normal;
    }
    ::view-transition-old(root) {
        z-index: 1;
    }
    ::view-transition-new(root) {
        z-index: 9999;
    }
    .dark::view-transition-old(root) {
        z-index: 9999;
    }
    .dark::view-transition-new(root) {
        z-index: 1;
    }
    .theme-ripple-overlay {
        position: fixed;
        top: 0;
        left: 0;
        border-radius: 50%;
        pointer-events: none;
        z-index: 99999;
        transform: translate(-50%, -50%) scale(0);
        transition: transform 0.45s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease-out;
    }
    @keyframes pulse-red {
        0% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
        }
        70% {
            box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
        }
    }
</style>

    <!-- Navbar -->
    <nav class="site-nav">
        <div class="container-fluid d-flex flex-nowrap justify-content-between align-items-center px-2.5 px-sm-4 px-md-5" style="max-width: 1280px; margin: 0 auto;">
            <a href="{{ route('home') }}" class="nav-brand" style="min-width: 0; flex-shrink: 1;">
                <img src="{{ asset('assets/images/logo_bakesbangpol_2026.png') }}" alt="Logo Bakesbangpol Kabupaten Bogor" style="height: 50px; width: auto; object-fit: contain; margin-right: 0.5rem; flex-shrink: 0;">
                <div class="nav-brand-text" style="min-width: 0; overflow: hidden;">
                    <strong class="text-truncate">Bangga Online<span class="d-none d-md-inline"> Kab Bogor</span></strong>
                    <span>Layanan Integrasi Izin Riset, Magang & Rekomendasi Kabupaten Bogor</span>
                </div>
            </a>

            @php
                $hasAcceptedMagang = auth()->check() && \App\Models\MagangApplication::where('user_id', auth()->id())->whereIn('status', ['diterima', 'aktif'])->exists();
                $unreadNotifCount = auth()->check() ? \App\Models\Notification::where('user_id', auth()->id())->where('dibaca', false)->count() : 0;
            @endphp

            @guest
            <!-- Center Navigation Links -->
            <ul class="d-none d-md-flex align-items-center mb-0 list-unstyled mx-auto nav-sliding-wrapper" id="nav-sliding-wrapper">
                <div id="nav-sliding-pill" class="nav-sliding-pill"></div>
                <li>
                    <a href="{{ route('home') }}#timeline-section" class="nav-center-link" data-nav-target="timeline-section">
                        <span>Alur Permohonan</span>
                    </a>
                </li>
                <li><span class="nav-divider">|</span></li>
                <li>
                    <a href="{{ route('home') }}#services-section" class="nav-center-link" data-nav-target="services-section">
                        <span>Jenis Layanan</span>
                    </a>
                </li>
                <li><span class="nav-divider">|</span></li>
                <li>
                    <a href="{{ route('home') }}#instansi-section" class="nav-center-link" data-nav-target="instansi-section">
                        <span>Instansi Tujuan</span>
                    </a>
                </li>
                <li><span class="nav-divider">|</span></li>
                <li>
                    <a href="{{ route('home') }}#panduan-section" class="nav-center-link" data-nav-target="panduan-section">
                        <span>Panduan</span>
                    </a>
                </li>
            </ul>
            @endguest

            <ul class="nav-links d-flex align-items-center gap-1.5 sm:gap-2.5 flex-shrink-0">


                <!-- Light / Dark Mode Toggle Button (Outside, round button) -->
                <li>
                    <button id="theme-toggle" class="nav-blue-glow-btn btn-nav-icon p-0 d-flex align-items-center justify-content-center border-0" type="button" aria-label="Toggle theme" style="border-radius: 50% !important; background: var(--border); color: var(--text-muted); outline: none; box-shadow: none; text-decoration: none !important;">
                        <span id="theme-toggle-icon" class="material-symbols-outlined" style="font-size: 18px; text-decoration: none !important; border-bottom: 0 !important;">dark_mode</span>
                    </button>
                    <script>
                        (function() {
                            try {
                                var isDark = document.documentElement.classList.contains('dark') || localStorage.getItem('theme') === 'dark';
                                var icon = document.getElementById('theme-toggle-icon');
                                if (icon && isDark) {
                                    icon.textContent = 'light_mode';
                                    icon.style.color = '#fdcb6e';
                                }
                            } catch(e) {}
                        })();
                    </script>
                </li>

                @if(auth()->check())
                    <!-- Burger Toggle Button (For Sidebar Menu, only shown when logged in) -->
                    <li>
                        <button class="nav-blue-glow-btn btn-nav-icon p-0 d-flex align-items-center justify-content-center border-0 position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#userMenu" aria-label="Toggle menu" style="border-radius: 50% !important; color: var(--text); outline: none; box-shadow: none; text-decoration: none !important;">
                            <i class="fa-solid fa-bars fs-6 fs-sm-5" style="text-decoration: none !important;"></i>
                            <span id="burger-notif-dot" class="position-absolute bg-danger border border-white dark:border-slate-900 rounded-circle {{ $unreadNotifCount > 0 ? '' : 'd-none' }}" style="top: 2px; right: 2px; width: 10px; height: 10px; animation: pulse-red 2s infinite;"></span>
                        </button>
                    </li>
                @else
                    <!-- Login Button (For Guest, shown outside on navbar) -->
                    <li>
                        <a href="{{ route('login.form') }}" class="nav-center-link nav-blue-glow-btn px-2.5 py-1 sm:px-3 sm:py-1.5" style="font-size: 0.82rem;">
                            <i class="fa-solid fa-lock"></i> <span>Login</span>
                        </a>
                    </li>
                    <!-- Mobile Hamburger Menu Button for Guest -->
                    <li class="d-md-none">
                        <button class="nav-blue-glow-btn btn-nav-icon p-0 d-flex align-items-center justify-content-center border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#guestMenu" aria-label="Buka menu navigasi mobile" style="border-radius: 50% !important; color: var(--text); outline: none; box-shadow: none;">
                            <i class="fa-solid fa-bars fs-6 fs-sm-5"></i>
                        </button>
                    </li>
                @endif
            </ul>
        </div>
    </nav>

    @if(auth()->check())
    <!-- Sidebar Drawer (Off-canvas, only for authenticated users) -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="userMenu" style="max-width: 340px; background-color: var(--bg);">
        <div class="offcanvas-header justify-content-end pb-0 border-0">
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-4 pt-2">
            <!-- User Profile Section -->
            <div class="text-center py-4 mb-4">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; border-radius: 50%; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: white; font-weight: 700; font-size: 1.8rem; box-shadow: 0 4px 15px rgba(108, 92, 231, 0.2);">
                    {{ strtoupper(substr(auth()->user()->name ?? auth()->user()->nama ?? 'U', 0, 1)) }}
                </div>
                <h5 style="font-weight: 700; color: var(--dark); margin-bottom: 0.2rem;" class="text-truncate">{{ auth()->user()->name ?? auth()->user()->nama ?? 'User' }}</h5>
                @if(auth()->user()->role !== 'user')
                <span class="badge rounded-pill bg-light text-muted px-3 py-1.5 border" style="font-size: 0.75rem; text-transform: capitalize; color: var(--text-muted) !important;">
                    {{ str_replace('_', ' ', auth()->user()->role) }}
                </span>
                @endif
            </div>

            <!-- Navigation Links -->
            <div class="d-flex flex-column gap-2.5">
                <!-- Edit Profil / Data Diri -->
                <a href="{{ route('landing.profile') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none transition-all" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);" onmouseover="this.style.transform='translateX(4px)'; this.style.borderColor='var(--primary)';" onmouseout="this.style.transform='none'; this.style.borderColor='var(--border)';">
                    <span class="d-flex align-items-center gap-2" style="font-weight: 600; font-size: 0.9rem;">
                        <i class="fa-regular fa-user text-primary fs-5"></i> Edit Profil / Data Diri
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                </a>

                <!-- Notifikasi -->
                <button type="button" data-bs-toggle="modal" data-bs-target="#notificationModal" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none transition-all border-0 text-start w-100" style="color: var(--text); background: var(--bg); border: 1px solid var(--border) !important; outline: none;" onmouseover="this.style.transform='translateX(4px)'; this.style.borderColor='var(--primary) !important';" onmouseout="this.style.transform='none'; this.style.borderColor='var(--border) !important';">
                    <span class="d-flex align-items-center gap-2" style="font-weight: 600; font-size: 0.9rem;">
                        <i class="fa-regular fa-bell text-primary fs-5"></i> Notifikasi
                        <span id="nav-notif-badge" class="badge rounded-pill bg-danger ms-1 {{ $unreadNotifCount > 0 ? '' : 'd-none' }}" style="font-size: 0.7rem;">{{ $unreadNotifCount }}</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                </button>

                @if(in_array(auth()->user()->role, ['user', 'peserta']))
                    @php
                        $isPesertaAccepted = \App\Models\MagangApplication::where('user_id', auth()->id())
                            ->whereIn('status', ['diterima', 'aktif'])
                            ->exists();
                    @endphp
                    @if($isPesertaAccepted)
                    <!-- Dashboard Peserta -->
                    <a href="{{ route('peserta.dashboard') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none transition-all border-0 text-start w-100 mt-1" style="color: var(--text); background: var(--bg); border: 1px solid var(--border) !important; outline: none;" onmouseover="this.style.transform='translateX(4px)'; this.style.borderColor='var(--primary) !important';" onmouseout="this.style.transform='none'; this.style.borderColor='var(--border) !important';">
                        <span class="d-flex align-items-center gap-2" style="font-weight: 600; font-size: 0.9rem;">
                            <i class="fa-solid fa-gauge-high text-primary fs-5"></i> Dashboard Magang
                        </span>
                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                    </a>

                    <!-- Absensi (Peserta) -->
                    <a href="{{ route('absensi.index') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none transition-all border-0 text-start w-100 mt-1" style="color: var(--text); background: var(--bg); border: 1px solid var(--border) !important; outline: none;" onmouseover="this.style.transform='translateX(4px)'; this.style.borderColor='var(--primary) !important';" onmouseout="this.style.transform='none'; this.style.borderColor='var(--border) !important';">
                        <span class="d-flex align-items-center gap-2" style="font-weight: 600; font-size: 0.9rem;">
                            <i class="fa-solid fa-clipboard-user text-primary fs-5"></i> Absensi Hari Ini (Kamera)
                        </span>
                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                    </a>
                    @endif
                @endif

                <!-- Dashboard Route -->
                @php
                    $dashboardRoute = null;
                    if (auth()->user()->role === 'superadmin') {
                        $dashboardRoute = route('superadmin.dashboard');
                    } elseif (in_array(auth()->user()->role, ['admin', 'admin_instansi'], true)) {
                        $dashboardRoute = route('admin.dashboard');
                    } elseif (auth()->user()->role === 'dinas') {
                        $dashboardRoute = route('dinas.dashboard');
                    } elseif (auth()->user()->role === 'bidang') {
                        $dashboardRoute = route('bidang.dashboard');
                    }
                @endphp
                @if($dashboardRoute)
                    <a href="{{ $dashboardRoute }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none transition-all mt-1" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);" onmouseover="this.style.transform='translateX(4px)'; this.style.borderColor='var(--primary)';" onmouseout="this.style.transform='none'; this.style.borderColor='var(--border)';">
                        <span class="d-flex align-items-center gap-2" style="font-weight: 600; font-size: 0.9rem;">
                            <i class="fa-solid fa-gauge-high text-primary fs-5"></i> Dashboard Admin
                        </span>
                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                    </a>
                @endif
                
                @if(in_array(auth()->user()->role, ['dinas', 'kesbangpol', 'admin', 'superadmin']))
                    <!-- Dashboard SIMALAM (Absensi) -->
                    <a href="{{ route('absensi.admin.dashboard', ['tab' => 'rekap']) }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none transition-all mt-1" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);" onmouseover="this.style.transform='translateX(4px)'; this.style.borderColor='var(--primary)';" onmouseout="this.style.transform='none'; this.style.borderColor='var(--border)';">
                        <span class="d-flex align-items-center gap-2" style="font-weight: 600; font-size: 0.9rem;">
                            <i class="fa-solid fa-calendar-check text-primary fs-5"></i> Dashboard Absensi
                        </span>
                        <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                    </a>
                @endif
            </div>

            <!-- Logout Button -->
            <div class="pt-3 border-top mt-auto">
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link text-decoration-none w-100 rounded-3 d-flex align-items-center justify-content-center gap-2 py-2.5" style="color: var(--rose); font-weight: 600; font-size: 0.95rem; transition: all 0.2s;" onmouseover="this.style.background='rgba(225, 112, 85, 0.08)'" onmouseout="this.style.background='transparent'">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar dari Akun
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif

    @guest
    <!-- Sidebar Drawer (Off-canvas for Guest Mobile Navigation) -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="guestMenu" style="max-width: 320px; background-color: var(--bg);">
        <div class="offcanvas-header border-0 pb-2">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('assets/images/logo_bakesbangpol_2026.png') }}" alt="Logo Bakesbangpol" style="height: 38px; width: auto; object-fit: contain;">
                <strong style="color: var(--dark); font-size: 0.95rem;">Bangga Online</strong>
            </div>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-4 pt-2">
            <p class="text-muted small mb-3">Layanan Integrasi Izin Riset, Magang & Rekomendasi Kabupaten Bogor</p>
            
            <div class="d-flex flex-column gap-2 mb-4">
                <a href="{{ route('home') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);">
                    <span class="d-flex align-items-center gap-2.5 font-semibold text-sm">
                        <i class="fa-solid fa-house text-primary"></i> Beranda
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small"></i>
                </a>

                <a href="{{ route('landing.instansi') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);">
                    <span class="d-flex align-items-center gap-2.5 font-semibold text-sm">
                        <i class="fa-solid fa-building text-primary"></i> Instansi Tujuan
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small"></i>
                </a>

                <a href="{{ route('landing.peserta') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);">
                    <span class="d-flex align-items-center gap-2.5 font-semibold text-sm">
                        <i class="fa-solid fa-users text-primary"></i> Daftar Peserta
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small"></i>
                </a>

                <a href="{{ route('landing.statistik_instansi') }}" class="d-flex align-items-center justify-content-between p-3 rounded-3 text-decoration-none" style="color: var(--text); background: var(--bg); border: 1px solid var(--border);">
                    <span class="d-flex align-items-center gap-2.5 font-semibold text-sm">
                        <i class="fa-solid fa-chart-pie text-primary"></i> Rekap Statistik
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small"></i>
                </a>
            </div>

            <!-- Login / Register Buttons -->
            <div class="mt-auto pt-3 border-top d-flex flex-column gap-2">
                <a href="{{ route('login.form') }}" class="btn btn-primary w-100 py-2.5 rounded-3 d-flex align-items-center justify-content-center gap-2 fw-semibold" style="font-size: 0.92rem;">
                    <i class="fa-solid fa-lock"></i> Masuk / Login
                </a>
                <a href="{{ route('register') }}" class="btn btn-outline-secondary w-100 py-2.5 rounded-3 d-flex align-items-center justify-content-center gap-2 fw-semibold" style="font-size: 0.92rem; border-color: var(--border); color: var(--text);">
                    <i class="fa-solid fa-user-plus"></i> Buat Akun Baru
                </a>
            </div>
        </div>
    </div>
    @endguest

    @if(auth()->check())
    <!-- Notification Modal -->
    <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="background-color: var(--bg); color: var(--text); border-radius: 1rem; border: 1px solid var(--border);">
                <div class="modal-header border-0 pb-0">
                    <h4 class="modal-title" id="notificationModalLabel" style="font-weight: 700; color: var(--primary);">
                        <i class="fa-regular fa-bell me-2"></i> Notifikasi
                    </h4>
                    <button type="button" class="btn-close text-reset" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-3" id="notification-list-container">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn w-100 rounded-3 py-2" style="font-size: 0.9rem; font-weight: 600; color: var(--text); background: var(--border); border: none; transition: all 0.2s;" onmouseover="this.style.color='var(--primary)';" onmouseout="this.style.color='var(--text)';" onclick="markAllNotificationsAsRead()">Tandai Semua Telah Dibaca</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function loadNotifications() {
            fetch('{{ url('/api/notifications') }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) return;
                
                const badge = document.getElementById('nav-notif-badge');
                if (badge) {
                    if (data.unread_count > 0) {
                        badge.textContent = data.unread_count;
                        badge.classList.remove('d-none');
                    } else {
                        badge.classList.add('d-none');
                    }
                }

                const burgerDot = document.getElementById('burger-notif-dot');
                if (burgerDot) {
                    if (data.unread_count > 0) {
                        burgerDot.classList.remove('d-none');
                    } else {
                        burgerDot.classList.add('d-none');
                    }
                }
                
                const container = document.getElementById('notification-list-container');
                if (container) {
                    if (!data.notifications || data.notifications.length === 0) {
                        container.innerHTML = '<div class="text-center text-muted py-5" style="font-size:1rem;"><i class="fa-solid fa-check-circle mb-3 fs-1 text-success opacity-50"></i><br>Tidak ada notifikasi baru</div>';
                        return;
                    }
                    
                    let html = '<div class="d-flex flex-column gap-3">';
                    data.notifications.forEach(n => {
                        const isUnread = !n.dibaca;
                        const bgStyle = isUnread 
                            ? 'background: rgba(17, 92, 185, 0.07); border: 1px solid rgba(17, 92, 185, 0.28) !important;' 
                            : 'background: var(--surface-variant, var(--bg)); border: 1px solid var(--border) !important;';
                        const dot = isUnread ? '<span class="position-absolute top-0 start-100 translate-middle p-1.5 bg-danger border border-light rounded-circle" style="transform: translate(-50%, -50%);"></span>' : '';
                        html += `
                            <div class="p-3 rounded-3 position-relative transition-all" style="${bgStyle} cursor: pointer;" onclick="if(this.dataset.link){ window.location.href=this.dataset.link; } markNotificationAsRead(${n.id});" data-link="${n.link || ''}">
                                ${dot}
                                <div class="d-flex justify-content-between align-items-start mb-1.5">
                                    <h5 class="mb-0" style="font-size: 1.02rem; font-weight: 700; color: var(--primary);">${n.judul}</h5>
                                    <small style="font-size: 0.8rem; font-weight: 500; color: var(--text-muted); margin-left: 1rem; white-space: nowrap;">${new Date(n.created_at).toLocaleDateString('id-ID')}</small>
                                </div>
                                <p class="mb-0" style="font-size: 0.9rem; line-height: 1.5; color: var(--text); font-weight: 500;">${n.pesan}</p>
                            </div>
                        `;
                    });
                    html += '</div>';
                    container.innerHTML = html;
                }
            })
            .catch(err => console.error(err));
        }

        function markAllNotificationsAsRead() {
            fetch('{{ url('/api/notifications/read-all') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(() => loadNotifications())
            .catch(err => console.error(err));
        }

        function markNotificationAsRead(id) {
            fetch('{{ url('/api/notifications') }}/' + id + '/read', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(() => loadNotifications())
            .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadNotifications();
            const notifModal = document.getElementById('notificationModal');
            if (notifModal) {
                notifModal.addEventListener('show.bs.modal', function () {
                    loadNotifications();
                });
            }
        });
    </script>
    @endif

    <script>
        (function () {
            const html = document.documentElement;
            
            function updateThemeUI() {
                const isDark = html.classList.contains('dark');
                const toggleIcon = document.getElementById('theme-toggle-icon');
                
                if (toggleIcon) {
                    if (isDark) {
                        toggleIcon.textContent = 'light_mode';
                        toggleIcon.style.color = '#fdcb6e'; // sun gold
                    } else {
                        toggleIcon.textContent = 'dark_mode';
                        toggleIcon.style.color = 'var(--text-muted)';
                    }
                }
            }

            function toggleThemeWithRipple(e) {
                if (!document.body.classList.contains('theme-transition')) {
                    document.body.classList.add('theme-transition');
                }
                const isDark = html.classList.contains('dark');
                const toggleBtn = document.getElementById('theme-toggle');

                let x = e && e.clientX ? e.clientX : window.innerWidth / 2;
                let y = e && e.clientY ? e.clientY : 50;

                if (toggleBtn) {
                    const rect = toggleBtn.getBoundingClientRect();
                    x = rect.left + rect.width / 2;
                    y = rect.top + rect.height / 2;
                }

                const nextIsDark = !isDark;
                const targetBg = nextIsDark ? '#0b1329' : '#ffffff';

                const maxRadius = Math.hypot(
                    Math.max(x, window.innerWidth - x),
                    Math.max(y, window.innerHeight - y)
                );

                const circle = document.createElement('div');
                circle.style.cssText = `
                    position: fixed;
                    top: ${y}px;
                    left: ${x}px;
                    width: 14px;
                    height: 14px;
                    margin-top: -7px;
                    margin-left: -7px;
                    border-radius: 50%;
                    background-color: ${targetBg};
                    pointer-events: none;
                    z-index: 999999;
                    will-change: transform;
                    transition: transform 0.48s cubic-bezier(0.22, 1, 0.36, 1);
                    transform: scale(1);
                    box-shadow: 0 0 30px ${targetBg};
                `;

                document.body.appendChild(circle);

                const scaleFactor = (maxRadius * 2.3) / 14;

                requestAnimationFrame(() => {
                    circle.style.transform = `scale(${scaleFactor})`;
                });

                setTimeout(() => {
                    if (nextIsDark) {
                        html.classList.add('dark');
                        localStorage.setItem('theme', 'dark');
                    } else {
                        html.classList.remove('dark');
                        localStorage.setItem('theme', 'light');
                    }
                    updateThemeUI();
                }, 160);

                setTimeout(() => {
                    circle.style.transition = 'opacity 0.22s ease-out';
                    circle.style.opacity = '0';
                    setTimeout(() => circle.remove(), 220);
                }, 460);
            }

            // Sliding Navbar Hover & Active Pill Controller & Theme UI Sync
            document.addEventListener('DOMContentLoaded', () => {
                updateThemeUI();

                const toggleBtn = document.getElementById('theme-toggle');
                if (toggleBtn) {
                    toggleBtn.addEventListener('click', (e) => {
                        toggleThemeWithRipple(e);
                    });
                }

                const wrapper = document.getElementById('nav-sliding-wrapper');
                const pill = document.getElementById('nav-sliding-pill');
                if (!wrapper || !pill) return;

                const links = wrapper.querySelectorAll('.nav-center-link');
                let activeLink = null;
                let isHoveringWrapper = false;

                function movePillTo(element, animateSlide = true) {
                    if (!element) {
                        pill.style.opacity = '0';
                        return;
                    }

                    const wrapperRect = wrapper.getBoundingClientRect();
                    const elemRect = element.getBoundingClientRect();

                    const x = elemRect.left - wrapperRect.left;
                    const y = elemRect.top - wrapperRect.top;
                    const w = elemRect.width;
                    const h = elemRect.height;

                    if (!animateSlide) {
                        pill.style.transition = 'none';
                        pill.style.transform = `translate3d(${x}px, ${y}px, 0)`;
                        pill.style.width = `${w}px`;
                        pill.style.height = `${h}px`;
                        pill.style.opacity = '1';
                        void pill.offsetWidth;
                        setTimeout(() => {
                            pill.style.transition = '';
                        }, 60);
                    } else {
                        pill.style.transform = `translate3d(${x}px, ${y}px, 0)`;
                        pill.style.width = `${w}px`;
                        pill.style.height = `${h}px`;
                        pill.style.opacity = '1';
                    }
                }

                function checkActiveState() {
                    const hash = window.location.hash.replace('#', '');
                    let found = false;

                    links.forEach(link => {
                        const target = link.getAttribute('data-nav-target') || (link.getAttribute('href') || '').split('#')[1];
                        if (hash && target === hash) {
                            links.forEach(l => l.classList.remove('active-nav'));
                            link.classList.add('active-nav');
                            activeLink = link;
                            found = true;
                        }
                    });

                    if (activeLink && !isHoveringWrapper) {
                        movePillTo(activeLink, false);
                    }
                }

                let targetSectionLocked = null;
                let clickScrollTimer = null;

                window.addEventListener('wheel', () => {
                    targetSectionLocked = null;
                }, { passive: true });

                window.addEventListener('touchmove', () => {
                    targetSectionLocked = null;
                }, { passive: true });

                links.forEach(link => {
                    link.addEventListener('click', (e) => {
                        const targetId = link.getAttribute('data-nav-target') || (link.getAttribute('href') || '').split('#')[1];
                        if (targetId) {
                            const targetSection = document.getElementById(targetId);
                            if (targetSection) {
                                e.preventDefault();
                                const offset = 85;
                                const bodyRect = document.body.getBoundingClientRect().top;
                                const elementRect = targetSection.getBoundingClientRect().top;
                                const elementPosition = elementRect - bodyRect;
                                const offsetPosition = elementPosition - offset;

                                targetSectionLocked = targetId;
                                if (clickScrollTimer) clearTimeout(clickScrollTimer);

                                window.scrollTo({
                                    top: offsetPosition,
                                    behavior: 'smooth'
                                });

                                if (history.pushState) {
                                    history.pushState(null, null, '#' + targetId);
                                }

                                const handleScrollEnd = () => {
                                    targetSectionLocked = null;
                                    window.removeEventListener('scrollend', handleScrollEnd);
                                };

                                if ('onscrollend' in window) {
                                    window.addEventListener('scrollend', handleScrollEnd, { once: true });
                                }

                                clickScrollTimer = setTimeout(() => {
                                    targetSectionLocked = null;
                                }, 2500);
                            }
                        }

                        links.forEach(l => l.classList.remove('active-nav'));
                        link.classList.add('active-nav');
                        activeLink = link;
                        movePillTo(link, false);
                    });
                });

                // ScrollSpy to update active state based on scroll
                const sections = Array.from(links).map(link => {
                    const targetId = link.getAttribute('data-nav-target') || (link.getAttribute('href') || '').split('#')[1];
                    return targetId ? document.getElementById(targetId) : null;
                }).filter(Boolean);

                const observerOptions = {
                    root: null,
                    rootMargin: '-100px 0px -60% 0px',
                    threshold: 0
                };

                const observer = new IntersectionObserver((entries) => {
                    if (targetSectionLocked) {
                        const targetEntry = entries.find(e => e.target.id === targetSectionLocked && e.isIntersecting);
                        if (targetEntry) {
                            targetSectionLocked = null;
                        } else {
                            return;
                        }
                    }

                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const targetId = entry.target.id;
                            const currentLink = Array.from(links).find(link => {
                                const lId = link.getAttribute('data-nav-target') || (link.getAttribute('href') || '').split('#')[1];
                                return lId === targetId;
                            });

                            if (currentLink) {
                                links.forEach(l => l.classList.remove('active-nav'));
                                currentLink.classList.add('active-nav');
                                activeLink = currentLink;
                                movePillTo(currentLink, true);
                            }
                        }
                    });
                }, observerOptions);

                sections.forEach(section => observer.observe(section));

                window.addEventListener('scroll', () => {
                    if (targetSectionLocked) return;
                    // Remove active state if user scrolls up past the first section
                    if (window.scrollY < 200) {
                        links.forEach(l => l.classList.remove('active-nav'));
                        activeLink = null;
                        movePillTo(null);
                    }
                });

                checkActiveState();
            });
        })();
    </script>
