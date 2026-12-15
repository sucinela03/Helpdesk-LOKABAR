@php
    use App\Models\KnowledgeArticle;
    use App\Models\Ticket;

    $articles = KnowledgeArticle::query()
        ->where('is_active', true)
        ->latest()
        ->take(3)
        ->get();

    $totalTiket = Ticket::count();
    $totalSelesai = Ticket::whereIn('status', ['selesai', 'ditutup'])->count();
    $totalArtikel = KnowledgeArticle::where('is_active', true)->count();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>LOKABAR - Layanan Operasional Kejati Jabar</title>

    <meta
        name="description"
        content="LOKABAR - Layanan Helpdesk terintegrasi untuk menyampaikan kendala dan mendapatkan panduan layanan TI."
    >

    {{-- =========================================================
         FAVICON LOKABAR
    ========================================================== --}}

    <link
        rel="icon"
        href="{{ asset('images/logo-kejati.png') }}"
        type="image/png"
    >

    <link
        rel="apple-touch-icon"
        href="{{ asset('images/logo-kejati.png') }}"
    >

    {{-- =========================================================
         ASSETS
    ========================================================== --}}

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link
        rel="preconnect"
        href="https://fonts.bunny.net"
    >

    <link
        href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900"
        rel="stylesheet"
    >

    <style>

        :root {
            --green: #298c37;
            --green-dark: #1f6f2b;
            --green-darker: #175623;
            --green-light: #eef8f0;
            --green-glow: rgba(41, 140, 55, 0.18);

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

            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 22px;

            --shadow-xs: 0 1px 2px rgba(11, 18, 32, 0.05);
            --shadow-sm: 0 4px 12px rgba(11, 18, 32, 0.05);
            --shadow-md: 0 10px 30px rgba(11, 18, 32, 0.08);
            --shadow-lg: 0 20px 50px rgba(11, 18, 32, 0.12);
            --shadow-xl: 0 30px 80px rgba(11, 18, 32, 0.15);

            --ease: cubic-bezier(0.22, 1, 0.36, 1);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            background: #ffffff;
            color: var(--ink-800);
            font-family:
                "Inter",
                ui-sans-serif,
                system-ui,
                -apple-system,
                BlinkMacSystemFont,
                "Segoe UI",
                sans-serif;
            font-size: 15px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        img {
            display: block;
            max-width: 100%;
        }

        ::selection {
            background: var(--green);
            color: white;
        }

        /* ================================
           HEADER
        ================================= */

        .si-header {
            position: sticky;
            top: 0;
            z-index: 100;
            width: 100%;
            background: rgba(255, 255, 255, 0.85);
            border-bottom: 1px solid var(--ink-200);
            backdrop-filter: saturate(180%) blur(14px);
            -webkit-backdrop-filter: saturate(180%) blur(14px);
            transition: box-shadow 0.3s var(--ease);
        }

        .si-header.is-scrolled {
            box-shadow: var(--shadow-sm);
        }

        .si-header-inner {
            width: min(1180px, calc(100% - 40px));
            height: 68px;
            margin: 0 auto;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
        }

        .si-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .si-logo-box {
            width: 46px;
            height: 46px;
            flex-shrink: 0;

            display: flex;
            align-items: center;
            justify-content: center;

            overflow: hidden;
            background: #ffffff;
            border-radius: var(--radius-md);
            transition: transform 0.4s var(--ease);
        }

        .si-brand:hover .si-logo-box {
            transform: rotate(-4deg) scale(1.05);
        }

        .si-logo {
            width: 42px;
            height: 42px;
            object-fit: contain;
        }

        .si-brand-name {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }

        .si-brand-title {
            font-size: 17px;
            font-weight: 800;
            color: var(--green);
            letter-spacing: -0.3px;
        }

        .si-brand-subtitle {
            margin-top: 2px;
            font-size: 10.5px;
            color: var(--ink-400);
            letter-spacing: 0.2px;
        }

        .si-nav {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .si-nav-login {
            padding: 9px 16px;
            border-radius: var(--radius-sm);

            font-size: 14px;
            font-weight: 600;

            color: var(--ink-600);

            transition: all 0.2s var(--ease);
        }

        .si-nav-login:hover {
            background: var(--ink-100);
            color: var(--green);
        }

        .si-nav-register {
            display: inline-flex;
            align-items: center;
            gap: 6px;

            padding: 9px 18px;
            border-radius: var(--radius-sm);

            background: var(--green);
            color: white;

            font-size: 14px;
            font-weight: 700;

            box-shadow: 0 4px 12px var(--green-glow);

            transition: all 0.2s var(--ease);
        }

        .si-nav-register:hover {
            background: var(--green-dark);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px var(--green-glow);
        }


        /* ================================
           HERO
        ================================= */

        .si-hero {
            position: relative;
            overflow: hidden;

            background:
                radial-gradient(
                    ellipse at top,
                    rgba(41, 140, 55, 0.1) 0%,
                    transparent 55%
                ),
                linear-gradient(
                    180deg,
                    #f6fbf7 0%,
                    #ffffff 100%
                );
        }

        .si-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(41, 140, 55, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(41, 140, 55, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 75%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 30%, transparent 75%);
            pointer-events: none;
        }

        .si-hero-decoration-left,
        .si-hero-decoration-right {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            animation: si-float 12s ease-in-out infinite;
        }

        .si-hero-decoration-left {
            width: 380px;
            height: 380px;
            left: -160px;
            top: -140px;
            background: radial-gradient(circle, rgba(41, 140, 55, 0.16), transparent 70%);
        }

        .si-hero-decoration-right {
            width: 440px;
            height: 440px;
            right: -180px;
            bottom: -200px;
            background: radial-gradient(circle, rgba(41, 140, 55, 0.14), transparent 70%);
            animation-delay: -6s;
        }

        @keyframes si-float {
            0%, 100% {
                transform: translateY(0) translateX(0);
            }

            50% {
                transform: translateY(-20px) translateX(10px);
            }
        }

        .si-hero-inner {
            position: relative;
            z-index: 2;

            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;

            padding: 56px 0 64px;

            display: grid;
            grid-template-columns: 1fr;
            gap: 48px;
            align-items: center;
        }

        @media (min-width: 1024px) {
            .si-hero-inner {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                gap: 60px;
            }
        }

        /* Hero Left */

        .si-hero-content {
            text-align: center;
        }

        @media (min-width: 1024px) {
            .si-hero-content {
                text-align: left;
            }
        }

        .si-badge {
            display: inline-flex;
            align-items: center;
            gap: 9px;

            padding: 7px 14px;

            border: 1px solid rgba(41, 140, 55, 0.22);
            border-radius: 999px;

            background: rgba(255, 255, 255, 0.95);

            color: var(--green);

            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 0.1px;

            box-shadow: var(--shadow-xs);

            animation: si-fade-up 0.7s var(--ease) both;
        }

        .si-badge-dot {
            position: relative;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--green);
        }

        .si-badge-dot::after {
            content: "";
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: var(--green);
            opacity: 0.25;
            animation: si-pulse 2s ease-out infinite;
        }

        @keyframes si-pulse {
            0% {
                transform: scale(0.6);
                opacity: 0.5;
            }

            100% {
                transform: scale(2.2);
                opacity: 0;
            }
        }

        .si-hero-title {
            margin: 22px 0 0;

            font-size: clamp(34px, 5vw, 56px);
            line-height: 1.05;

            font-weight: 800;
            letter-spacing: -1.8px;

            color: var(--ink-900);

            animation: si-fade-up 0.8s var(--ease) 0.1s both;
        }

        .si-hero-title span {
            position: relative;
            display: inline-block;
            color: var(--green);
        }

        .si-hero-title span::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -4px;
            height: 8px;
            background: rgba(41, 140, 55, 0.15);
            border-radius: 4px;
            z-index: -1;
        }

        .si-hero-description {
            max-width: 560px;
            margin: 20px auto 0;

            font-size: 16px;
            line-height: 1.65;

            color: var(--ink-500);

            animation: si-fade-up 0.8s var(--ease) 0.2s both;
        }

        @media (min-width: 1024px) {
            .si-hero-description {
                margin: 20px 0 0;
            }
        }

        .si-hero-actions {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;

            gap: 12px;

            margin-top: 30px;

            animation: si-fade-up 0.8s var(--ease) 0.3s both;
        }

        @media (min-width: 1024px) {
            .si-hero-actions {
                justify-content: flex-start;
            }
        }

        .si-btn-primary,
        .si-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;

            min-height: 46px;
            padding: 0 22px;

            border-radius: var(--radius-md);

            font-size: 14px;
            font-weight: 700;

            cursor: pointer;
            border: none;
            white-space: nowrap;

            transition: all 0.25s var(--ease);
        }

        .si-btn-primary {
            background: var(--green);
            color: white;
            box-shadow: 0 8px 22px var(--green-glow);
        }

        .si-btn-primary:hover {
            background: var(--green-dark);
            transform: translateY(-2px);
            box-shadow: 0 14px 30px var(--green-glow);
        }

        .si-btn-primary:active {
            transform: translateY(0);
        }

        .si-btn-secondary {
            background: white;
            color: var(--ink-600);
            border: 1px solid var(--ink-200);
            box-shadow: var(--shadow-xs);
        }

        .si-btn-secondary:hover {
            border-color: rgba(41, 140, 55, 0.35);
            color: var(--green);
            background: #fbfdfb;
            transform: translateY(-2px);
        }

        /* Hero mini stats */

        .si-hero-stats {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 28px;

            margin-top: 32px;

            animation: si-fade-up 0.8s var(--ease) 0.4s both;
        }

        @media (min-width: 1024px) {
            .si-hero-stats {
                justify-content: flex-start;
                gap: 36px;
            }
        }

        .si-hero-stat {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .si-hero-stat-value {
            font-size: 26px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -1px;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .si-hero-stat-label {
            font-size: 12px;
            color: var(--ink-400);
            font-weight: 600;
        }

        /* Hero Right — Mockup */

        .si-hero-mockup {
            position: relative;
            display: none;

            animation: si-fade-up 0.9s var(--ease) 0.3s both;
        }

        @media (min-width: 1024px) {
            .si-hero-mockup {
                display: block;
            }
        }

        .si-mockup-window {
            position: relative;
            border-radius: var(--radius-xl);
            background: white;
            border: 1px solid var(--ink-200);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            transform: perspective(1200px) rotateY(-6deg) rotateX(3deg);
            transition: transform 0.6s var(--ease);
        }

        .si-mockup-window:hover {
            transform: perspective(1200px) rotateY(-3deg) rotateX(1deg) translateY(-4px);
        }

        .si-mockup-topbar {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            background: var(--ink-50);
            border-bottom: 1px solid var(--ink-200);
        }

        .si-mockup-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .si-mockup-dot.red {
            background: #ef4444;
        }

        .si-mockup-dot.yellow {
            background: #f59e0b;
        }

        .si-mockup-dot.green {
            background: #10b981;
        }

        .si-mockup-url {
            flex: 1;
            margin-left: 8px;
            padding: 5px 12px;
            border-radius: 6px;
            background: white;
            border: 1px solid var(--ink-200);
            font-size: 11px;
            color: var(--ink-400);
            font-weight: 600;
            text-align: center;
        }

        .si-mockup-body {
            padding: 20px;
            background: linear-gradient(180deg, #ffffff 0%, #fafbfa 100%);
        }

        /* Mockup Header */

        .si-mock-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .si-mock-title {
            font-size: 14px;
            font-weight: 800;
            color: var(--ink-900);
        }

        .si-mock-badge {
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--green-light);
            color: var(--green);
            font-size: 10px;
            font-weight: 800;
        }

        /* Mockup Stats */

        .si-mock-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }

        .si-mock-stat {
            padding: 10px;
            border-radius: 10px;
            background: white;
            border: 1px solid var(--ink-200);
            position: relative;
            overflow: hidden;
        }

        .si-mock-stat::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--green);
        }

        .si-mock-stat-label {
            font-size: 9px;
            font-weight: 700;
            color: var(--ink-400);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .si-mock-stat-value {
            margin-top: 4px;
            font-size: 18px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -0.5px;
            line-height: 1;
        }

        /* Mockup Chart */

        .si-mock-chart {
            padding: 12px;
            border-radius: 10px;
            background: white;
            border: 1px solid var(--ink-200);
            margin-bottom: 14px;
        }

        .si-mock-chart-title {
            font-size: 10px;
            font-weight: 800;
            color: var(--ink-700);
            margin-bottom: 10px;
        }

        .si-mock-chart-bars {
            display: flex;
            align-items: flex-end;
            gap: 4px;
            height: 48px;
        }

        .si-mock-bar {
            flex: 1;
            background: linear-gradient(
                180deg,
                var(--green) 0%,
                var(--green-dark) 100%
            );
            border-radius: 3px 3px 0 0;
            opacity: 0.85;
            transition: opacity 0.3s var(--ease);
        }

        .si-mock-chart:hover .si-mock-bar {
            opacity: 1;
        }

        /* Mockup List */

        .si-mock-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .si-mock-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 10px;
            border-radius: 8px;
            background: white;
            border: 1px solid var(--ink-100);
            font-size: 11px;
        }

        .si-mock-item-title {
            color: var(--ink-700);
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-mock-item-badge {
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
        }

        .si-mock-item-badge.green {
            background: #ecfdf5;
            color: #059669;
        }

        .si-mock-item-badge.amber {
            background: #fffbeb;
            color: #d97706;
        }

        .si-mock-item-badge.blue {
            background: #eff6ff;
            color: #2563eb;
        }

        /* Floating cards */

        .si-float-card {
            position: absolute;
            padding: 12px 16px;
            border-radius: 14px;
            background: white;
            border: 1px solid var(--ink-200);
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: si-float-bob 5s ease-in-out infinite;
        }

        @keyframes si-float-bob {
            0%, 100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .si-float-card-top {
            top: -20px;
            right: -30px;
            animation-delay: -2s;
        }

        .si-float-card-bottom {
            bottom: -20px;
            left: -30px;
            animation-delay: -4s;
        }

        .si-float-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: var(--green-light);
            color: var(--green);
            flex-shrink: 0;
        }

        .si-float-icon svg {
            width: 18px;
            height: 18px;
        }

        .si-float-text {
            font-size: 12px;
            font-weight: 800;
            color: var(--ink-900);
            line-height: 1.2;
        }

        .si-float-text small {
            display: block;
            font-size: 10px;
            font-weight: 600;
            color: var(--ink-400);
            margin-top: 2px;
        }

        @keyframes si-fade-up {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }


        /* ================================
           FEATURES
        ================================= */

        .si-features {
            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;

            padding: 56px 0;
        }

        .si-feature-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .si-feature {
            position: relative;
            padding: 24px;

            border: 1px solid var(--ink-200);
            border-radius: var(--radius-xl);

            background: white;

            box-shadow: var(--shadow-xs);

            overflow: hidden;

            transition: all 0.3s var(--ease);
        }

        .si-feature::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(
                90deg,
                var(--green),
                transparent
            );
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s var(--ease);
        }

        .si-feature:hover {
            transform: translateY(-6px);
            border-color: rgba(41, 140, 55, 0.25);
            box-shadow: var(--shadow-md);
        }

        .si-feature:hover::before {
            transform: scaleX(1);
        }

        .si-feature-icon {
            width: 44px;
            height: 44px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: var(--radius-md);

            background: var(--green-light);
            color: var(--green);

            transition: transform 0.4s var(--ease);
        }

        .si-feature-icon svg {
            width: 22px;
            height: 22px;
        }

        .si-feature:hover .si-feature-icon {
            transform: scale(1.1) rotate(-6deg);
            background: var(--green);
            color: white;
        }

        .si-feature-title {
            margin-top: 16px;
            font-size: 15.5px;
            font-weight: 750;
            color: var(--ink-900);
            letter-spacing: -0.2px;
        }

        .si-feature-text {
            margin-top: 6px;
            font-size: 13px;
            line-height: 1.65;
            color: var(--ink-400);
        }


        /* ================================
           KNOWLEDGE BASE
        ================================= */

        .si-knowledge {
            position: relative;
            background: linear-gradient(
                180deg,
                #f8fbf8 0%,
                #f4f9f5 100%
            );
            border-top: 1px solid #edf0ed;
            border-bottom: 1px solid #edf0ed;
        }

        .si-knowledge-inner {
            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;
            padding: 60px 0;
        }

        .si-section-heading {
            max-width: 680px;
            margin: 0 auto;
            text-align: center;
        }

        .si-section-label {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: white;
            border: 1px solid rgba(41, 140, 55, 0.2);

            font-size: 11px;
            font-weight: 800;

            letter-spacing: 1.2px;
            text-transform: uppercase;

            color: var(--green);
        }

        .si-section-title {
            margin: 14px 0 0;

            font-size: clamp(26px, 3.5vw, 38px);
            line-height: 1.15;

            font-weight: 800;
            letter-spacing: -0.8px;

            color: var(--ink-900);
        }

        .si-section-description {
            margin-top: 12px;

            font-size: 14.5px;
            line-height: 1.7;

            color: var(--ink-400);
        }

        .si-articles {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-top: 36px;
        }

        .si-article {
            position: relative;
            display: flex;
            flex-direction: column;

            min-height: 220px;

            padding: 22px;

            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);

            background: white;

            box-shadow: var(--shadow-xs);

            overflow: hidden;

            transition: all 0.3s var(--ease);
        }

        .si-article::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(41, 140, 55, 0.03),
                transparent 60%
            );
            opacity: 0;
            transition: opacity 0.3s var(--ease);
            pointer-events: none;
        }

        .si-article:hover {
            transform: translateY(-6px);
            border-color: rgba(41, 140, 55, 0.28);
            box-shadow: var(--shadow-md);
        }

        .si-article:hover::after {
            opacity: 1;
        }

        .si-category {
            display: inline-flex;
            align-self: flex-start;

            padding: 4px 11px;

            border-radius: 999px;

            background: var(--green-light);
            color: var(--green);

            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.3px;
            text-transform: uppercase;

            position: relative;
            z-index: 1;
        }

        .si-article-title {
            margin-top: 14px;

            font-size: 15.5px;
            line-height: 1.45;

            font-weight: 750;
            letter-spacing: -0.2px;

            color: var(--ink-900);

            position: relative;
            z-index: 1;

            transition: color 0.2s var(--ease);
        }

        .si-article:hover .si-article-title {
            color: var(--green);
        }

        .si-article-content {
            margin-top: 8px;

            font-size: 13px;
            line-height: 1.65;

            color: var(--ink-400);

            position: relative;
            z-index: 1;
        }

        .si-article-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;

            margin-top: auto;
            padding-top: 18px;

            position: relative;
            z-index: 1;
        }

        .si-article-date {
            font-size: 11px;
            color: var(--ink-300);
            font-weight: 500;
        }

        .si-read {
            display: inline-flex;
            align-items: center;
            gap: 4px;

            font-size: 12.5px;
            font-weight: 700;
            color: var(--green);
        }

        .si-read svg {
            width: 13px;
            height: 13px;
            transition: transform 0.25s var(--ease);
        }

        .si-article:hover .si-read svg {
            transform: translateX(4px);
        }

        .si-view-all {
            display: flex;
            justify-content: center;
            margin-top: 36px;
        }

        .si-empty {
            grid-column: 1 / -1;

            padding: 50px 20px;

            border: 1px dashed #cfd8cf;
            border-radius: var(--radius-lg);

            background: white;

            text-align: center;
        }

        .si-empty-icon {
            display: inline-flex;
            width: 56px;
            height: 56px;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: var(--green-light);
            color: var(--green);
            margin-bottom: 12px;
        }

        .si-empty-icon svg {
            width: 26px;
            height: 26px;
        }

        .si-empty-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-900);
        }

        .si-empty-text {
            margin-top: 4px;
            font-size: 13px;
            color: var(--ink-400);
        }


        /* ================================
           CTA
        ================================= */

        .si-cta {
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                135deg,
                #298c37 0%,
                #1f6f2b 100%
            );
        }

        .si-cta::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(
                    circle at 20% 30%,
                    rgba(255,255,255,0.12),
                    transparent 40%
                ),
                radial-gradient(
                    circle at 80% 70%,
                    rgba(255,255,255,0.08),
                    transparent 40%
                );
            pointer-events: none;
        }

        .si-cta-inner {
            position: relative;
            z-index: 1;

            width: min(850px, calc(100% - 40px));
            margin: 0 auto;

            padding: 60px 0;

            text-align: center;
        }

        .si-cta-title {
            font-size: clamp(24px, 3.2vw, 32px);
            font-weight: 800;
            letter-spacing: -0.8px;
            color: white;
        }

        .si-cta-text {
            max-width: 620px;
            margin: 12px auto 0;

            font-size: 14.5px;
            line-height: 1.7;

            color: rgba(255, 255, 255, 0.88);
        }

        .si-cta-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            margin-top: 24px;
            padding: 12px 24px;

            border-radius: var(--radius-md);

            background: white;
            color: var(--green);

            font-size: 14px;
            font-weight: 750;

            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);

            transition: all 0.25s var(--ease);
        }

        .si-cta-button:hover {
            background: #f5f7f5;
            transform: translateY(-3px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.2);
        }


        /* ================================
           FOOTER
        ================================= */

        .si-footer {
            background: white;
            border-top: 1px solid var(--ink-200);
        }

        .si-footer-inner {
            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;

            min-height: 80px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 20px;
        }

        .si-footer-brand {
            font-size: 14px;
            font-weight: 800;
            color: var(--green);
            letter-spacing: -0.2px;
        }

        .si-footer-text {
            margin-top: 3px;
            font-size: 11px;
            color: var(--ink-300);
        }

        .si-footer-copy {
            font-size: 11px;
            color: var(--ink-300);
        }


        /* ================================
           SCROLL REVEAL
        ================================= */

        .si-reveal {
            opacity: 0;
            transform: translateY(24px);
            transition:
                opacity 0.7s var(--ease),
                transform 0.7s var(--ease);
        }

        .si-reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        .si-reveal[data-delay="1"] {
            transition-delay: 0.08s;
        }

        .si-reveal[data-delay="2"] {
            transition-delay: 0.16s;
        }

        .si-reveal[data-delay="3"] {
            transition-delay: 0.24s;
        }


        /* ================================
           MOBILE
        ================================= */

        @media (max-width: 900px) {

            .si-feature-grid,
            .si-articles {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        @media (max-width: 800px) {

            .si-header-inner {
                width: min(100% - 28px, 1180px);
                height: 62px;
            }

            .si-logo-box {
                width: 40px;
                height: 40px;
            }

            .si-logo {
                width: 36px;
                height: 36px;
            }

            .si-brand-title {
                font-size: 15px;
            }

            .si-brand-subtitle {
                font-size: 9.5px;
            }

            .si-nav-login {
                padding: 7px 10px;
                font-size: 12.5px;
            }

            .si-nav-register {
                padding: 7px 12px;
                font-size: 12.5px;
            }

            .si-hero-inner {
                width: min(100% - 28px, 1180px);
                padding: 40px 0 48px;
                gap: 32px;
            }

            .si-hero-description {
                font-size: 14.5px;
            }

            .si-hero-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .si-btn-primary,
            .si-btn-secondary {
                width: 100%;
            }

            .si-hero-stats {
                gap: 20px;
            }

            .si-hero-stat-value {
                font-size: 22px;
            }

            .si-features,
            .si-knowledge-inner {
                width: min(100% - 28px, 1180px);
                padding: 44px 0;
            }

            .si-feature-grid,
            .si-articles {
                grid-template-columns: 1fr;
            }

            .si-cta-inner {
                padding: 48px 0;
            }

            .si-footer-inner {
                width: min(100% - 28px, 1180px);
                flex-direction: column;
                justify-content: center;
                text-align: center;
                padding: 22px 0;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }

            .si-reveal {
                opacity: 1;
                transform: none;
            }

        }

    </style>

</head>


<body>


{{-- ============================================================
     HEADER
============================================================= --}}

<header class="si-header" id="siHeader">

    <div class="si-header-inner">

        <a
            href="{{ route('home') }}"
            class="si-brand"
            aria-label="LOKABAR - Beranda"
        >

            <div class="si-logo-box">

                <img
                    src="{{ asset('images/logo-kejati.png') }}"
                    alt="Logo Kejaksaan Tinggi"
                    class="si-logo"
                    width="42"
                    height="42"
                >

            </div>


            <div class="si-brand-name">

                <div class="si-brand-title">
                    LOKABAR
                </div>

                <div class="si-brand-subtitle">
                    Layanan Operasional Kejati Jabar
                </div>

            </div>

        </a>


        <nav class="si-nav" aria-label="Navigasi utama">

            @auth

                <a
                    href="{{ route('dashboard') }}"
                    class="si-nav-register"
                >
                    Dashboard
                </a>

            @else

                <a
                    href="{{ route('login') }}"
                    class="si-nav-login"
                >
                    Masuk
                </a>

                <a
                    href="{{ route('register') }}"
                    class="si-nav-register"
                >
                    Daftar
                </a>

            @endauth

        </nav>

    </div>

</header>



{{-- ============================================================
     HERO
============================================================= --}}

<section class="si-hero">

    <div class="si-hero-decoration-left"></div>
    <div class="si-hero-decoration-right"></div>


    <div class="si-hero-inner">

        {{-- LEFT: Content --}}

        <div class="si-hero-content">

            <div class="si-badge">

                <span class="si-badge-dot"></span>

                Layanan Helpdesk

            </div>


            <h1 class="si-hero-title">

                Selamat Datang di
                <span>LOKABAR</span>

            </h1>


            <p class="si-hero-description">

                Sampaikan kendala dan kebutuhan teknologi informasi
                secara cepat, terstruktur, dan terdokumentasi.

            </p>


            <div class="si-hero-actions">

                @auth

                    <a
                        href="{{ route('tickets.create') }}"
                        class="si-btn-primary"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="16"
                            height="16"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>

                        Buat Tiket

                    </a>


                    <a
                        href="{{ route('dashboard') }}"
                        class="si-btn-secondary"
                    >
                        Dashboard
                    </a>

                @else

                    <a
                        href="{{ route('login') }}"
                        class="si-btn-primary"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="16"
                            height="16"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>

                        Masuk untuk Mulai

                    </a>


                    <a
                        href="{{ route('knowledge.index') }}"
                        class="si-btn-secondary"
                    >
                        Lihat Panduan
                    </a>

                @endauth

            </div>


            {{-- Mini Stats --}}

            <div class="si-hero-stats">

                <div class="si-hero-stat">

                    <div class="si-hero-stat-value">
                        {{ $totalTiket }}
                    </div>

                    <div class="si-hero-stat-label">
                        Total Tiket
                    </div>

                </div>


                <div class="si-hero-stat">

                    <div class="si-hero-stat-value">
                        {{ $totalSelesai }}
                    </div>

                    <div class="si-hero-stat-label">
                        Selesai
                    </div>

                </div>


                <div class="si-hero-stat">

                    <div class="si-hero-stat-value">
                        {{ $totalArtikel }}
                    </div>

                    <div class="si-hero-stat-label">
                        Panduan
                    </div>

                </div>

            </div>

        </div>


        {{-- RIGHT: Mockup --}}

        <div class="si-hero-mockup">

            <div class="si-mockup-window">

                {{-- Browser topbar --}}

                <div class="si-mockup-topbar">

                    <span class="si-mockup-dot red"></span>
                    <span class="si-mockup-dot yellow"></span>
                    <span class="si-mockup-dot green"></span>

                    <div class="si-mockup-url">
                        Lokabar.go.id/dashboard
                    </div>

                </div>


                {{-- Mockup body --}}

                <div class="si-mockup-body">

                    <div class="si-mock-header">

                        <div class="si-mock-title">
                            Dashboard
                        </div>

                        <div class="si-mock-badge">
                            LOKABAR
                        </div>

                    </div>


                    {{-- Stats --}}

                    <div class="si-mock-stats">

                        <div class="si-mock-stat">

                            <div class="si-mock-stat-label">
                                Total
                            </div>

                            <div class="si-mock-stat-value">
                                {{ $totalTiket }}
                            </div>

                        </div>


                        <div class="si-mock-stat">

                            <div class="si-mock-stat-label">
                                Proses
                            </div>

                            <div class="si-mock-stat-value">
                                {{ Ticket::whereIn('status', ['diverifikasi', 'diproses', 'menunggu'])->count() }}
                            </div>

                        </div>


                        <div class="si-mock-stat">

                            <div class="si-mock-stat-label">
                                Selesai
                            </div>

                            <div class="si-mock-stat-value">
                                {{ $totalSelesai }}
                            </div>

                        </div>

                    </div>


                    {{-- Chart bars --}}

                    <div class="si-mock-chart">

                        <div class="si-mock-chart-title">
                            Aktivitas 6 Bulan Terakhir
                        </div>

                        <div class="si-mock-chart-bars">

                            <div
                                class="si-mock-bar"
                                style="height: 40%"
                            ></div>

                            <div
                                class="si-mock-bar"
                                style="height: 65%"
                            ></div>

                            <div
                                class="si-mock-bar"
                                style="height: 45%"
                            ></div>

                            <div
                                class="si-mock-bar"
                                style="height: 80%"
                            ></div>

                            <div
                                class="si-mock-bar"
                                style="height: 55%"
                            ></div>

                            <div
                                class="si-mock-bar"
                                style="height: 90%"
                            ></div>

                        </div>

                    </div>


                    {{-- Recent tickets --}}

                    <div class="si-mock-list">

                        <div class="si-mock-item">

                            <span class="si-mock-item-title">
                                Komputer tidak bisa menyala
                            </span>

                            <span class="si-mock-item-badge green">
                                Selesai
                            </span>

                        </div>


                        <div class="si-mock-item">

                            <span class="si-mock-item-title">
                                Jaringan internet lambat
                            </span>

                            <span class="si-mock-item-badge amber">
                                Diproses
                            </span>

                        </div>


                        <div class="si-mock-item">

                            <span class="si-mock-item-title">
                                Install ulang printer
                            </span>

                            <span class="si-mock-item-badge blue">
                                Baru
                            </span>

                        </div>

                    </div>

                </div>

            </div>


            {{-- Floating card atas --}}

            <div class="si-float-card si-float-card-top">

                <div class="si-float-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>

                </div>


                <div class="si-float-text">

                    Tiket Selesai

                    <small>
                        +{{ $totalSelesai }} total
                    </small>

                </div>

            </div>


            {{-- Floating card bawah --}}

            <div class="si-float-card si-float-card-bottom">

                <div class="si-float-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>

                </div>


                <div class="si-float-text">

                    {{ $totalArtikel }} Panduan

                    <small>
                        Siap dibaca
                    </small>

                </div>

            </div>

        </div>

    </div>

</section>



{{-- ============================================================
     FEATURES
============================================================= --}}

<section class="si-features">

    <div class="si-feature-grid">

        <div class="si-feature si-reveal">

            <div class="si-feature-icon">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                    <path d="M8 2v4"/>
                    <path d="M16 2v4"/>
                    <path d="M3 10h18"/>
                </svg>

            </div>


            <div class="si-feature-title">
                Layanan Helpdesk
            </div>


            <div class="si-feature-text">
                Sampaikan kendala atau kebutuhan teknologi informasi
                melalui sistem tiket yang terstruktur.
            </div>

        </div>


        <div
            class="si-feature si-reveal"
            data-delay="1"
        >

            <div class="si-feature-icon">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>

            </div>


            <div class="si-feature-title">
                Pusat Bantuan
            </div>


            <div class="si-feature-text">
                Temukan panduan dan solusi untuk berbagai
                permasalahan teknologi informasi.
            </div>

        </div>


        <div
            class="si-feature si-reveal"
            data-delay="2"
        >

            <div class="si-feature-icon">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                </svg>

            </div>


            <div class="si-feature-title">
                Informasi Terpusat
            </div>


            <div class="si-feature-text">
                Kelola informasi dan panduan IT dalam satu
                sistem yang mudah digunakan.
            </div>

        </div>

    </div>

</section>



{{-- ============================================================
     KNOWLEDGE BASE
============================================================= --}}

<section class="si-knowledge">

    <div class="si-knowledge-inner">

        <div class="si-section-heading si-reveal">

            <div class="si-section-label">
                Knowledge Base
            </div>


            <h2 class="si-section-title">
                Pusat Bantuan &amp; Panduan
            </h2>


            <p class="si-section-description">
                Artikel dan panduan untuk membantu menyelesaikan
                masalah teknologi informasi secara mandiri.
            </p>

        </div>


        <div class="si-articles">

            @forelse ($articles as $index => $article)

                <a
                    href="{{ route('knowledge.show', $article) }}"
                    class="si-article si-reveal"
                    data-delay="{{ $index % 3 }}"
                >

                    @if ($article->category)

                        <span class="si-category">
                            {{ $article->category }}
                        </span>

                    @endif


                    <div class="si-article-title">
                        {{ $article->title }}
                    </div>


                    <div class="si-article-content">

                        {{ \Illuminate\Support\Str::limit(
                            strip_tags($article->content),
                            120
                        ) }}

                    </div>


                    <div class="si-article-footer">

                        <span class="si-article-date">
                            {{ $article->updated_at?->format('d/m/Y') }}
                        </span>


                        <span class="si-read">

                            Baca

                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <line
                                    x1="5"
                                    y1="12"
                                    x2="19"
                                    y2="12"
                                />

                                <polyline
                                    points="12 5 19 12 12 19"
                                />
                            </svg>

                        </span>

                    </div>

                </a>

            @empty

                <div class="si-empty si-reveal">

                    <div class="si-empty-icon">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        </svg>

                    </div>


                    <div class="si-empty-title">
                        Belum ada panduan
                    </div>


                    <div class="si-empty-text">
                        Panduan Knowledge Base akan muncul di sini.
                    </div>

                </div>

            @endforelse

        </div>


        <div class="si-view-all si-reveal">

            <a
                href="{{ route('knowledge.index') }}"
                class="si-btn-secondary"
            >

                Lihat Semua Panduan

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <line
                        x1="5"
                        y1="12"
                        x2="19"
                        y2="12"
                    />

                    <polyline
                        points="12 5 19 12 12 19"
                    />
                </svg>

            </a>

        </div>

    </div>

</section>



{{-- ============================================================
     CTA
============================================================= --}}

<section class="si-cta">

    <div class="si-cta-inner">

        <div class="si-cta-title">
            Butuh bantuan IT?
        </div>


        <div class="si-cta-text">

            Sampaikan kendala atau kebutuhan Anda melalui LOKABAR
            dan tim Helpdesk akan membantu menanganinya.

        </div>


        @auth

            <a
                href="{{ route('tickets.create') }}"
                class="si-cta-button"
            >

                Buat Tiket

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <line
                        x1="5"
                        y1="12"
                        x2="19"
                        y2="12"
                    />

                    <polyline
                        points="12 5 19 12 12 19"
                    />
                </svg>

            </a>

        @else

            <a
                href="{{ route('login') }}"
                class="si-cta-button"
            >

                Masuk ke LOKABAR

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <line
                        x1="5"
                        y1="12"
                        x2="19"
                        y2="12"
                    />

                    <polyline
                        points="12 5 19 12 12 19"
                    />
                </svg>

            </a>

        @endauth

    </div>

</section>



{{-- ============================================================
     FOOTER
============================================================= --}}

<footer class="si-footer">

    <div class="si-footer-inner">

        <div>

            <div class="si-footer-brand">
                LOKABAR
            </div>

            <div class="si-footer-text">
                Layanan Operasional Kejati Jabar
            </div>

        </div>


        <div class="si-footer-copy">
            © {{ date('Y') }} LOKABAR. Seluruh hak cipta dilindungi.
        </div>

    </div>

</footer>



{{-- ============================================================
     SCRIPT
============================================================= --}}

<script>

    (function () {

        // Header shadow saat scroll

        const header = document.getElementById('siHeader');

        const onScroll = () => {

            if (!header) {
                return;
            }

            if (window.scrollY > 8) {

                header.classList.add('is-scrolled');

            } else {

                header.classList.remove('is-scrolled');

            }

        };

        window.addEventListener(
            'scroll',
            onScroll,
            {
                passive: true
            }
        );

        onScroll();


        // Scroll reveal

        const reveals = document.querySelectorAll('.si-reveal');

        if (
            'IntersectionObserver' in window &&
            reveals.length
        ) {

            const observer = new IntersectionObserver(
                (entries) => {

                    entries.forEach((entry) => {

                        if (entry.isIntersecting) {

                            entry.target.classList.add('is-visible');

                            observer.unobserve(entry.target);

                        }

                    });

                },
                {
                    threshold: 0.12,
                    rootMargin: '0px 0px -40px 0px'
                }
            );


            reveals.forEach((el) => {

                observer.observe(el);

            });

        } else {

            reveals.forEach((el) => {

                el.classList.add('is-visible');

            });

        }

    })();

</script>


</body>

</html>