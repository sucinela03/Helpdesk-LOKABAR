<x-layouts::auth :title="__('LOKABAR - Login')">

<div class="si-auth-wrapper">

    <style>
        :root {
            --sihelp-green: #298c37;
            --sihelp-green-dark: #1f6f2b;
            --sihelp-green-darker: #175623;
            --sihelp-green-light: #eef8f0;

            --ink-900: #0b1220;
            --ink-700: #1f2937;
            --ink-600: #374151;
            --ink-500: #4b5563;
            --ink-400: #6b7280;
            --ink-300: #9ca3af;
            --ink-200: #e5e7eb;
            --ink-100: #f3f4f6;

            --radius-md: 12px;
            --radius-xl: 22px;

            --ease: cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* ============================================
           RESET & WRAPPER
           Force full-width, override parent layout
        ============================================ */

        .si-auth-wrapper {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh; /* fix iOS address bar */
            overflow-y: auto;
            overflow-x: hidden;
            background: #ffffff;
            z-index: 1;
            -webkit-overflow-scrolling: touch;
        }

        .si-auth-wrapper *,
        .si-auth-wrapper *::before,
        .si-auth-wrapper *::after {
            box-sizing: border-box;
        }

        .si-auth-grid {
            display: grid;
            grid-template-columns: 1fr;
            min-height: 100vh;
            min-height: 100dvh;
            width: 100%;
        }

        @media (min-width: 1024px) {
            .si-auth-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* ============================================
           LEFT PANEL
        ============================================ */

        .si-auth-left {
            position: relative;
            display: none;
            overflow: hidden;
            background:
                radial-gradient(circle at 15% 15%, rgba(255, 255, 255, 0.14), transparent 42%),
                radial-gradient(circle at 85% 85%, rgba(0, 0, 0, 0.16), transparent 45%),
                linear-gradient(145deg, #175623 0%, #298c37 48%, #3da34a 100%);
        }

        @media (min-width: 1024px) {
            .si-auth-left {
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                min-height: 100vh;
                min-height: 100dvh;
            }
        }

        .si-auth-left::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
            background-size: 44px 44px;
            mask-image: radial-gradient(ellipse at center, black 25%, transparent 78%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 25%, transparent 78%);
            pointer-events: none;
        }

        .si-blob {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            animation: si-float 14s ease-in-out infinite;
        }

        .si-blob-1 {
            top: -8rem;
            right: -8rem;
            width: 24rem;
            height: 24rem;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.18), transparent 70%);
        }

        .si-blob-2 {
            bottom: -10rem;
            left: -8rem;
            width: 32rem;
            height: 32rem;
            background: radial-gradient(circle, rgba(0, 0, 0, 0.22), transparent 70%);
            animation-delay: -7s;
        }

        @keyframes si-float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%      { transform: translate(14px, -18px) scale(1.03); }
        }

        /* Left panel content */

        .si-left-content {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 40px;
        }

        /* Brand */

        .si-brand-link {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            text-decoration: none;
        }

        .si-brand-logo-box {
            flex-shrink: 0;
            width: 72px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            border-radius: 18px;
            padding: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: transform 0.4s var(--ease);
        }

        .si-brand-link:hover .si-brand-logo-box {
            transform: rotate(-4deg) scale(1.05);
        }

        .si-brand-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .si-brand-text {
            color: white;
        }

        .si-brand-text h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .si-brand-text p {
            margin: 4px 0 0;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.2;
        }

        /* Middle content */

        .si-left-middle {
            max-width: 520px;
            padding: 30px 0;
        }

        .si-left-badge {
            position: relative;
            display: inline-flex;
            align-items: center;
            padding: 8px 16px 8px 36px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            font-size: 13px;
            font-weight: 600;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .si-left-badge::before {
            content: "";
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #a7f3c0;
            box-shadow: 0 0 0 0 rgba(167, 243, 192, 0.7);
            animation: si-badge-pulse 2.2s ease-out infinite;
        }

        @keyframes si-badge-pulse {
            0%   { box-shadow: 0 0 0 0 rgba(167, 243, 192, 0.7); }
            100% { box-shadow: 0 0 0 12px rgba(167, 243, 192, 0); }
        }

        .si-left-title {
            margin: 24px 0 0;
            font-size: clamp(28px, 3vw, 40px);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -1px;
            color: white;
        }

        .si-left-desc {
            margin: 20px 0 0;
            font-size: 15px;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.85);
            max-width: 480px;
        }

        .si-feature-list {
            margin-top: 32px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .si-feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            font-size: 14px;
            font-weight: 500;
            transition: transform 0.3s var(--ease);
        }

        .si-feature-item:hover {
            transform: translateX(6px);
        }

        .si-feature-check {
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: all 0.3s var(--ease);
        }

        .si-feature-item:hover .si-feature-check {
            background: rgba(255, 255, 255, 0.25);
            transform: scale(1.08);
        }

        .si-feature-check svg {
            width: 16px;
            height: 16px;
            color: white;
        }

        /* Bottom bar */

        .si-left-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
        }

        .si-left-bottom a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: rgba(255, 255, 255, 0.75);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s var(--ease);
        }

        .si-left-bottom a:hover {
            color: white;
        }

        .si-left-bottom a svg {
            width: 14px;
            height: 14px;
        }

        /* ============================================
           RIGHT PANEL
        ============================================ */

        .si-auth-right {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 32px 20px;
            background: linear-gradient(180deg, #fafafa 0%, #ffffff 100%);
        }

        @media (min-width: 640px) {
            .si-auth-right {
                padding: 40px 24px;
            }
        }

        .si-auth-right-inner {
            width: 100%;
            max-width: 420px;
        }

        /* Back button (desktop) */

        .si-back-btn {
            position: absolute;
            top: 24px;
            right: 24px;
            display: none;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink-500);
            background: white;
            border: 1px solid var(--ink-200);
            text-decoration: none;
            transition: all 0.2s var(--ease);
        }

        @media (min-width: 1024px) {
            .si-back-btn {
                display: inline-flex;
            }
        }

        .si-back-btn:hover {
            color: var(--sihelp-green);
            border-color: rgba(41, 140, 55, 0.35);
            transform: translateX(-2px);
        }

        .si-back-btn svg {
            width: 14px;
            height: 14px;
        }

        /* Mobile logo */

        .si-mobile-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        @media (min-width: 1024px) {
            .si-mobile-logo {
                display: none;
            }
        }

        .si-mobile-logo-box {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border-radius: 14px;
            padding: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            border: 1px solid var(--ink-200);
        }

        .si-mobile-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .si-mobile-logo-text h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -0.3px;
        }

        .si-mobile-logo-text p {
            margin: 2px 0 0;
            font-size: 13px;
            color: var(--ink-400);
        }

        /* Card */

        .si-auth-card {
            background: white;
            border-radius: var(--radius-xl);
            padding: 36px;
            border: 1px solid var(--ink-200);
            box-shadow:
                0 1px 3px rgba(11, 18, 32, 0.04),
                0 20px 50px -16px rgba(11, 18, 32, 0.10);
            transition: box-shadow 0.3s var(--ease);
        }

        @media (max-width: 640px) {
            .si-auth-card {
                padding: 26px 20px;
                border-radius: 18px;
            }
        }

        .si-auth-card:hover {
            box-shadow:
                0 1px 3px rgba(11, 18, 32, 0.04),
                0 24px 60px -14px rgba(11, 18, 32, 0.14);
        }

        .si-auth-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: linear-gradient(145deg, #298c37, #1f6f2b);
            box-shadow: 0 8px 20px rgba(41, 140, 55, 0.25);
            margin-bottom: 20px;
            transition: transform 0.4s var(--ease);
        }

        .si-auth-card:hover .si-auth-icon {
            transform: scale(1.05) rotate(-4deg);
        }

        .si-auth-icon svg {
            width: 22px;
            height: 22px;
            color: white;
        }

        .si-auth-title {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -0.5px;
            line-height: 1.2;
        }

        .si-auth-subtitle {
            margin: 8px 0 0;
            font-size: 14px;
            line-height: 1.6;
            color: var(--ink-400);
        }

        .si-auth-header {
            margin-bottom: 24px;
        }

        /* ============================================
           FLUX OVERRIDE
           Input, label, placeholder, autofill
        ============================================ */

        /* Field wrapper */

        .si-auth-card [data-flux-field] {
            --flux-input-radius: 12px;
        }

        /* Input — teks gelap, radius 12px, focus ring hijau */

        .si-auth-card input[type="email"],
        .si-auth-card input[type="password"],
        .si-auth-card input[type="text"] {
            border-radius: 12px;
            border-color: var(--ink-200);
            color: var(--ink-900) !important;
            font-weight: 500 !important;
            -webkit-text-fill-color: var(--ink-900) !important;
            transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease);
        }

        .si-auth-card input[type="email"]:focus,
        .si-auth-card input[type="password"]:focus,
        .si-auth-card input[type="text"]:focus {
            border-color: var(--sihelp-green);
            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.15);
            outline: none;
        }

        /* Placeholder — abu medium, override semua varian */

        .si-auth-wrapper input::placeholder,
        .si-auth-card input::placeholder,
        .si-auth-card input[type="email"]::placeholder,
        .si-auth-card input[type="password"]::placeholder,
        .si-auth-card input[type="text"]::placeholder,
        .si-auth-card [data-flux-field] input::placeholder,
        input[name="email"]::placeholder,
        input[name="password"]::placeholder {
            color: var(--ink-400) !important;
            -webkit-text-fill-color: var(--ink-400) !important;
            opacity: 1 !important;
        }

        /* Autofill fix — Chrome / Safari */

        .si-auth-card input:-webkit-autofill,
        .si-auth-card input:-webkit-autofill:hover,
        .si-auth-card input:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--ink-900) !important;
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            box-shadow: 0 0 0 1000px #ffffff inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* Label — tegas */

        .si-auth-card label,
        .si-auth-card [data-flux-label] {
            color: var(--ink-700) !important;
            font-weight: 600 !important;
        }

        /* Checkbox — accent hijau */

        .si-auth-card input[type="checkbox"] {
            accent-color: var(--sihelp-green);
        }

        /* ============================================
           LOGIN BUTTON
        ============================================ */

        .si-btn-login {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 13px 20px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #298c37 0%, #1f6f2b 100%);
            color: white;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            letter-spacing: 0.2px;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(41, 140, 55, 0.22);
            transition: all 0.25s var(--ease);
        }

        .si-btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(41, 140, 55, 0.3);
            filter: brightness(1.05);
        }

        .si-btn-login:active {
            transform: translateY(0);
        }

        .si-btn-login:focus-visible {
            outline: none;
            box-shadow:
                0 8px 20px rgba(41, 140, 55, 0.22),
                0 0 0 3px rgba(41, 140, 55, 0.35);
        }

        .si-btn-login svg {
            width: 16px;
            height: 16px;
            transition: transform 0.25s var(--ease);
        }

        .si-btn-login:hover svg {
            transform: translateX(3px);
        }

        /* Links */

        .si-link {
            color: var(--sihelp-green);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s var(--ease);
        }

        .si-link:hover {
            color: var(--sihelp-green-dark);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        /* Footer */

        .si-auth-footer {
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: var(--ink-300);
        }

        .si-auth-register {
            margin-top: 24px;
            padding-top: 22px;
            border-top: 1px solid var(--ink-100);
            text-align: center;
            font-size: 14px;
            color: var(--ink-400);
        }

        .si-auth-register a {
            margin-left: 4px;
        }

        /* Animations */

        .si-fade-up {
            animation: si-fade-up 0.7s var(--ease) both;
        }

        .si-fade-up[data-delay="1"] { animation-delay: 0.1s; }
        .si-fade-up[data-delay="2"] { animation-delay: 0.2s; }
        .si-fade-up[data-delay="3"] { animation-delay: 0.3s; }
        .si-fade-up[data-delay="4"] { animation-delay: 0.4s; }
        .si-fade-up[data-delay="5"] { animation-delay: 0.5s; }
        .si-fade-up[data-delay="6"] { animation-delay: 0.6s; }
        .si-fade-up[data-delay="7"] { animation-delay: 0.7s; }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-blob,
            .si-left-badge::before,
            .si-fade-up {
                animation: none !important;
            }
            .si-fade-up {
                opacity: 1 !important;
                transform: none !important;
            }
        }
    </style>


    <div class="si-auth-grid">

        {{-- =====================================================
             LEFT PANEL (Desktop only)
        ====================================================== --}}
        <div class="si-auth-left">

            <div class="si-blob si-blob-1"></div>
            <div class="si-blob si-blob-2"></div>

            <div class="si-left-content">

                {{-- Top: Brand --}}
                <div class="si-fade-up">
                    <a href="{{ route('home') }}" class="si-brand-link">
                        <div class="si-brand-logo-box">
                            <img
                                src="{{ asset('images/logo-kejati.png') }}"
                                alt="Logo Kejaksaan"
                            >
                        </div>
                        <div class="si-brand-text">
                            <h1>LOKABAR</h1>
                            <p>Layanan Operasional Kejaksaan Tinggi Jawa Barat</p>
                        </div>
                    </a>
                </div>


                {{-- Middle: Content --}}
                <div class="si-left-middle">

                    <span class="si-left-badge si-fade-up" data-delay="1">
                        Layanan Helpdesk Terintegrasi
                    </span>

                    <h2 class="si-left-title si-fade-up" data-delay="2">
                        Sampaikan kebutuhan layanan IT dengan mudah dan terstruktur.
                    </h2>

                    <p class="si-left-desc si-fade-up" data-delay="3">
                        LOKABAR membantu pegawai menyampaikan kendala, kebutuhan,
                        dan permintaan layanan teknologi informasi secara cepat,
                        terstruktur, dan terdokumentasi.
                    </p>

                    <div class="si-feature-list">

                        {{-- Fitur 1 --}}
                        <div class="si-feature-item si-fade-up" data-delay="4">
                            <span class="si-feature-check">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="3"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span>Pengajuan dan pengelolaan tiket helpdesk</span>
                        </div>

                        {{-- Fitur 2 --}}
                        <div class="si-feature-item si-fade-up" data-delay="5">
                            <span class="si-feature-check">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="3"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span>Knowledge Base dan panduan layanan IT</span>
                        </div>

                        {{-- Fitur 3 --}}
                        <div class="si-feature-item si-fade-up" data-delay="6">
                            <span class="si-feature-check">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="3"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span>Monitoring dan penanganan layanan secara terstruktur</span>
                        </div>

                        {{-- Fitur 4 --}}
                        <div class="si-feature-item si-fade-up" data-delay="7">
                            <span class="si-feature-check">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="3"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span>Laporan dan statistik layanan helpdesk</span>
                        </div>

                    </div>

                </div>

                {{-- Bottom: Footer --}}
                <div class="si-left-bottom">
                    <span>LOKABAR &bull; Layanan Helpdesk</span>
                    <a href="{{ route('home') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="19" y1="12" x2="5" y2="12"/>
                            <polyline points="12 19 5 12 12 5"/>
                        </svg>
                        Kembali
                    </a>
                </div>

            </div>

        </div>


        {{-- =====================================================
             RIGHT PANEL
        ====================================================== --}}
        <div class="si-auth-right">

            {{-- Back button (desktop) --}}
            <a href="{{ route('home') }}" class="si-back-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Beranda
            </a>


            <div class="si-auth-right-inner">

                {{-- Mobile logo --}}
                <div class="si-mobile-logo si-fade-up">
                    <div class="si-mobile-logo-box">
                        <img
                            src="{{ asset('images/logo-kejati.png') }}"
                            alt="Logo Kejaksaan"
                        >
                    </div>
                    <div class="si-mobile-logo-text">
                        <h1>LOKABAR</h1>
                        <p>Layanan Operasional Kejati Jabar</p>
                    </div>
                </div>


                {{-- Card --}}
                <div class="si-auth-card si-fade-up" data-delay="1">

                    <div class="si-auth-header">

                        <div class="si-auth-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                                <path d="M2 17l10 5 10-5"/>
                                <path d="M2 12l10 5 10-5"/>
                            </svg>
                        </div>

                        <h2 class="si-auth-title">
                            Selamat Datang Kembali
                        </h2>

                        <p class="si-auth-subtitle">
                            Masuk ke akun LOKABAR Anda untuk melanjutkan.
                        </p>

                    </div>


                    {{-- Session Status --}}
                    <x-auth-session-status
                        class="mb-5"
                        :status="session('status')"
                    />

                    {{-- Login Form --}}
                    <form
                        method="POST"
                        action="{{ route('login.store') }}"
                        class="space-y-5"
                        aria-label="Formulir Login LOKABAR"
                    >
                        @csrf

                        <div>
                            <flux:input
                                name="email"
                                :label="__('Email')"
                                :value="old('email')"
                                type="email"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="nama@gmail.com"
                                class="w-full"
                            />
                        </div>

                        <div>
                            <flux:input
                                name="password"
                                :label="__('Password')"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                                viewable
                                class="w-full"
                            />
                        </div>

                        <div>
                            <flux:checkbox
                                name="remember"
                                label="Ingat saya"
                                :checked="old('remember')"
                            />
                        </div>

                        <button type="submit" class="si-btn-login">
                            Masuk
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </button>

                    </form>


                    @if (Route::has('register'))
                        <div class="si-auth-register">
                            <span>Belum punya akun?</span>
                            <a href="{{ route('register') }}" wire:navigate class="si-link">
                                Daftar sekarang
                            </a>
                        </div>
                    @endif

                </div>


                {{-- Footer --}}
                <p class="si-auth-footer si-fade-up" data-delay="2">
                    &copy; {{ date('Y') }} LOKABAR. Layanan Helpdesk.
                </p>

            </div>

        </div>

    </div>

</div>

</x-layouts::auth>