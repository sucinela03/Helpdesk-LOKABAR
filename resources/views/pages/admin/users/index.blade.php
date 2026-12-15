<x-layouts::app :title="'Manajemen Pengguna'">

@php
    $users = \App\Models\User::with(['role', 'unit'])
        ->latest()
        ->get();

    $totalUsers = $users->count();
    $activeUsers = $users->where('is_active', true)->count();
    $inactiveUsers = $totalUsers - $activeUsers;
    $adminCount = $users->where('role.slug', 'admin')->count();
@endphp

<div
    class="si-users"
    x-data="userFilter()"
    x-init="init()"
>

    <style>
        .si-users {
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
            --shadow-md: 0 10px 30px rgba(11,18,32,0.08);
            --ease: cubic-bezier(0.22, 1, 0.36, 1);

            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
        }

        .si-users * { box-sizing: border-box; }

        [x-cloak] { display: none !important; }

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
            justify-content: space-between;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .si-hero-inner {
                flex-direction: row;
                align-items: center;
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
            position: relative;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-hero-dot::after {
            content: "";
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            background: #a7f3c0;
            opacity: 0.4;
            animation: si-pulse 2s ease-out infinite;
        }

        @keyframes si-pulse {
            0%   { transform: scale(0.6); opacity: 0.5; }
            100% { transform: scale(2.2); opacity: 0; }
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

        .si-hero-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 16px;
        }

        .si-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.18);
            font-size: 12px;
            font-weight: 600;
            color: white;
        }

        .si-chip svg {
            width: 13px;
            height: 13px;
            color: #a7f3c0;
        }

        .si-chip strong { font-weight: 800; }

        .si-hero-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: var(--radius-md);
            background: white;
            color: var(--green);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            transition: all 0.25s var(--ease);
        }

        .si-hero-action:hover {
            transform: translateY(-2px);
            background: #f5fdf7;
            box-shadow: 0 14px 30px rgba(0,0,0,0.22);
        }

        .si-hero-action svg {
            width: 16px;
            height: 16px;
        }

        /* ============================================
           STAT CARDS
        ============================================ */

        .si-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
        }

        .si-stat {
            position: relative;
            padding: 18px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
            transition: all 0.3s var(--ease);
        }

        .si-stat:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
            border-color: rgba(41,140,55,0.2);
        }

        .si-stat::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: var(--accent, var(--green));
        }

        .si-stat[data-color="slate"]  { --accent: #64748b; --accent-bg: #f8fafc; --accent-fg: #475569; }
        .si-stat[data-color="green"]  { --accent: #10b981; --accent-bg: #ecfdf5; --accent-fg: #059669; }
        .si-stat[data-color="amber"]  { --accent: #f59e0b; --accent-bg: #fffbeb; --accent-fg: #d97706; }
        .si-stat[data-color="purple"] { --accent: #8b5cf6; --accent-bg: #f5f3ff; --accent-fg: #7c3aed; }

        .si-stat-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .si-stat-label {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--ink-500);
        }

        .si-stat-icon {
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: var(--accent-bg);
            color: var(--accent-fg);
            transition: transform 0.3s var(--ease);
        }

        .si-stat:hover .si-stat-icon {
            transform: scale(1.1) rotate(-6deg);
        }

        .si-stat-icon svg { width: 18px; height: 18px; }

        .si-stat-value {
            margin: 12px 0 0;
            font-size: 26px;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -1px;
            color: var(--ink-900);
            font-variant-numeric: tabular-nums;
        }

        /* ============================================
           TOOLBAR (search)
        ============================================ */

        .si-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

        .si-search {
            position: relative;
            flex: 1;
            max-width: 340px;
        }

        .si-search input {
            width: 100%;
            padding: 10px 14px 10px 38px;
            border: 1px solid var(--ink-200);
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--ink-800);
            transition: all 0.2s var(--ease);
        }

        .si-search input:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
        }

        .si-search svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: var(--ink-400);
            pointer-events: none;
        }

        .si-toolbar-count {
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 600;
        }

        /* ============================================
           TABLE (DESKTOP)
        ============================================ */

                .si-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            display: none;
        }

        .si-table-wrap::-webkit-scrollbar {
            height: 6px;
        }

        .si-table-wrap::-webkit-scrollbar-thumb {
            background: var(--ink-300);
            border-radius: 3px;
        }

        @media (min-width: 768px) {
            .si-table-wrap {
                display: block;
            }
        }

               .si-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
            table-layout: fixed;
        }

        .si-table thead th {
            padding: 13px 12px;
            text-align: left;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: var(--ink-400);
            background: var(--ink-50);
            border-bottom: 1px solid var(--ink-200);
            white-space: nowrap;
            overflow-wrap: normal;
            word-break: keep-all;
        }

        .si-table tbody tr {
            transition: background 0.15s var(--ease);
        }

        .si-table tbody tr:hover {
            background: var(--ink-50);
        }

        .si-table tbody td {
            padding: 13px 12px;
            font-size: 12.5px;
            color: var(--ink-700);
            border-bottom: 1px solid var(--ink-100);
            vertical-align: middle;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .si-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Kolom terakhir (Aksi) kasih padding kanan lebih biar tombol ga mentok */
        .si-table tbody td:last-child {
            padding-right: 16px;
        }

        /* ============================================
           LEBAR KOLOM — REBALANCED
           Kolom "Aksi" dapat porsi lebih besar
           biar 2 tombol muat tanpa kepotong
        ============================================ */

        .si-table th:nth-child(1),
        .si-table td:nth-child(1) { width: 22%; } /* Pengguna */

        .si-table th:nth-child(2),
        .si-table td:nth-child(2) { width: 13%; } /* NIP */

        .si-table th:nth-child(3),
        .si-table td:nth-child(3) { width: 13%; } /* Unit */

        .si-table th:nth-child(4),
        .si-table td:nth-child(4) { width: 12%; } /* Jabatan */

        .si-table th:nth-child(5),
        .si-table td:nth-child(5) { width: 10%; } /* Role */

        .si-table th:nth-child(6),
        .si-table td:nth-child(6) { width: 10%; } /* Status */

        .si-table th:nth-child(7),
        .si-table td:nth-child(7) { width: 20%; } /* Aksi — dibesarin */
        /* User cell */
        .si-user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .si-user-avatar {
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            color: white;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: -0.3px;
            overflow: hidden;
        }

        .si-user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .si-user-info {
            min-width: 0;
        }

        .si-user-name {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-900);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-user-email {
            font-size: 12px;
            color: var(--ink-400);
            font-weight: 500;
            margin-top: 2px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* NIP badge */
        .si-nip {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 700;
            color: var(--ink-900);
            background: var(--ink-100);
            padding: 4px 8px;
            border-radius: 6px;
            white-space: nowrap;
        }

        /* Role badge */
        .si-role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .si-role-badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-role-badge[data-role="admin"]   { background: #f5f3ff; color: #7c3aed; }
        .si-role-badge[data-role="petugas"] { background: #eff6ff; color: #2563eb; }
        .si-role-badge[data-role="pegawai"] { background: #ecfdf5; color: #059669; }
        .si-role-badge[data-role="default"] { background: var(--ink-100); color: var(--ink-500); }

        /* Status badge */
        .si-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .si-status-badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-status-badge.is-active {
            background: #ecfdf5;
            color: #059669;
        }

        .si-status-badge.is-inactive {
            background: var(--ink-100);
            color: var(--ink-500);
        }

                .si-actions-cell {
            display: flex;
            gap: 5px;
            justify-content: flex-end;
            flex-wrap: nowrap;
        }

                .si-btn-sm {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 10px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            border: 1px solid var(--ink-200);
            background: white;
            color: var(--ink-600);
            transition: all 0.2s var(--ease);
        }

        .si-btn-sm:hover {
            border-color: rgba(41,140,55,0.4);
            color: var(--green);
            background: #fbfdfb;
        }

        .si-btn-sm svg {
            width: 13px;
            height: 13px;
        }

        .si-btn-sm.is-danger {
            color: #dc2626;
            border-color: rgba(220,38,38,0.25);
        }

        .si-btn-sm.is-danger:hover {
            background: #fef2f2;
            border-color: rgba(220,38,38,0.5);
        }

        .si-btn-sm.is-success {
            color: #059669;
            border-color: rgba(16,185,129,0.3);
        }

        .si-btn-sm.is-success:hover {
            background: #ecfdf5;
            border-color: rgba(16,185,129,0.5);
        }

        /* ============================================
           MOBILE CARD LIST
        ============================================ */

        .si-users-cards {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        @media (min-width: 768px) {
            .si-users-cards {
                display: none;
            }
        }

        .si-user-card {
            position: relative;
            padding: 16px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
            transition: all 0.2s var(--ease);
        }

        .si-user-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
            background: var(--accent, var(--green));
        }

        .si-user-card[data-role="admin"]   { --accent: #7c3aed; }
        .si-user-card[data-role="petugas"] { --accent: #2563eb; }
        .si-user-card[data-role="pegawai"] { --accent: #059669; }
        .si-user-card[data-role="default"] { --accent: var(--ink-300); }

        .si-user-card.is-inactive {
            opacity: 0.7;
        }

        .si-user-card-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 12px;
        }

        .si-user-card-avatar {
            flex-shrink: 0;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            color: white;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.3px;
            overflow: hidden;
        }

        .si-user-card-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .si-user-card[data-role="admin"] .si-user-card-avatar {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        }

        .si-user-card[data-role="petugas"] .si-user-card-avatar {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }

        .si-user-card-info {
            flex: 1;
            min-width: 0;
        }

        .si-user-card-name {
            margin: 0;
            font-size: 14.5px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -0.2px;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-user-card-email {
            margin: 3px 0 0;
            font-size: 12px;
            color: var(--ink-400);
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-user-card-status {
            flex-shrink: 0;
        }

        .si-user-card-status .si-status-badge {
            font-size: 10.5px;
            padding: 3px 9px;
        }

        .si-user-card-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 12px;
            padding: 12px 0;
            border-top: 1px dashed var(--ink-200);
            border-bottom: 1px dashed var(--ink-200);
        }

        .si-user-card-meta-item {
            min-width: 0;
        }

        .si-user-card-meta-label {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: var(--ink-400);
            margin-bottom: 3px;
        }

        .si-user-card-meta-value {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--ink-800);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-user-card-meta-value.is-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 700;
        }

        .si-user-card-meta-value.is-muted {
            color: var(--ink-300);
            font-weight: 500;
        }

        .si-user-card-foot {
            display: flex;
            gap: 8px;
            padding-top: 12px;
        }

        .si-user-card-foot .si-btn-sm {
            flex: 1;
            justify-content: center;
            padding: 9px 14px;
            font-size: 12.5px;
        }

        .si-user-card-foot form {
            flex: 1;
            display: flex;
        }

        .si-user-card-foot form .si-btn-sm {
            width: 100%;
        }

        /* ============================================
           EMPTY STATE
        ============================================ */

        .si-empty {
            padding: 60px 22px;
            text-align: center;
        }

        .si-empty-icon {
            display: inline-flex;
            width: 72px;
            height: 72px;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
            background: var(--green-light);
            color: var(--green);
            margin-bottom: 18px;
        }

        .si-empty-icon svg { width: 32px; height: 32px; }

        .si-empty-title {
            margin: 0;
            font-size: 15px;
            font-weight: 800;
            color: var(--ink-800);
        }

        .si-empty-desc {
            margin: 8px auto 0;
            font-size: 13px;
            line-height: 1.6;
            color: var(--ink-400);
            max-width: 360px;
        }

        /* ============================================
           ANIMATIONS
        ============================================ */

        .si-fade-up {
            animation: si-fade-up 0.5s var(--ease) both;
        }

        .si-fade-up[data-delay="1"] { animation-delay: 0.06s; }
        .si-fade-up[data-delay="2"] { animation-delay: 0.12s; }
        .si-fade-up[data-delay="3"] { animation-delay: 0.18s; }
        .si-fade-up[data-delay="4"] { animation-delay: 0.24s; }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-users * {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* ============================================
           MOBILE
        ============================================ */

        @media (max-width: 767px) {
            .si-hero {
                padding: 22px 20px;
                border-radius: 18px;
            }

            .si-hero-title {
                font-size: 22px;
            }

            .si-hero-desc {
                font-size: 13px;
            }

            .si-hero-action {
                width: 100%;
                padding: 12px 20px;
                font-size: 13.5px;
            }

            .si-hero-chips {
                gap: 6px;
                margin-top: 12px;
            }

            .si-chip {
                font-size: 11px;
                padding: 5px 10px;
            }

            .si-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .si-stat {
                padding: 14px 16px;
                border-radius: 14px;
            }

            .si-stat-label {
                font-size: 11.5px;
            }

            .si-stat-icon {
                width: 32px;
                height: 32px;
                border-radius: 9px;
            }

            .si-stat-icon svg {
                width: 16px;
                height: 16px;
            }

            .si-stat-value {
                font-size: 22px;
                margin-top: 10px;
            }

            .si-toolbar {
                padding: 14px 16px;
                border-radius: 14px;
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .si-search {
                max-width: 100%;
                width: 100%;
            }

            .si-search input {
                font-size: 14px;
                padding: 11px 14px 11px 40px;
            }

            .si-toolbar-count {
                text-align: center;
                font-size: 12px;
            }
        }
    </style>


    {{-- =====================================================
         HERO
    ====================================================== --}}
    <div class="si-hero si-fade-up">
        <div class="si-hero-inner">

            <div>
                <span class="si-hero-label">
                    <span class="si-hero-dot"></span>
                    Admin Panel
                </span>

                <h1 class="si-hero-title">
                    Manajemen Pengguna
                </h1>

                <p class="si-hero-desc">
                    Kelola akun pengguna LOKABAR, role, unit, dan status aktif.
                </p>

                <div class="si-hero-chips">
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <strong>{{ $totalUsers }}</strong> Total User
                    </span>
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <strong>{{ $activeUsers }}</strong> Aktif
                    </span>
                </div>
            </div>

            <a href="{{ route('admin.users.create') }}" class="si-hero-action">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Tambah Pengguna
            </a>

        </div>
    </div>


    {{-- =====================================================
         STAT CARDS
    ====================================================== --}}
    <div class="si-stats">

        <div class="si-stat si-fade-up" data-color="slate" data-delay="1">
            <div class="si-stat-head">
                <span class="si-stat-label">Total Pengguna</span>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ $totalUsers }}</p>
        </div>

        <div class="si-stat si-fade-up" data-color="green" data-delay="2">
            <div class="si-stat-head">
                <span class="si-stat-label">Aktif</span>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ $activeUsers }}</p>
        </div>

        <div class="si-stat si-fade-up" data-color="amber" data-delay="3">
            <div class="si-stat-head">
                <span class="si-stat-label">Nonaktif</span>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ $inactiveUsers }}</p>
        </div>

        <div class="si-stat si-fade-up" data-color="purple" data-delay="4">
            <div class="si-stat-head">
                <span class="si-stat-label">Admin</span>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ $adminCount }}</p>
        </div>

    </div>


    {{-- =====================================================
         TOOLBAR (SEARCH)
    ====================================================== --}}
    <div class="si-toolbar si-fade-up" data-delay="1">
        <div class="si-search">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
                type="text"
                placeholder="Cari nama, NIP, atau email..."
                x-model="q"
            >
        </div>

        <div class="si-toolbar-count">
            <span x-text="filteredCount"></span> dari {{ $totalUsers }} pengguna
        </div>
    </div>


    {{-- =====================================================
         DESKTOP: TABLE
    ====================================================== --}}
    <div class="si-table-wrap si-fade-up" data-delay="2">
        <table class="si-table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>NIP</th>
                    <th>Unit</th>
                    <th>Jabatan</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>

            <tbody>

                @foreach ($users as $user)
                    @php
                        $role = $user->role?->slug ?? 'default';
                        $roleKey = in_array($role, ['admin', 'petugas', 'pegawai']) ? $role : 'default';
                        $initial = strtoupper(substr($user->name, 0, 1));
                        $searchText = strtolower($user->name . ' ' . ($user->nip ?? '') . ' ' . $user->email);
                    @endphp

                    <tr
                        data-user-row
                        data-search="{{ $searchText }}"
                        x-effect="applyRowVisibility($el)"
                    >
                        <td>
                            <div class="si-user-cell">
                               <div class="si-user-avatar">
                                    @if ($user->profile_photo_path)
                                        <img
                                            src="{{ '/storage/' . ltrim($user->profile_photo_path, '/') }}"
                                            alt="{{ $user->name }}"
                                        >
                                    @else
                                        {{ $initial }}
                                    @endif
                                </div>
                                <div class="si-user-info">
                                    <div class="si-user-name">{{ $user->name }}</div>
                                    <div class="si-user-email">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>

                        <td>
                            @if ($user->nip)
                                <span class="si-nip">{{ $user->nip }}</span>
                            @else
                                <span style="color:var(--ink-300);">—</span>
                            @endif
                        </td>

                        <td>{{ $user->unit?->name ?? '—' }}</td>
                        <td>{{ $user->jabatan ?: '—' }}</td>

                        <td>
                            <span class="si-role-badge" data-role="{{ $roleKey }}">
                                {{ ucfirst($user->role?->name ?? $roleKey) }}
                            </span>
                        </td>

                        <td>
                            @if ($user->is_active)
                                <span class="si-status-badge is-active">Aktif</span>
                            @else
                                <span class="si-status-badge is-inactive">Nonaktif</span>
                            @endif
                        </td>

                        <td>
                            <div class="si-actions-cell">
                                <a href="{{ route('admin.users.edit', $user) }}" class="si-btn-sm" title="Edit pengguna">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                    Edit
                                </a>

                                <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')

                                    @if ($user->is_active)
                                        <button type="submit" class="si-btn-sm is-danger" onclick="return confirm('Yakin ingin menonaktifkan {{ $user->name }}?')">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10"/>
                                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                            </svg>
                                            Nonaktifkan
                                        </button>
                                    @else
                                        <button type="submit" class="si-btn-sm is-success">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            Aktifkan
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach

            </tbody>
        </table>
    </div>


    {{-- =====================================================
         MOBILE: CARD LIST
    ====================================================== --}}
    <div class="si-users-cards si-fade-up" data-delay="2">

        @foreach ($users as $user)
            @php
                $role = $user->role?->slug ?? 'default';
                $roleKey = in_array($role, ['admin', 'petugas', 'pegawai']) ? $role : 'default';
                $initial = strtoupper(substr($user->name, 0, 1));
                $searchText = strtolower($user->name . ' ' . ($user->nip ?? '') . ' ' . $user->email);
            @endphp

            <div
                class="si-user-card {{ !$user->is_active ? 'is-inactive' : '' }}"
                data-role="{{ $roleKey }}"
                data-user-row
                data-search="{{ $searchText }}"
                x-effect="applyRowVisibility($el)"
            >

                <div class="si-user-card-head">

                   <div class="si-user-card-avatar">
                    @if ($user->profile_photo_path)
                        <img
                            src="{{ '/storage/' . ltrim($user->profile_photo_path, '/') }}"
                            alt="{{ $user->name }}"
                        >
                    @else
                        {{ $initial }}
                    @endif
                </div>

                    <div class="si-user-card-info">
                        <h3 class="si-user-card-name" title="{{ $user->name }}">
                            {{ $user->name }}
                        </h3>
                        <p class="si-user-card-email" title="{{ $user->email }}">
                            {{ $user->email }}
                        </p>
                    </div>

                    <div class="si-user-card-status">
                        @if ($user->is_active)
                            <span class="si-status-badge is-active">Aktif</span>
                        @else
                            <span class="si-status-badge is-inactive">Nonaktif</span>
                        @endif
                    </div>

                </div>

                <div class="si-user-card-meta">

                    <div class="si-user-card-meta-item">
                        <div class="si-user-card-meta-label">NIP</div>
                        <div class="si-user-card-meta-value {{ $user->nip ? 'is-mono' : 'is-muted' }}">
                            {{ $user->nip ?: '—' }}
                        </div>
                    </div>

                    <div class="si-user-card-meta-item">
                        <div class="si-user-card-meta-label">Role</div>
                        <div>
                            <span class="si-role-badge" data-role="{{ $roleKey }}" style="font-size:10.5px;padding:3px 9px;">
                                {{ ucfirst($user->role?->name ?? $roleKey) }}
                            </span>
                        </div>
                    </div>

                    <div class="si-user-card-meta-item">
                        <div class="si-user-card-meta-label">Unit</div>
                        <div class="si-user-card-meta-value {{ $user->unit?->name ? '' : 'is-muted' }}">
                            {{ $user->unit?->name ?? '—' }}
                        </div>
                    </div>

                    <div class="si-user-card-meta-item">
                        <div class="si-user-card-meta-label">Jabatan</div>
                        <div class="si-user-card-meta-value {{ $user->jabatan ? '' : 'is-muted' }}">
                            {{ $user->jabatan ?: '—' }}
                        </div>
                    </div>

                </div>

                <div class="si-user-card-foot">

                    <a href="{{ route('admin.users.edit', $user) }}" class="si-btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        Edit
                    </a>

                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                        @csrf
                        @method('PATCH')

                        @if ($user->is_active)
                            <button type="submit" class="si-btn-sm is-danger" onclick="return confirm('Yakin ingin menonaktifkan {{ $user->name }}?')">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                </svg>
                                Nonaktifkan
                            </button>
                        @else
                            <button type="submit" class="si-btn-sm is-success">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                Aktifkan
                            </button>
                        @endif
                    </form>

                </div>

            </div>
        @endforeach

    </div>

</div>


{{-- =====================================================
     ALPINE COMPONENT — SEARCH FILTER
===================================================== --}}
<script>
    function userFilter() {
        return {
            q: '',
            filteredCount: 0,

            init() {
                this.$watch('q', () => {
                    this.updateCount();
                });

                this.updateCount();
            },

            applyRowVisibility(el) {
                if (!this.q || this.q.trim() === '') {
                    el.style.display = '';
                    return;
                }

                const text = (el.getAttribute('data-search') || '').toLowerCase();
                const q = this.q.toLowerCase().trim();

                el.style.display = text.includes(q) ? '' : 'none';
            },

            updateCount() {
                this.$nextTick(() => {
                    const rows = document.querySelectorAll('[data-user-row]');
                    let visible = 0;

                    rows.forEach((row) => {
                        if (row.style.display !== 'none') {
                            const parent = row.closest('.si-table-wrap, .si-users-cards');

                            if (parent && getComputedStyle(parent).display !== 'none') {
                                visible++;
                            }
                        }
                    });

                    this.filteredCount = visible;
                });
            }
        };
    }
</script>
</script>

</x-layouts::app>