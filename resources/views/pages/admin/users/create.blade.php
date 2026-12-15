<x-layouts::app :title="'Tambah Pengguna'">
    @php
        $roles = \App\Models\Role::whereIn('slug', ['pegawai', 'petugas'])
            ->orderBy('name')
            ->get();

        $units = \App\Models\Unit::where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    @endphp

    <div class="si-admin">

        <style>
            .si-admin {
                --green: #298c37;
                --green-dark: #1f6f2b;
                --green-light: #eef8f0;
                --ink-900: #0b1220;
                --ink-800: #111827;
                --ink-700: #1f2937;
                --ink-600: #374151;
                --ink-500: #4b5563;
                --ink-400: #6b7280;
                --ink-300: #9ca3af;
                --ink-200: #e5e7eb;
                --ink-100: #f3f4f6;
                --ink-50: #f9fafb;
                --danger: #dc2626;
                --radius-md: 12px;
                --radius-lg: 16px;
                --radius-xl: 20px;
                --shadow-xs: 0 1px 2px rgba(11,18,32,0.04);
                --shadow-xl: 0 25px 60px rgba(11,18,32,0.15);
                --ease: cubic-bezier(0.22, 1, 0.36, 1);

                display: flex;
                flex-direction: column;
                gap: 20px;
                width: 100%;
                max-width: 900px;
                margin: 0 auto;
            }

            .si-admin * { box-sizing: border-box; }

            /* ============================================
               HERO
            ============================================ */

            .si-hero {
                position: relative;
                overflow: hidden;
                border-radius: var(--radius-xl);
                padding: 28px 30px;
                background:
                    radial-gradient(circle at 90% 20%, rgba(255,255,255,0.15), transparent 45%),
                    radial-gradient(circle at 10% 90%, rgba(0,0,0,0.18), transparent 45%),
                    linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%);
                color: white;
                box-shadow: 0 16px 40px rgba(41,140,55,0.22);
            }

            .si-hero::before {
                content: "";
                position: absolute;
                inset: 0;
                background-image:
                    linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px);
                background-size: 36px 36px;
                mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
                -webkit-mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
                pointer-events: none;
            }

            .si-hero-inner {
                position: relative;
                z-index: 2;
                display: flex;
                flex-direction: column;
                gap: 20px;
            }

            @media (min-width: 768px) {
                .si-hero-inner {
                    flex-direction: row;
                    align-items: center;
                    justify-content: space-between;
                }
            }

            .si-hero-label {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 5px 12px;
                border-radius: 999px;
                background: rgba(255,255,255,0.15);
                border: 1px solid rgba(255,255,255,0.2);
                font-size: 11.5px;
                font-weight: 700;
                letter-spacing: 0.4px;
            }

            .si-hero-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #a7f3c0;
            }

            .si-hero-title {
                margin: 12px 0 0;
                font-size: clamp(22px, 3vw, 28px);
                font-weight: 800;
                letter-spacing: -0.6px;
                line-height: 1.2;
            }

            .si-hero-desc {
                margin: 8px 0 0;
                font-size: 14px;
                line-height: 1.6;
                color: rgba(255,255,255,0.88);
                max-width: 540px;
            }

            .si-hero-action {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 12px 22px;
                border-radius: var(--radius-md);
                background: rgba(255,255,255,0.12);
                border: 1px solid rgba(255,255,255,0.25);
                color: white;
                font-size: 13.5px;
                font-weight: 700;
                text-decoration: none;
                white-space: nowrap;
                transition: all 0.25s var(--ease);
            }

            .si-hero-action:hover {
                background: rgba(255,255,255,0.2);
                transform: translateY(-2px);
            }

            .si-hero-action svg { width: 15px; height: 15px; }

            /* ============================================
               CARD
            ============================================ */

            .si-card {
                background: white;
                border: 1px solid var(--ink-200);
                border-radius: var(--radius-lg);
                box-shadow: var(--shadow-xs);
                overflow: hidden;
            }

            .si-card-head {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 18px 22px;
                border-bottom: 1px solid var(--ink-100);
            }

            .si-card-head-icon {
                flex-shrink: 0;
                width: 36px;
                height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
                background: var(--green-light);
                color: var(--green);
            }

            .si-card-head-icon svg { width: 17px; height: 17px; }

            .si-card-title {
                margin: 0;
                font-size: 15px;
                font-weight: 750;
                color: var(--ink-900);
                letter-spacing: -0.2px;
            }

            .si-card-sub {
                margin: 3px 0 0;
                font-size: 12.5px;
                color: var(--ink-400);
                font-weight: 500;
            }

            .si-card-body { padding: 22px; }

            /* ============================================
               FORM
            ============================================ */

            .si-form-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 18px;
            }

            @media (min-width: 640px) {
                .si-form-grid { grid-template-columns: 1fr 1fr; }
                .si-form-grid .si-col-span-2 { grid-column: 1 / -1; }
            }

            .si-field {
                display: flex;
                flex-direction: column;
                gap: 7px;
                min-width: 0;
            }

            .si-label {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 13px;
                font-weight: 700;
                color: var(--ink-800);
            }

            .si-label svg {
                width: 14px;
                height: 14px;
                color: var(--ink-400);
            }

            .si-label .req { color: var(--danger); margin-left: 2px; }
            .si-label .opt {
                font-weight: 500;
                color: var(--ink-400);
                font-size: 11.5px;
                margin-left: 4px;
            }

            .si-input,
            .si-select {
                width: 100%;
                padding: 11px 14px;
                border: 1px solid var(--ink-200);
                border-radius: 10px;
                background: white;
                font-family: inherit;
                font-size: 13.5px;
                color: var(--ink-800);
                transition: all 0.2s var(--ease);
            }

            .si-input::placeholder { color: var(--ink-300); }

            .si-input:focus,
            .si-select:focus {
                outline: none;
                border-color: var(--green);
                box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
            }

            .si-input.has-error,
            .si-select.has-error {
                border-color: var(--danger);
                background: #fffafa;
            }

            .si-select {
                appearance: none;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
                background-repeat: no-repeat;
                background-position: right 14px center;
                background-size: 15px;
                padding-right: 42px;
                cursor: pointer;
            }

            .si-error {
                display: flex;
                align-items: flex-start;
                gap: 6px;
                margin-top: 6px;
                font-size: 12.5px;
                font-weight: 500;
                color: var(--danger);
                line-height: 1.5;
            }

            .si-error svg {
                flex-shrink: 0;
                width: 14px;
                height: 14px;
                margin-top: 1px;
            }

            .si-hint {
                margin-top: 6px;
                font-size: 12px;
                color: var(--ink-400);
                line-height: 1.5;
            }

            /* ============================================
               INFO BOX
            ============================================ */

            .si-info {
                display: flex;
                gap: 10px;
                padding: 12px 14px;
                border-radius: 10px;
                background: var(--green-light);
                border: 1px solid rgba(41,140,55,0.2);
                font-size: 12.5px;
                line-height: 1.55;
                color: #175623;
                margin-bottom: 20px;
            }

            .si-info svg {
                flex-shrink: 0;
                width: 16px;
                height: 16px;
                color: var(--green);
                margin-top: 1px;
            }

            /* ============================================
               SECTION DIVIDER
            ============================================ */

            .si-section-title {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 0 0 16px;
                padding-bottom: 12px;
                border-bottom: 1px dashed var(--ink-200);
                font-size: 12px;
                font-weight: 800;
                letter-spacing: 1.2px;
                text-transform: uppercase;
                color: var(--ink-400);
            }

            .si-section-title svg {
                width: 14px;
                height: 14px;
                color: var(--green);
            }

            .si-section-title:not(:first-child) {
                margin-top: 28px;
            }

            /* ============================================
               ACTIONS
            ============================================ */

            .si-actions {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 10px;
                padding: 18px 22px;
                background: var(--ink-50);
                border-top: 1px solid var(--ink-100);
            }

            .si-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                padding: 11px 20px;
                border: none;
                border-radius: 10px;
                font-family: inherit;
                font-size: 13.5px;
                font-weight: 700;
                text-decoration: none;
                cursor: pointer;
                white-space: nowrap;
                transition: all 0.25s var(--ease);
            }

            .si-btn svg { width: 15px; height: 15px; }

            .si-btn.is-primary {
                background: var(--green);
                color: white;
                box-shadow: 0 6px 16px rgba(41,140,55,0.18);
            }

            .si-btn.is-primary:hover {
                background: var(--green-dark);
                transform: translateY(-1px);
                box-shadow: 0 10px 22px rgba(41,140,55,0.25);
            }

            .si-btn.is-primary:disabled {
                opacity: 0.6;
                cursor: not-allowed;
                transform: none;
            }

            .si-btn.is-ghost {
                background: white;
                color: var(--ink-600);
                border: 1px solid var(--ink-200);
            }

            .si-btn.is-ghost:hover {
                color: var(--green);
                border-color: rgba(41,140,55,0.35);
                background: #fbfdfb;
            }

            /* ============================================
               MOBILE
            ============================================ */

            @media (max-width: 640px) {
                .si-hero {
                    padding: 22px 20px;
                    border-radius: 18px;
                }

                .si-hero-title { font-size: 22px; }
                .si-hero-desc { font-size: 13px; }

                .si-hero-action {
                    width: 100%;
                    padding: 11px 18px;
                    font-size: 13px;
                }

                .si-card-body { padding: 18px; }
                .si-card-head { padding: 16px 18px; }

                .si-form-grid {
                    grid-template-columns: 1fr;
                    gap: 16px;
                }

                .si-actions {
                    flex-direction: column-reverse;
                    padding: 16px 18px;
                }

                .si-actions .si-btn {
                    width: 100%;
                }
            }
        </style>


        {{-- =====================================================
             HERO
        ====================================================== --}}
        <div class="si-hero">
            <div class="si-hero-inner">

                <div>
                    <span class="si-hero-label">
                        <span class="si-hero-dot"></span>
                        Admin Panel
                    </span>

                    <h1 class="si-hero-title">
                        Tambah Pengguna
                    </h1>

                    <p class="si-hero-desc">
                        Tambahkan akun pengguna baru ke sistem LOKABAR.
                    </p>
                </div>

                <a href="{{ route('admin.users.index') }}" class="si-hero-action">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"/>
                        <polyline points="12 19 5 12 12 5"/>
                    </svg>
                    Kembali
                </a>

            </div>
        </div>


        {{-- =====================================================
             FORM
        ====================================================== --}}
        <form method="POST" action="{{ route('admin.users.store') }}" class="si-card">
            @csrf

            <div class="si-card-head">
                <span class="si-card-head-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="8.5" cy="7" r="4"/>
                        <line x1="20" y1="8" x2="20" y2="14"/>
                        <line x1="23" y1="11" x2="17" y2="11"/>
                    </svg>
                </span>
                <div>
                    <h2 class="si-card-title">Data Pengguna</h2>
                    <p class="si-card-sub">Lengkapi informasi akun pengguna</p>
                </div>
            </div>

            <div class="si-card-body">

                {{-- Info box --}}
                <div class="si-info">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="16" x2="12" y2="12"/>
                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                    </svg>
                    <span>
                        Pastikan NIP, email, dan role sudah benar. Password akan digunakan pengguna untuk login pertama kali.
                    </span>
                </div>

                {{-- =====================================================
                     SECTION: IDENTITAS
                ====================================================== --}}
                <h3 class="si-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    Identitas Pengguna
                </h3>

                <div class="si-form-grid">

                    {{-- Nama Lengkap --}}
                    <div class="si-field si-col-span-2">
                        <label for="name" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            Nama Lengkap
                            <span class="req">*</span>
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            placeholder="Contoh: Budi Santoso"
                            class="si-input @error('name') has-error @enderror"
                        >
                        @error('name')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- NIP --}}
                    <div class="si-field">
                        <label for="nip" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                            </svg>
                            NIP
                            <span class="req">*</span>
                        </label>
                        <input
                            id="nip"
                            type="text"
                            name="nip"
                            value="{{ old('nip') }}"
                            maxlength="18"
                            minlength="18"
                            inputmode="numeric"
                            pattern="[0-9]{18}"
                            placeholder="Masukkan 18 digit NIP"
                            class="si-input @error('nip') has-error @enderror"
                        >
                        @error('nip')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="si-field">
                        <label for="email" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2"/>
                                <path d="M22 6l-10 7L2 6"/>
                            </svg>
                            Email
                            <span class="req">*</span>
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            placeholder="nama@contoh.com"
                            class="si-input @error('email') has-error @enderror"
                        >
                        @error('email')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- No. HP --}}
                    <div class="si-field">
                        <label for="no_hp" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            No. HP
                            <span class="opt">(opsional)</span>
                        </label>
                        <input
                            id="no_hp"
                            type="text"
                            name="no_hp"
                            value="{{ old('no_hp') }}"
                            placeholder="Contoh: 081234567890"
                            class="si-input @error('no_hp') has-error @enderror"
                        >
                        @error('no_hp')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                </div>

                {{-- =====================================================
                     SECTION: KEPEGAWAIAN
                ====================================================== --}}
                <h3 class="si-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"/>
                        <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                        <path d="M9 7h1"/><path d="M14 7h1"/>
                        <path d="M9 11h1"/><path d="M14 11h1"/>
                    </svg>
                    Data Kepegawaian
                </h3>

                <div class="si-form-grid">

                    {{-- Unit --}}
                    <div class="si-field">
                        <label for="unit_id" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 21h18"/>
                                <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                            </svg>
                            Unit Kerja
                            <span class="req">*</span>
                        </label>

                        <select
                            id="unit_id"
                            name="unit_id"
                            required
                            class="si-select @error('unit_id') has-error @enderror"
                        >
                            <option value="">-- Pilih Unit --</option>

                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>
                                    {{ $unit->name }}{{ $unit->description ? ' — ' . $unit->description : '' }}
                                </option>
                            @endforeach
                        </select>

                        @error('unit_id')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Jabatan --}}
                    <div class="si-field">
                        <label for="jabatan" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 7h-9"/>
                                <path d="M14 17H5"/>
                                <circle cx="17" cy="17" r="3"/>
                                <circle cx="7" cy="7" r="3"/>
                            </svg>
                            Jabatan
                            <span class="req">*</span>
                        </label>

                        <input
                            id="jabatan"
                            type="text"
                            name="jabatan"
                            value="{{ old('jabatan') }}"
                            required
                            placeholder="Contoh: Staf IT"
                            class="si-input @error('jabatan') has-error @enderror"
                        >

                        @error('jabatan')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Role --}}
                    <div class="si-field si-col-span-2">
                        <label for="role_id" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                            Role / Hak Akses
                            <span class="req">*</span>
                        </label>

                        <select
                            id="role_id"
                            name="role_id"
                            required
                            class="si-select @error('role_id') has-error @enderror"
                        >
                            <option value="">-- Pilih Role --</option>

                            @foreach ($roles as $role)
                                <option
                                    value="{{ $role->id }}"
                                    @selected(old('role_id') == $role->id)
                                >
                                    {{ ucfirst($role->name) }}
                                </option>
                            @endforeach
                        </select>

                        <p class="si-hint">
                            <strong>Pegawai</strong>: dapat membuat tiket. <strong>Petugas</strong>: dapat menangani tiket.
                        </p>

                        @error('role_id')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                </div>

                {{-- =====================================================
                     SECTION: KEAMANAN
                ====================================================== --}}
                <h3 class="si-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Keamanan Akun
                </h3>

                <div class="si-form-grid">

                    {{-- Password --}}
                    <div class="si-field si-col-span-2">
                        <label for="password" class="si-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            Password
                            <span class="req">*</span>
                        </label>

                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="new-password"
                            placeholder="Masukkan password minimal 8 karakter"
                            class="si-input @error('password') has-error @enderror"
                        >

                        <p class="si-hint">
                            Minimal 8 karakter. Gunakan kombinasi huruf dan angka untuk keamanan.
                        </p>

                        @error('password')
                            <p class="si-error">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                </div>

            </div>

            {{-- Actions --}}
            <div class="si-actions">

                <a href="{{ route('admin.users.index') }}" class="si-btn is-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"/>
                        <polyline points="12 19 5 12 12 5"/>
                    </svg>
                    Batal
                </a>

                <button type="submit" class="si-btn is-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    Simpan Pengguna
                </button>

            </div>

        </form>

    </div>

</x-layouts::app>