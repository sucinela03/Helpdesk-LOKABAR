<x-layouts::app :title="__('Daftar Tiket')">

@php
    $user = auth()->user();
    $role = $user->role?->slug;

    // ============================================
    // Validasi filter — biar ga nerima value sampah
    // ============================================
    $validStatuses = ['baru', 'diverifikasi', 'diproses', 'menunggu', 'selesai', 'ditutup'];
    $validPriorities = ['rendah', 'sedang', 'tinggi', 'kritis'];

    $statusFilter = request('status');
    $priorityFilter = request('priority');

    if (!in_array($statusFilter, $validStatuses, true)) {
        $statusFilter = null;
    }
    if (!in_array($priorityFilter, $validPriorities, true)) {
        $priorityFilter = null;
    }

    // ============================================
    // Base query — sesuai role
    // ============================================
    $baseQuery = \App\Models\Ticket::query();

    if ($role === 'pegawai') {
        $baseQuery->where('user_id', $user->id);
    } elseif ($role === 'petugas') {
        $baseQuery->where('assigned_to', $user->id);
    }

    // ============================================
    // Summary — dihitung dari BASE query (sebelum filter)
    // ============================================
    $summaryTickets = (clone $baseQuery)->get();

    $summary = [
        'total'    => $summaryTickets->count(),
        'baru'     => $summaryTickets->where('status', 'baru')->count(),
        'diproses' => $summaryTickets->whereIn('status', ['diverifikasi', 'diproses', 'menunggu'])->count(),
        'selesai'  => $summaryTickets->whereIn('status', ['selesai', 'ditutup'])->count(),
    ];

    // ============================================
    // Daftar tiket — dengan filter (kalau ada)
    // ============================================
    $query = (clone $baseQuery)
        ->with(['user', 'category', 'assignedTo'])
        ->latest();

    if ($statusFilter) {
        $query->where('status', $statusFilter);
    }

    if ($priorityFilter) {
        $query->where('priority', $priorityFilter);
    }

    $tickets = $query->get();

    $statuses = [
        'baru'         => 'Baru',
        'diverifikasi' => 'Diverifikasi',
        'diproses'     => 'Diproses',
        'menunggu'     => 'Menunggu',
        'selesai'      => 'Selesai',
        'ditutup'      => 'Ditutup',
    ];

    $priorities = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        'kritis' => 'Kritis',
    ];

    $isAdmin = $role === 'admin';
@endphp

<div class="si-tickets">

    <style>
        .si-tickets {
            --sihelp-green: #298c37;
            --sihelp-green-dark: #1f6f2b;
            --sihelp-green-light: #eef8f0;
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
            --danger-light: #fef2f2;

            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;

            --shadow-xs: 0 1px 2px rgba(11, 18, 32, 0.04);
            --shadow-sm: 0 4px 12px rgba(11, 18, 32, 0.05);
            --shadow-md: 0 10px 30px rgba(11, 18, 32, 0.08);

            --ease: cubic-bezier(0.22, 1, 0.36, 1);

            display: flex;
            flex-direction: column;
            gap: 22px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .si-tickets *,
        .si-tickets *::before,
        .si-tickets *::after {
            box-sizing: border-box;
        }

        /* ============================================
           HEADER
        ============================================ */

        .si-tk-header {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-xl);
            padding: 28px 30px;
            background:
                radial-gradient(circle at 90% 20%, rgba(255, 255, 255, 0.15), transparent 45%),
                radial-gradient(circle at 10% 90%, rgba(0, 0, 0, 0.18), transparent 45%),
                linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%);
            color: white;
            box-shadow: 0 16px 40px rgba(41, 140, 55, 0.22);
        }

        .si-tk-header::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 36px 36px;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            pointer-events: none;
        }

        .si-tk-header-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .si-tk-header-inner {
                flex-direction: row;
                align-items: center;
            }
        }

        .si-tk-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .si-tk-label-dot {
            position: relative;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-tk-label-dot::after {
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

        .si-tk-title {
            margin: 12px 0 0;
            font-size: clamp(22px, 3vw, 28px);
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1.2;
            color: white;
        }

        .si-tk-desc {
            margin: 8px 0 0;
            font-size: 14px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.88);
            max-width: 540px;
        }

        .si-tk-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: var(--radius-md);
            background: white;
            color: var(--sihelp-green);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            transition: all 0.25s var(--ease);
        }

        .si-tk-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.22);
            background: #f5fdf7;
        }

        .si-tk-action svg {
            width: 16px;
            height: 16px;
            transition: transform 0.25s var(--ease);
        }

        .si-tk-action:hover svg {
            transform: translateX(3px);
        }

        /* ============================================
           SUMMARY CARDS
        ============================================ */

        .si-tk-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
        }

        .si-tk-sum {
            position: relative;
            padding: 18px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
            transition: all 0.3s var(--ease);
        }

        .si-tk-sum:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
            border-color: rgba(41, 140, 55, 0.2);
        }

        .si-tk-sum::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--accent, var(--sihelp-green));
        }

        .si-tk-sum[data-color="slate"] { --accent: #64748b; --accent-bg: #f8fafc; --accent-fg: #475569; }
        .si-tk-sum[data-color="blue"]  { --accent: #3b82f6; --accent-bg: #eff6ff; --accent-fg: #2563eb; }
        .si-tk-sum[data-color="amber"] { --accent: #f59e0b; --accent-bg: #fffbeb; --accent-fg: #d97706; }
        .si-tk-sum[data-color="green"] { --accent: #10b981; --accent-bg: #ecfdf5; --accent-fg: #059669; }

        .si-tk-sum-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .si-tk-sum-label {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--ink-500);
        }

        .si-tk-sum-icon {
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

        .si-tk-sum:hover .si-tk-sum-icon {
            transform: scale(1.1) rotate(-6deg);
        }

        .si-tk-sum-icon svg {
            width: 18px;
            height: 18px;
        }

        .si-tk-sum-value {
            margin: 12px 0 0;
            font-size: 26px;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -1px;
            color: var(--ink-900);
            font-variant-numeric: tabular-nums;
        }

        /* ============================================
           FILTER PANEL
        ============================================ */

        .si-tk-filter {
            padding: 18px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

        .si-tk-filter-head {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--ink-400);
        }

        .si-tk-filter-head svg {
            width: 14px;
            height: 14px;
        }

        .si-tk-filter-row {
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
            min-width: 0;
        }

        .si-tk-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .si-tk-field-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--ink-600);
        }

        .si-tk-field select {
            min-width: 190px;
            max-width: 100%;
            padding: 10px 34px 10px 12px;
            border: 1px solid var(--ink-200);
            border-radius: 10px;
            background: white;
            font-size: 13.5px;
            font-family: inherit;
            color: var(--ink-700);
            cursor: pointer;
            transition: all 0.2s var(--ease);
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 14px;
        }

        .si-tk-field select:focus {
            outline: none;
            border-color: var(--sihelp-green);
            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.15);
        }

        .si-tk-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 18px;
            border: none;
            border-radius: 10px;
            font-size: 13.5px;
            font-family: inherit;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s var(--ease);
        }

        .si-tk-btn svg {
            width: 15px;
            height: 15px;
        }

        .si-tk-btn.is-primary {
            background: var(--sihelp-green);
            color: white;
            box-shadow: 0 4px 12px rgba(41, 140, 55, 0.2);
        }

        .si-tk-btn.is-primary:hover {
            background: var(--sihelp-green-dark);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(41, 140, 55, 0.3);
        }

        .si-tk-btn.is-ghost {
            background: var(--ink-100);
            color: var(--ink-600);
        }

        .si-tk-btn.is-ghost:hover {
            background: var(--ink-200);
            color: var(--ink-800);
        }

        .si-tk-active-filters {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--ink-100);
        }

        .si-tk-active-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink-400);
        }

        .si-tk-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            background: var(--sihelp-green-light);
            color: var(--sihelp-green);
            font-size: 12px;
            font-weight: 700;
        }

        /* ============================================
           TABLE (DESKTOP)
        ============================================ */

        .si-tk-table-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            display: none;
        }

        @media (min-width: 768px) {
            .si-tk-table-wrap {
                display: block;
            }
        }

        .si-tk-table {
            width: 100%;
            min-width: 900px;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .si-tk-table thead th {
            padding: 13px 10px;
            text-align: left;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.45px;
            text-transform: uppercase;
            color: var(--ink-400);
            background: var(--ink-50);
            border-bottom: 1px solid var(--ink-200);
            white-space: nowrap;
            overflow-wrap: normal;
            word-break: keep-all;
        }

        .si-tk-table thead th.is-center {
            text-align: center;
        }

        .si-tk-table tbody tr {
            transition: background 0.15s var(--ease);
        }

        .si-tk-table tbody tr:hover {
            background: var(--ink-50);
        }

                .si-tk-table tbody td {
            padding: 13px 10px;
            font-size: 12.5px;
            color: var(--ink-700);
            border-bottom: 1px solid var(--ink-100);
            vertical-align: middle;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        /* Kolom terakhir (Aksi) kasih padding lebih biar tombol ga mentok */
        .si-tk-table tbody td:last-child {
            padding-right: 14px;
        }

        .si-tk-table tbody tr:last-child td {
            border-bottom: none;
        }

        .si-tk-table tbody td.is-center {
            text-align: center;
        }

        /* ============================================
           LEBAR KOLOM — REBALANCED
           Pegawai/petugas: 7 kolom (tanpa Petugas)
           Admin: 8 kolom (ada Petugas)
        ============================================ */

        /* Default: pegawai/petugas (7 kolom) */
        .si-tk-table th:nth-child(1),
        .si-tk-table td:nth-child(1) { width: 12%; } /* No. Tiket */

        .si-tk-table th:nth-child(2),
        .si-tk-table td:nth-child(2) { width: 24%; } /* Judul */

        .si-tk-table th:nth-child(3),
        .si-tk-table td:nth-child(3) { width: 13%; } /* Kategori */

        .si-tk-table th:nth-child(4),
        .si-tk-table td:nth-child(4) { width: 16%; } /* Pelapor */

        .si-tk-table th:nth-child(5),
        .si-tk-table td:nth-child(5) { width: 10%; } /* Prioritas */

        .si-tk-table th:nth-child(6),
        .si-tk-table td:nth-child(6) { width: 10%; } /* Status */

        .si-tk-table th:nth-child(7),
        .si-tk-table td:nth-child(7) { width: 15%; } /* Aksi */

                /* Kalau admin (8 kolom — ada Petugas di kolom 5) */
        .si-tk-table.is-admin th:nth-child(1),
        .si-tk-table.is-admin td:nth-child(1) { width: 10%; }

        .si-tk-table.is-admin th:nth-child(2),
        .si-tk-table.is-admin td:nth-child(2) { width: 17%; }

        .si-tk-table.is-admin th:nth-child(3),
        .si-tk-table.is-admin td:nth-child(3) { width: 11%; }

        .si-tk-table.is-admin th:nth-child(4),
        .si-tk-table.is-admin td:nth-child(4) { width: 13%; }

        .si-tk-table.is-admin th:nth-child(5),
        .si-tk-table.is-admin td:nth-child(5) { width: 13%; }

        .si-tk-table.is-admin th:nth-child(6),
        .si-tk-table.is-admin td:nth-child(6) { width: 8%; }

        .si-tk-table.is-admin th:nth-child(7),
        .si-tk-table.is-admin td:nth-child(7) { width: 8%; }

        .si-tk-table.is-admin th:nth-child(8),
        .si-tk-table.is-admin td:nth-child(8) { width: 20%; } 

        .si-tk-number {
            display: inline-block;
            max-width: 100%;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            font-weight: 700;
            color: var(--ink-900);
            background: var(--ink-100);
            padding: 4px 7px;
            border-radius: 6px;
            letter-spacing: -0.2px;
            white-space: nowrap;
            overflow-wrap: normal;
        }

        .si-tk-title-cell {
            font-weight: 600;
            color: var(--ink-900);
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.45;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }

        .si-tk-user {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            line-height: 1.4;
        }

        .si-tk-user-name {
            min-width: 0;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .si-tk-user-avatar {
            flex-shrink: 0;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: var(--sihelp-green-light);
            color: var(--sihelp-green);
            font-size: 11px;
            font-weight: 800;
        }

        /* Badges */

        .si-tk-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            max-width: 100%;
            padding: 4px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            white-space: nowrap;
            text-align: center;
            line-height: 1.3;
        }

        .si-tk-badge::before {
            content: "";
            flex-shrink: 0;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-tk-badge[data-status="baru"]         { background: #eff6ff; color: #2563eb; }
        .si-tk-badge[data-status="diverifikasi"] { background: #f5f3ff; color: #7c3aed; }
        .si-tk-badge[data-status="diproses"]     { background: #fffbeb; color: #d97706; }
        .si-tk-badge[data-status="menunggu"]     { background: #fef3c7; color: #b45309; }
        .si-tk-badge[data-status="selesai"]      { background: #ecfdf5; color: #059669; }
        .si-tk-badge[data-status="ditutup"]      { background: var(--ink-100); color: var(--ink-500); }

        .si-tk-badge[data-priority="rendah"] { background: var(--ink-100); color: var(--ink-500); }
        .si-tk-badge[data-priority="sedang"] { background: #eff6ff; color: #2563eb; }
        .si-tk-badge[data-priority="tinggi"] { background: #fff7ed; color: #ea580c; }
        .si-tk-badge[data-priority="kritis"] { background: #fef2f2; color: #dc2626; }

        .si-tk-badge[data-priority="kritis"]::before {
            animation: si-pulse-red 1.6s ease-out infinite;
        }

        @keyframes si-pulse-red {
            0%   { transform: scale(0.9); opacity: 0.9; }
            50%  { transform: scale(1.5); opacity: 0.4; }
            100% { transform: scale(0.9); opacity: 0.9; }
        }

        /* Action */

        .si-tk-view {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 7px 9px;
            border-radius: 9px;
            background: var(--LOKABAR-green-light);
            color: var(--LOKABAR-green);
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s var(--ease);
        }

        .si-tk-view:hover {
            background: var(--LOKABAR-green);
            color: white;
            transform: translateX(2px);
        }

        .si-tk-view svg {
            width: 12px;
            height: 12px;
        }

        /* ============================================
           ACTIONS CELL — View + Delete (Admin)
        ============================================ */

        .si-tk-actions {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            justify-content: center;
            flex-wrap: nowrap;
        }

        .si-tk-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 7px 9px;
            border-radius: 9px;
            border: 1px solid rgba(220, 38, 38, 0.25);
            background: var(--danger-light);
            color: var(--danger);
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s var(--ease);
        }

        .si-tk-delete:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
            transform: translateX(2px);
        }

        .si-tk-delete svg {
            width: 12px;
            height: 12px;
        }

        /* ============================================
           MOBILE CARD LIST
        ============================================ */

        .si-tk-cards {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        @media (min-width: 768px) {
            .si-tk-cards {
                display: none;
            }
        }

        .si-tk-card {
            position: relative;
            display: block;
            padding: 16px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            text-decoration: none;
            color: inherit;
            transition: all 0.2s var(--ease);
            overflow: hidden;
        }

        .si-tk-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
            background: var(--accent, var(--sihelp-green));
        }

        .si-tk-card[data-priority="rendah"] { --accent: var(--ink-300); }
        .si-tk-card[data-priority="sedang"] { --accent: #3b82f6; }
        .si-tk-card[data-priority="tinggi"] { --accent: #ea580c; }
        .si-tk-card[data-priority="kritis"] { --accent: #dc2626; }

        .si-tk-card:active {
            transform: scale(0.985);
            background: var(--ink-50);
        }

        .si-tk-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .si-tk-card-number {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 10.5px;
            font-weight: 700;
            color: var(--ink-600);
            background: var(--ink-100);
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: -0.2px;
            white-space: nowrap;
        }

        .si-tk-card-badges {
            display: flex;
            gap: 5px;
            flex-shrink: 0;
        }

        .si-tk-card-badges .si-tk-badge {
            font-size: 9.5px;
            padding: 3px 8px;
        }

        .si-tk-card-title {
            margin: 0 0 10px;
            font-size: 14.5px;
            font-weight: 700;
            color: var(--ink-900);
            line-height: 1.4;
            letter-spacing: -0.2px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .si-tk-card-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 12px;
            color: var(--ink-500);
        }

        .si-tk-card-meta-row {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }

        .si-tk-card-meta-row svg {
            flex-shrink: 0;
            width: 13px;
            height: 13px;
            color: var(--ink-400);
        }

        .si-tk-card-meta-row strong {
            color: var(--ink-700);
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            min-width: 0;
        }

        .si-tk-card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed var(--ink-200);
        }

        .si-tk-card-cta {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            font-weight: 700;
            color: var(--LOKABAR-green);
        }

        .si-tk-card-cta svg {
            width: 12px;
            height: 12px;
        }

        .si-tk-card-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid rgba(220, 38, 38, 0.25);
            background: var(--danger-light);
            color: var(--danger);
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s var(--ease);
            position: relative;
            z-index: 2;
        }

        .si-tk-card-delete:hover,
        .si-tk-card-delete:active {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .si-tk-card-delete svg {
            width: 12px;
            height: 12px;
        }

        /* ============================================
           EMPTY STATE
        ============================================ */

        .si-tk-empty {
            padding: 60px 24px;
            text-align: center;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

        .si-tk-empty-icon {
            display: inline-flex;
            width: 72px;
            height: 72px;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
            background: var(--LOKABAR-green-light);
            color: var(--LOKABAR-green);
            margin-bottom: 18px;
        }

        .si-tk-empty-icon svg {
            width: 32px;
            height: 32px;
        }

        .si-tk-empty-title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--ink-800);
            letter-spacing: -0.3px;
        }

        .si-tk-empty-desc {
            margin: 8px auto 0;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--ink-400);
            max-width: 380px;
        }

        .si-tk-empty-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        /* ============================================
           FOOTER NOTE
        ============================================ */

        .si-tk-footnote {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-tk-footnote svg {
            width: 14px;
            height: 14px;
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

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ============================================
           RESPONSIVE
        ============================================ */

        @media (max-width: 1100px) {
            .si-tk-table thead th,
            .si-tk-table tbody td {
                padding-left: 8px;
                padding-right: 8px;
            }

            .si-tk-table thead th { font-size: 9.5px; }
            .si-tk-table tbody td { font-size: 11.5px; }
            .si-tk-number { font-size: 10px; }
            .si-tk-badge { font-size: 9.5px; padding: 4px 6px; }
            .si-tk-view { padding: 5px 7px; font-size: 10px; }
            .si-tk-view svg { width: 11px; height: 11px; }
            .si-tk-delete { padding: 5px 7px; font-size: 10px; }
            .si-tk-delete svg { width: 11px; height: 11px; }
            .si-tk-user-avatar { width: 22px; height: 22px; font-size: 10px; }
        }

        @media (max-width: 900px) {
            .si-tk-table thead th,
            .si-tk-table tbody td {
                padding-left: 6px;
                padding-right: 6px;
            }

            .si-tk-user { display: block; }
            .si-tk-user-avatar { display: none; }
        }

        @media (max-width: 767px) {
            .si-tickets { gap: 16px; }

            .si-tk-header {
                padding: 22px 20px;
                border-radius: 18px;
            }

            .si-tk-title { font-size: 22px; }
            .si-tk-desc { font-size: 13px; }

            .si-tk-action {
                width: 100%;
                padding: 12px 20px;
                font-size: 13.5px;
            }

            .si-tk-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .si-tk-sum {
                padding: 14px 16px;
                border-radius: 14px;
            }

            .si-tk-sum-label { font-size: 11.5px; }

            .si-tk-sum-icon {
                width: 32px;
                height: 32px;
                border-radius: 9px;
            }

            .si-tk-sum-icon svg {
                width: 16px;
                height: 16px;
            }

            .si-tk-sum-value {
                font-size: 22px;
                margin-top: 10px;
            }

            .si-tk-filter {
                padding: 16px;
                border-radius: 14px;
            }

            .si-tk-filter-head {
                font-size: 11px;
                letter-spacing: 1px;
            }

            .si-tk-filter-row {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .si-tk-field,
            .si-tk-field select,
            .si-tk-btn {
                width: 100%;
                min-width: 0;
            }

            .si-tk-field select {
                font-size: 14px;
                padding: 11px 36px 11px 14px;
            }

            .si-tk-btn {
                padding: 12px 18px;
                font-size: 14px;
            }

            .si-tk-active-filters {
                gap: 6px;
                margin-top: 12px;
                padding-top: 12px;
            }

            .si-tk-pill {
                font-size: 11px;
                padding: 4px 10px;
            }

            .si-tk-footnote {
                font-size: 12px;
            }
        }

        @media (max-width: 380px) {
            .si-tk-card-badges {
                flex-direction: column;
                align-items: flex-end;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-fade-up {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }

            .si-tickets * {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
    </style>

    {{-- =====================================================
         HEADER
    ====================================================== --}}

    <div class="si-tk-header si-fade-up">
        <div class="si-tk-header-inner">

            <div>
                <span class="si-tk-label">
                    <span class="si-tk-label-dot"></span>
                    Manajemen Tiket
                </span>

                <h1 class="si-tk-title">
                    Daftar Tiket
                </h1>

               <p class="si-tk-desc">
    @if ($role === 'petugas')
        Daftar tiket yang ditugaskan kepada Anda sebagai Petugas Helpdesk LOKABAR.
    @elseif ($role === 'pegawai')
        Pantau status tiket bantuan yang telah Anda buat di LOKABAR.
    @elseif ($role === 'admin')
        Kelola seluruh tiket Helpdesk LOKABAR dari semua pengguna.
    @else
        Kelola dan pantau tiket Helpdesk LOKABAR secara terstruktur.
    @endif
</p><h1 class="si-tk-title">
    @if ($role === 'petugas')
        Tiket Tugas Saya
    @elseif ($role === 'pegawai')
        Tiket Saya
    @elseif ($role === 'admin')
        Semua Tiket
    @else
        Daftar Tiket
    @endif
</h1>
            </div>

            @if ($role === 'pegawai')
                <a href="{{ route('tickets.create') }}" class="si-tk-action">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Buat Tiket
                </a>
            @endif

        </div>
    </div>

    {{-- =====================================================
         SUMMARY CARDS
    ====================================================== --}}

    <div class="si-tk-summary">

        <div class="si-tk-sum si-fade-up" data-color="slate" data-delay="1">
            <div class="si-tk-sum-head">
                <span class="si-tk-sum-label">Total Tiket</span>
                <span class="si-tk-sum-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M8 2v4"/>
                        <path d="M16 2v4"/>
                        <path d="M3 10h18"/>
                    </svg>
                </span>
            </div>
            <p class="si-tk-sum-value">{{ $summary['total'] }}</p>
        </div>

        <div class="si-tk-sum si-fade-up" data-color="blue" data-delay="1">
            <div class="si-tk-sum-head">
                <span class="si-tk-sum-label">Baru</span>
                <span class="si-tk-sum-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2v20"/>
                        <path d="M17 7l-5-5-5 5"/>
                    </svg>
                </span>
            </div>
            <p class="si-tk-sum-value">{{ $summary['baru'] }}</p>
        </div>

        <div class="si-tk-sum si-fade-up" data-color="amber" data-delay="2">
            <div class="si-tk-sum-head">
                <span class="si-tk-sum-label">Diproses</span>
                <span class="si-tk-sum-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </span>
            </div>
            <p class="si-tk-sum-value">{{ $summary['diproses'] }}</p>
        </div>

        <div class="si-tk-sum si-fade-up" data-color="green" data-delay="2">
            <div class="si-tk-sum-head">
                <span class="si-tk-sum-label">Selesai</span>
                <span class="si-tk-sum-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </div>
            <p class="si-tk-sum-value">{{ $summary['selesai'] }}</p>
        </div>

    </div>

    {{-- =====================================================
         FILTER PANEL
    ====================================================== --}}

    <form
        method="GET"
        action="{{ route('tickets.index') }}"
        class="si-tk-filter si-fade-up"
        data-delay="1"
    >

        <div class="si-tk-filter-head">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
            </svg>
            Filter Pencarian
        </div>

        <div class="si-tk-filter-row">

            <div class="si-tk-field">
                <label for="status" class="si-tk-field-label">Status</label>
                <select id="status" name="status" onchange="this.form.submit()">
                    <option value="" @selected(!$statusFilter)>Semua Status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="si-tk-field">
                <label for="priority" class="si-tk-field-label">Prioritas</label>
                <select id="priority" name="priority" onchange="this.form.submit()">
                    <option value="" @selected(!$priorityFilter)>Semua Prioritas</option>
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" @selected($priorityFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="si-tk-btn is-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                Terapkan
            </button>

            @if ($statusFilter || $priorityFilter)
                <a href="{{ route('tickets.index') }}" class="si-tk-btn is-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Reset
                </a>
            @endif

        </div>

        @if ($statusFilter || $priorityFilter)
            <div class="si-tk-active-filters">
                <span class="si-tk-active-label">Filter aktif:</span>
                @if ($statusFilter)
                    <span class="si-tk-pill">Status: {{ $statuses[$statusFilter] ?? $statusFilter }}</span>
                @endif
                @if ($priorityFilter)
                    <span class="si-tk-pill">Prioritas: {{ $priorities[$priorityFilter] ?? $priorityFilter }}</span>
                @endif
            </div>
        @endif

    </form>

    {{-- =====================================================
         TABLE / CARDS / EMPTY
    ====================================================== --}}

    @if ($tickets->count())

        {{-- ===== DESKTOP: TABLE ===== --}}
        <div class="si-tk-table-wrap si-fade-up" data-delay="2">

            <table class="si-tk-table {{ $isAdmin ? 'is-admin' : '' }}">

                <thead>
                    <tr>
                        <th>No. Tiket</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Pelapor</th>
                        @if ($role !== 'pegawai')
                            <th>Petugas</th>
                        @endif
                        <th class="is-center">Prioritas</th>
                        <th class="is-center">Status</th>
                        <th class="is-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($tickets as $ticket)

                        @php
                            $statusKey = in_array($ticket->status, ['baru','diverifikasi','diproses','menunggu','selesai','ditutup'])
                                ? $ticket->status : 'baru';
                            $priorityKey = in_array($ticket->priority, ['rendah','sedang','tinggi','kritis'])
                                ? $ticket->priority : 'sedang';
                            $initial = strtoupper(substr($ticket->user->name ?? '?', 0, 1));
                        @endphp

                        <tr>
                            <td>
                                <span class="si-tk-number">{{ $ticket->ticket_number }}</span>
                            </td>
                            <td>
                                <div class="si-tk-title-cell" title="{{ $ticket->title }}">
                                    {{ $ticket->title }}
                                </div>
                            </td>
                            <td>{{ $ticket->category->name ?? '-' }}</td>
                            <td>
                                <span class="si-tk-user">
                                    <span class="si-tk-user-avatar">{{ $initial }}</span>
                                    <span class="si-tk-user-name">{{ $ticket->user->name ?? '-' }}</span>
                                </span>
                            </td>
                            @if ($role !== 'pegawai')
                                <td>{{ $ticket->assignedTo->name ?? 'Belum ditugaskan' }}</td>
                            @endif
                            <td class="is-center">
                                <span class="si-tk-badge" data-priority="{{ $priorityKey }}">
                                    {{ $priorities[$ticket->priority] ?? ucfirst($ticket->priority) }}
                                </span>
                            </td>
                            <td class="is-center">
                                <span class="si-tk-badge" data-status="{{ $statusKey }}">
                                    {{ $statuses[$ticket->status] ?? ucfirst($ticket->status) }}
                                </span>
                            </td>
                            <td class="is-center">
                                <div class="si-tk-actions">

                                    <a href="{{ route('tickets.show', $ticket) }}" class="si-tk-view">
                                        Lihat
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12"/>
                                            <polyline points="12 5 19 12 12 19"/>
                                        </svg>
                                    </a>

                                    @if ($isAdmin)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.tickets.destroy', $ticket) }}"
                                            onsubmit="return confirm('Yakin ingin menghapus tiket {{ $ticket->ticket_number }}? Tindakan ini tidak bisa dibatalkan.');"
                                            style="display:inline;"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="si-tk-delete" title="Hapus tiket">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                                                    <path d="M10 11v6"/>
                                                    <path d="M14 11v6"/>
                                                    <path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
                                                </svg>
                                                Hapus
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @endforeach
                </tbody>

            </table>

        </div>

        {{-- ===== MOBILE: CARD LIST ===== --}}
        <div class="si-tk-cards si-fade-up" data-delay="2">

            @foreach ($tickets as $ticket)

                @php
                    $statusKey = in_array($ticket->status, ['baru','diverifikasi','diproses','menunggu','selesai','ditutup'])
                        ? $ticket->status : 'baru';
                    $priorityKey = in_array($ticket->priority, ['rendah','sedang','tinggi','kritis'])
                        ? $ticket->priority : 'sedang';
                @endphp

                <div class="si-tk-card" data-priority="{{ $priorityKey }}">

                    <a href="{{ route('tickets.show', $ticket) }}" style="display:block;color:inherit;text-decoration:none;">

                        <div class="si-tk-card-head">

                            <span class="si-tk-card-number">
                                {{ $ticket->ticket_number }}
                            </span>

                            <div class="si-tk-card-badges">
                                <span class="si-tk-badge" data-priority="{{ $priorityKey }}">
                                    {{ $priorities[$ticket->priority] ?? ucfirst($ticket->priority) }}
                                </span>
                                <span class="si-tk-badge" data-status="{{ $statusKey }}">
                                    {{ $statuses[$ticket->status] ?? ucfirst($ticket->status) }}
                                </span>
                            </div>

                        </div>

                        <h3 class="si-tk-card-title">
                            {{ $ticket->title }}
                        </h3>

                        <div class="si-tk-card-meta">

                            <div class="si-tk-card-meta-row">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                                </svg>
                                <strong>{{ $ticket->category->name ?? 'Tanpa kategori' }}</strong>
                            </div>

                            <div class="si-tk-card-meta-row">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                <strong>{{ $ticket->user->name ?? '-' }}</strong>
                            </div>

                            @if ($role !== 'pegawai')
                                <div class="si-tk-card-meta-row">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                        <circle cx="8.5" cy="7" r="4"/>
                                        <line x1="20" y1="8" x2="20" y2="14"/>
                                        <line x1="23" y1="11" x2="17" y2="11"/>
                                    </svg>
                                    <strong>{{ $ticket->assignedTo->name ?? 'Belum ditugaskan' }}</strong>
                                </div>
                            @endif

                        </div>

                    </a>

                    <div class="si-tk-card-foot">

                        <a href="{{ route('tickets.show', $ticket) }}" class="si-tk-card-cta">
                            Lihat Detail
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>

                        @if ($isAdmin)
                            <form
                                method="POST"
                                action="{{ route('admin.tickets.destroy', $ticket) }}"
                                onsubmit="return confirm('Yakin ingin menghapus tiket {{ $ticket->ticket_number }}? Tindakan ini tidak bisa dibatalkan.');"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="si-tk-card-delete">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6"/>
                                        <path d="M14 11v6"/>
                                        <path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                    Hapus
                                </button>
                            </form>
                        @endif

                    </div>

                </div>

            @endforeach

        </div>

        <div class="si-tk-footnote si-fade-up" data-delay="3">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
            Menampilkan {{ $tickets->count() }} tiket{{ ($statusFilter || $priorityFilter) ? ' sesuai filter yang aktif' : '' }}.
        </div>

    @else

        <div class="si-tk-empty si-fade-up" data-delay="2">

            <div class="si-tk-empty-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                    <polyline points="22,6 12,13 2,6"/>
                </svg>
            </div>

            <h3 class="si-tk-empty-title">
                @if ($statusFilter || $priorityFilter)
                    Tidak ada tiket yang sesuai
                @else
                    Belum ada tiket
                @endif
            </h3>

            <p class="si-tk-empty-desc">
                @if ($statusFilter || $priorityFilter)
                    Coba ubah atau reset filter untuk melihat tiket lainnya.
                @else
                    Tiket yang Anda buat akan muncul di sini.
                    Buat tiket baru jika membutuhkan bantuan dari tim IT.
                @endif
            </p>

            <div class="si-tk-empty-actions">
                @if ($statusFilter || $priorityFilter)
                    <a href="{{ route('tickets.index') }}" class="si-tk-btn is-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="1 4 1 10 7 10"/>
                            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                        </svg>
                        Reset Filter
                    </a>
                @elseif ($role === 'pegawai')
                    <a href="{{ route('tickets.create') }}" class="si-tk-btn is-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Buat Tiket Pertama
                    </a>
                @endif
            </div>

        </div>

    @endif

</div>

</x-layouts::app>