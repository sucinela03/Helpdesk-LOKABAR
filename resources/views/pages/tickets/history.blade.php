<x-layouts::app :title="'Riwayat Tiket'">

@php
    $user = auth()->user();

    $statusFilter = request('status');
    $dateFrom = request('date_from');
    $dateTo = request('date_to');

    $completionStatuses = $statusFilter
        ? [$statusFilter]
        : ['selesai', 'ditutup'];

    $query = \App\Models\Ticket::with([
        'category',
        'assignedTo',
        'histories',
    ])
        ->where('user_id', $user->id)
        ->whereIn('status', ['selesai', 'ditutup']);

    if ($dateFrom || $dateTo) {
        $query->whereHas('histories', function ($historyQuery) use (
            $completionStatuses,
            $dateFrom,
            $dateTo
        ) {
            $historyQuery
                ->whereIn('new_status', $completionStatuses)
                ->when($dateFrom, function ($q) use ($dateFrom) {
                    $q->whereDate('created_at', '>=', $dateFrom);
                })
                ->when($dateTo, function ($q) use ($dateTo) {
                    $q->whereDate('created_at', '<=', $dateTo);
                });
        });
    }

    $tickets = $query->latest()->get();

    $statuses = [
        'selesai' => 'Selesai',
        'ditutup' => 'Ditutup',
    ];

    // Stats
    $totalSelesai = $tickets->where('status', 'selesai')->count();
    $totalDitutup = $tickets->where('status', 'ditutup')->count();
@endphp

<div class="si-history">

    <style>
        .si-history {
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

        .si-history * { box-sizing: border-box; }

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

        .si-hero-action svg { width: 16px; height: 16px; }

        /* ============================================
           FILTER PANEL
        ============================================ */

        .si-filter {
            padding: 18px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

        .si-filter-head {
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

        .si-filter-head svg {
            width: 14px;
            height: 14px;
        }

        .si-filter-row {
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .si-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 180px;
            flex: 1;
        }

        .si-field-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--ink-600);
        }

        .si-input,
        .si-select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--ink-200);
            border-radius: 10px;
            background: white;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--ink-700);
            transition: all 0.2s var(--ease);
        }

        .si-input:focus,
        .si-select:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
        }

        .si-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 14px;
            padding-right: 34px;
            cursor: pointer;
        }

        .si-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 18px;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s var(--ease);
        }

        .si-btn svg { width: 15px; height: 15px; }

        .si-btn.is-primary {
            background: var(--green);
            color: white;
            box-shadow: 0 4px 12px rgba(41,140,55,0.2);
        }

        .si-btn.is-primary:hover {
            background: var(--green-dark);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(41,140,55,0.3);
        }

        .si-btn.is-ghost {
            background: var(--ink-100);
            color: var(--ink-600);
        }

        .si-btn.is-ghost:hover {
            background: var(--ink-200);
            color: var(--ink-800);
        }

        /* ============================================
           TABLE
        ============================================ */

        .si-table-wrap {
            overflow-x: auto;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

        .si-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .si-table thead th {
            padding: 14px 18px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: var(--ink-400);
            background: var(--ink-50);
            border-bottom: 1px solid var(--ink-200);
            white-space: nowrap;
        }

        .si-table thead th.is-center {
            text-align: center;
        }

        .si-table tbody tr {
            transition: background 0.15s var(--ease);
        }

        .si-table tbody tr:hover {
            background: var(--ink-50);
        }

        .si-table tbody td {
            padding: 14px 18px;
            font-size: 13.5px;
            color: var(--ink-700);
            border-bottom: 1px solid var(--ink-100);
            vertical-align: middle;
        }

        .si-table tbody tr:last-child td {
            border-bottom: none;
        }

        .si-table tbody td.is-center {
            text-align: center;
        }

        .si-number {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ink-900);
            background: var(--ink-100);
            padding: 4px 8px;
            border-radius: 6px;
            letter-spacing: -0.2px;
            white-space: nowrap;
        }

        .si-title-cell {
            font-weight: 600;
            color: var(--ink-900);
            max-width: 320px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Badges */
        .si-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .si-badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-badge[data-status="selesai"] {
            background: #ecfdf5;
            color: #059669;
        }

        .si-badge[data-status="ditutup"] {
            background: var(--ink-100);
            color: var(--ink-500);
        }

        .si-badge[data-priority="rendah"] {
            background: var(--ink-100);
            color: var(--ink-500);
        }

        .si-badge[data-priority="sedang"] {
            background: #eff6ff;
            color: #2563eb;
        }

        .si-badge[data-priority="tinggi"] {
            background: #fff7ed;
            color: #ea580c;
        }

        .si-badge[data-priority="kritis"] {
            background: #fef2f2;
            color: #dc2626;
        }

        /* View button */
        .si-view {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 14px;
            border-radius: 9px;
            background: var(--green-light);
            color: var(--green);
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s var(--ease);
        }

        .si-view:hover {
            background: var(--green);
            color: white;
            transform: translateX(2px);
        }

        .si-view svg {
            width: 13px;
            height: 13px;
        }

        /* Empty */
        .si-empty {
            padding: 60px 24px;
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

        .si-empty-icon svg {
            width: 32px;
            height: 32px;
        }

        .si-empty-title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--ink-800);
        }

        .si-empty-desc {
            margin: 8px auto 0;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--ink-400);
            max-width: 380px;
        }

        /* Footnote */
        .si-footnote {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-footnote svg {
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

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-history * {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        @media (max-width: 640px) {
            .si-hero { padding: 22px 20px; }
            .si-filter { padding: 14px 16px; }
            .si-field { min-width: 140px; }
            .si-btn { width: 100%; }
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
                    Riwayat
                </span>

                <h1 class="si-hero-title">
                    Riwayat Tiket Saya
                </h1>

                <p class="si-hero-desc">
                    Lihat riwayat tiket yang pernah Anda buat dan sudah selesai atau ditutup.
                </p>

                <div class="si-hero-chips">
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <strong>{{ $totalSelesai }}</strong> Selesai
                    </span>
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <strong>{{ $totalDitutup }}</strong> Ditutup
                    </span>
                </div>
            </div>

            <a href="{{ route('tickets.index') }}" class="si-hero-action">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Kembali
            </a>

        </div>
    </div>


    {{-- =====================================================
         FILTER
    ====================================================== --}}
    <form
        method="GET"
        action="{{ route('tickets.history') }}"
        class="si-filter si-fade-up"
        data-delay="1"
    >
        <div class="si-filter-head">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
            </svg>
            Filter Pencarian
        </div>

        <div class="si-filter-row">

            <div class="si-field">
                <label for="status" class="si-field-label">Status</label>
                <select id="status" name="status" class="si-select">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="si-field">
                <label for="date_from" class="si-field-label">Dari Tanggal</label>
                <input
                    id="date_from"
                    type="date"
                    name="date_from"
                    value="{{ $dateFrom }}"
                    class="si-input"
                >
            </div>

            <div class="si-field">
                <label for="date_to" class="si-field-label">Sampai Tanggal</label>
                <input
                    id="date_to"
                    type="date"
                    name="date_to"
                    value="{{ $dateTo }}"
                    class="si-input"
                >
            </div>

            <button type="submit" class="si-btn is-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                Terapkan
            </button>

            @if ($statusFilter || $dateFrom || $dateTo)
                <a href="{{ route('tickets.history') }}" class="si-btn is-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Reset
                </a>
            @endif

        </div>
    </form>


    {{-- =====================================================
         TABLE
    ====================================================== --}}
    @if ($tickets->count())

        <div class="si-table-wrap si-fade-up" data-delay="2">
            <table class="si-table">
                <thead>
                    <tr>
                        <th>No. Tiket</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th class="is-center">Prioritas</th>
                        <th class="is-center">Status</th>
                        <th>Selesai Pada</th>
                        <th class="is-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($tickets as $ticket)

                        @php
                            $completionHistory = $ticket->histories
                                ->whereIn('new_status', ['selesai', 'ditutup'])
                                ->sortByDesc('created_at')
                                ->first();

                            $completedAt = $completionHistory?->created_at;

                            $priorityKey = in_array($ticket->priority, ['rendah', 'sedang', 'tinggi', 'kritis'])
                                ? $ticket->priority
                                : 'sedang';

                            $statusKey = in_array($ticket->status, ['selesai', 'ditutup'])
                                ? $ticket->status
                                : 'selesai';
                        @endphp

                        <tr>
                            <td>
                                <span class="si-number">{{ $ticket->ticket_number }}</span>
                            </td>

                            <td>
                                <div class="si-title-cell" title="{{ $ticket->title }}">
                                    {{ $ticket->title }}
                                </div>
                            </td>

                            <td>{{ $ticket->category?->name ?? '—' }}</td>

                            <td class="is-center">
                                <span class="si-badge" data-priority="{{ $priorityKey }}">
                                    {{ ucfirst($ticket->priority ?? '-') }}
                                </span>
                            </td>

                            <td class="is-center">
                                <span class="si-badge" data-status="{{ $statusKey }}">
                                    {{ ucfirst($ticket->status) }}
                                </span>
                            </td>

                            <td>
                                @if ($completedAt)
                                    <div style="font-weight:600;color:var(--ink-900);">
                                        {{ $completedAt->format('d/m/Y') }}
                                    </div>
                                    <div style="font-size:11.5px;color:var(--ink-400);margin-top:2px;">
                                        {{ $completedAt->format('H:i') }} · {{ $completedAt->diffForHumans() }}
                                    </div>
                                @else
                                    <span style="color:var(--ink-300);">—</span>
                                @endif
                            </td>

                            <td class="is-center">
                                <a href="{{ route('tickets.show', $ticket) }}" class="si-view">
                                    Lihat
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                        <polyline points="12 5 19 12 12 19"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>

                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="si-footnote si-fade-up" data-delay="3">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
            Menampilkan {{ $tickets->count() }} tiket
            {{ ($statusFilter || $dateFrom || $dateTo) ? ' sesuai filter yang aktif' : '' }}.
        </div>

    @else

        <div class="si-table-wrap si-fade-up" data-delay="2">
            <div class="si-empty">
                <div class="si-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
                <h3 class="si-empty-title">
                    @if ($statusFilter || $dateFrom || $dateTo)
                        Tidak ada tiket yang sesuai
                    @else
                        Belum ada riwayat tiket
                    @endif
                </h3>
                <p class="si-empty-desc">
                    @if ($statusFilter || $dateFrom || $dateTo)
                        Coba ubah atau reset filter untuk melihat riwayat tiket lainnya.
                    @else
                        Tiket yang sudah selesai atau ditutup akan muncul di sini.
                    @endif
                </p>
            </div>
        </div>

    @endif

</div>

</x-layouts::app>