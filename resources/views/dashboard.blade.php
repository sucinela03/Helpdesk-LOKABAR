@php
use App\Models\Ticket;
use App\Models\KnowledgeArticle;
use Carbon\Carbon;

$user = auth()->user();
$role = $user->role?->slug;

// ============================================
// FILTER PERIODE
// ============================================
$periodType = request('period', 'all');
$periodMonth = (int) request('month', now()->month);
$periodYear = (int) request('year', now()->year);
$dateFrom = request('date_from');
$dateTo = request('date_to');

// ============================================
// QUERY BASE (per role)
// ============================================
$queryBase = match($role) {
    'admin' => Ticket::query(),
    'petugas' => Ticket::where('assigned_to', $user->id),
    default => Ticket::where('user_id', $user->id),
};

// ============================================
// APPLY FILTER PERIODE
// ============================================
$dateStart = null;
$dateEnd = null;
$periodLabel = 'Semua Waktu';

if ($periodType === 'month') {
    $dateStart = Carbon::create($periodYear, $periodMonth, 1)->startOfMonth();
    $dateEnd = $dateStart->copy()->endOfMonth();
    $periodLabel = $dateStart->translatedFormat('F Y');
} elseif ($periodType === 'year') {
    $dateStart = Carbon::create($periodYear, 1, 1)->startOfYear();
    $dateEnd = $dateStart->copy()->endOfYear();
    $periodLabel = 'Tahun ' . $periodYear;
} elseif ($periodType === 'custom' && ($dateFrom || $dateTo)) {
    $dateStart = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : null;
    $dateEnd = $dateTo ? Carbon::parse($dateTo)->endOfDay() : null;
    $periodLabel = ($dateFrom ? Carbon::parse($dateFrom)->format('d M Y') : '...')
        . ' — ' .
        ($dateTo ? Carbon::parse($dateTo)->format('d M Y') : '...');
}

$filteredQuery = (clone $queryBase)
    ->when($dateStart, fn($q) => $q->where('created_at', '>=', $dateStart))
    ->when($dateEnd, fn($q) => $q->where('created_at', '<=', $dateEnd));

// ============================================
// STATISTIK UTAMA
// ============================================
$totalTiket = (clone $filteredQuery)->count();
$tiketBaru = (clone $filteredQuery)->where('status', 'baru')->count();
$tiketDiproses = (clone $filteredQuery)->whereIn('status', ['diverifikasi', 'diproses', 'menunggu'])->count();
$tiketSelesai = (clone $filteredQuery)->whereIn('status', ['selesai', 'ditutup'])->count();

// ============================================
// JUDUL
// ============================================
if ($role === 'admin') {
    $judul = 'Dashboard Admin';
    $deskripsi = 'Ringkasan aktivitas dan layanan LOKABAR.';
} elseif ($role === 'petugas') {
    $judul = 'Dashboard Petugas';
    $deskripsi = 'Pantau dan kelola tiket yang ditugaskan kepada Anda.';
} elseif ($role === 'pegawai') {
    $judul = 'Dashboard Pegawai';
    $deskripsi = 'Pantau permintaan layanan dan status tiket Anda.';
} else {
    $judul = 'Dashboard';
    $deskripsi = 'Selamat datang di LOKABAR.';
}

// ============================================
// GREETING
// ============================================
$hour = now()->hour;
$greeting = match(true) {
    $hour < 11 => 'Selamat pagi',
    $hour < 15 => 'Selamat siang',
    $hour < 19 => 'Selamat sore',
    default => 'Selamat malam',
};
$tanggalHariIni = now()->translatedFormat('l, d F Y');

// ============================================
// CHART DINAMIS
// ============================================
$chartLabels = [];
$chartData = [];

if ($periodType === 'month') {
    $daysInMonth = Carbon::create($periodYear, $periodMonth, 1)->daysInMonth;
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $day = Carbon::create($periodYear, $periodMonth, $d);
        $chartLabels[] = $day->format('d');
        $chartData[] = (clone $queryBase)->whereDate('created_at', $day->toDateString())->count();
    }
} elseif ($periodType === 'year') {
    for ($m = 1; $m <= 12; $m++) {
        $month = Carbon::create($periodYear, $m, 1);
        $chartLabels[] = $month->translatedFormat('M');
        $chartData[] = (clone $queryBase)
            ->whereYear('created_at', $periodYear)
            ->whereMonth('created_at', $m)
            ->count();
    }
} elseif ($periodType === 'custom' && $dateStart && $dateEnd) {
    $diffDays = $dateStart->diffInDays($dateEnd);
    $step = max(1, ceil($diffDays / 30));

    for ($d = 0; $d <= $diffDays; $d += $step) {
        $day = $dateStart->copy()->addDays($d);
        $chartLabels[] = $day->format('d M');
        $chartData[] = (clone $queryBase)->whereDate('created_at', $day->toDateString())->count();
    }
} else {
    for ($i = 11; $i >= 0; $i--) {
        $month = now()->subMonths($i);
        $chartLabels[] = $month->translatedFormat('M Y');
        $chartData[] = (clone $queryBase)
            ->whereYear('created_at', $month->year)
            ->whereMonth('created_at', $month->month)
            ->count();
    }
}

$chartMax = max($chartData) ?: 1;
$chartTitle = match($periodType) {
    'month' => 'Aktivitas Harian · ' . $periodLabel,
    'year' => 'Aktivitas Bulanan · ' . $periodLabel,
    'custom' => 'Aktivitas · ' . $periodLabel,
    default => 'Aktivitas 12 Bulan Terakhir',
};

// ============================================
// PROGRESS & DISTRIBUSI STATUS
// ============================================
$persenSelesai = $totalTiket > 0 ? round(($tiketSelesai / $totalTiket) * 100) : 0;

// Distribusi status untuk donut chart
$statusDist = (clone $filteredQuery)
    ->select('status', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
    ->groupBy('status')
    ->pluck('total', 'status')
    ->toArray();

$statusLabels = [
    'baru' => 'Baru',
    'diverifikasi' => 'Diverifikasi',
    'diproses' => 'Diproses',
    'menunggu' => 'Menunggu',
    'selesai' => 'Selesai',
    'ditutup' => 'Ditutup',
];

$statusColors = [
    'baru' => '#2563EB',
    'diverifikasi' => '#7C3AED',
    'diproses' => '#EAB308',
    'menunggu' => '#737373',
    'selesai' => '#00923F',
    'ditutup' => '#1F1A17',
];

// Hitung total untuk distribusi (hanya status yang valid)
$statusTotal = 0;
$statusData = [];
foreach ($statusLabels as $key => $label) {
    $count = (int) ($statusDist[$key] ?? 0);
    $statusData[$key] = [
        'label' => $label,
        'count' => $count,
        'color' => $statusColors[$key],
    ];
    $statusTotal += $count;
}

// Hitung sudut untuk donut (SVG)
$donutRadius = 54;
$donutCircumference = 2 * pi() * $donutRadius;
$donutSegments = [];
$currentOffset = 0;

foreach ($statusData as $key => $data) {
    if ($statusTotal > 0 && $data['count'] > 0) {
        $percentage = $data['count'] / $statusTotal;
        $dashLength = $percentage * $donutCircumference;
        $donutSegments[] = [
            'key' => $key,
            'label' => $data['label'],
            'count' => $data['count'],
            'color' => $data['color'],
            'dash' => $dashLength,
            'offset' => $currentOffset,
            'percentage' => round($percentage * 100),
        ];
        $currentOffset += $dashLength;
    }
}

// ============================================
// TIKET TERBARU
// ============================================
$tiketTerbaru = (clone $filteredQuery)
    ->latest()
    ->take(5)
    ->get();

// ============================================
// ARTIKEL
// ============================================
$artikelTerbaru = KnowledgeArticle::where('is_active', true)
    ->latest()
    ->take(3)
    ->get();

// ============================================
// ACTIVITY FEED
// ============================================
$activities = (clone $filteredQuery)
    ->latest('updated_at')
    ->take(6)
    ->get()
    ->map(function ($t) {
        return [
            'title' => $t->title ?? $t->subject ?? 'Tiket #' . $t->id,
            'status' => $t->status,
            'time' => $t->updated_at,
            'id' => $t->id,
        ];
    });
@endphp

<x-layouts::app :title="$judul">

<div class="si-dash">

    <style>
        .si-dash {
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
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-xs: 0 1px 2px rgba(11, 18, 32, 0.04);
            --shadow-md: 0 10px 30px rgba(11, 18, 32, 0.08);
            --ease: cubic-bezier(0.22, 1, 0.36, 1);
            --ease-bounce: cubic-bezier(0.34, 1.56, 0.64, 1);
            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
        }

        .si-dash * { box-sizing: border-box; }

        /* HERO */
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

        .si-hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .si-hero-inner { flex-direction: row; align-items: center; }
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
        }

        .si-hero-label-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-hero-title {
            margin: 14px 0 0;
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

        .si-hero-date {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 12px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(0,0,0,0.15);
            font-size: 12px;
            font-weight: 600;
        }

        .si-hero-date svg { width: 13px; height: 13px; }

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
        }

        .si-chip svg { width: 13px; height: 13px; color: #a7f3c0; }
        .si-chip strong { font-weight: 800; }

        .si-hero-action {
            display: inline-flex;
            align-items: center;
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
        }

        .si-hero-action svg { width: 16px; height: 16px; }

        /* FILTER */
        .si-filter {
            padding: 16px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

        .si-filter-head {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--ink-400);
        }

        .si-filter-head svg { width: 14px; height: 14px; }

        .si-filter-row {
            display: flex;
            gap: 10px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .si-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 160px;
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
           STATS — MODERN REDESIGN (SAMA DENGAN LAPORAN)
        ============================================ */
        .si-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .si-stat {
            position: relative;
            display: flex;
            flex-direction: column;
            min-height: 170px;
            padding: 22px;
            border-radius: 22px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, .06);
            box-shadow:
                0 1px 2px rgba(15, 23, 42, .04),
                0 8px 24px rgba(15, 23, 42, .06);
            overflow: hidden;
            isolation: isolate;
            transition:
                transform .35s var(--ease),
                box-shadow .35s var(--ease),
                border-color .35s var(--ease);
            text-decoration: none;
            color: inherit;
        }

        .si-stat::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent) 0%, var(--accent-soft) 100%);
            opacity: .9;
        }

        .si-stat::after {
            content: "";
            position: absolute;
            width: 160px;
            height: 160px;
            right: -60px;
            bottom: -70px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--accent-bg) 0%, transparent 70%);
            opacity: .85;
            z-index: -1;
            transition: transform .5s var(--ease);
        }

        .si-stat:hover {
            transform: translateY(-6px);
            box-shadow:
                0 2px 4px rgba(15, 23, 42, .05),
                0 18px 40px rgba(15, 23, 42, .12);
            border-color: var(--accent);
        }

        .si-stat:hover::after {
            transform: scale(1.25);
        }

        .si-stat[data-color="slate"] { --accent: #334155; --accent-soft: #64748b; --accent-bg: #e2e8f0; --accent-fg: #334155; }
        .si-stat[data-color="blue"]  { --accent: #2563eb; --accent-soft: #60a5fa; --accent-bg: #dbeafe; --accent-fg: #1d4ed8; }
        .si-stat[data-color="amber"] { --accent: #f59e0b; --accent-soft: #fbbf24; --accent-bg: #ffedd5; --accent-fg: #c2410c; }
        .si-stat[data-color="green"] { --accent: #16a34a; --accent-soft: #4ade80; --accent-bg: #dcfce7; --accent-fg: #15803d; }

        .si-stat-head {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .si-stat-label-wrap {
            min-width: 0;
        }

        .si-stat-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            letter-spacing: .1px;
        }

        .si-stat-desc {
            margin-top: 4px;
            font-size: 10.5px;
            color: #94a3b8;
            line-height: 1.4;
        }

        .si-stat-icon {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 44px;
            border-radius: 14px;
            background: var(--accent-bg);
            color: var(--accent-fg);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .6);
            transition: transform .35s var(--ease-bounce);
        }

        .si-stat:hover .si-stat-icon {
            transform: scale(1.1) rotate(-4deg);
        }

        .si-stat-icon svg {
            width: 20px;
            height: 20px;
        }

        .si-stat-value {
            position: relative;
            z-index: 2;
            margin: auto 0 0;
            padding-top: 22px;
            font-size: clamp(28px, 2.6vw, 36px);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -1.4px;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .si-stat-foot {
            position: relative;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 12px;
            padding: 5px 10px;
            border-radius: 999px;
            background: var(--accent-bg);
            color: var(--accent-fg);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .6px;
            text-transform: uppercase;
            align-self: flex-start;
        }

        .si-stat-foot::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 8px var(--accent);
        }

        @media (max-width: 1024px) {
            .si-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 520px) {
            .si-stats { grid-template-columns: 1fr; gap: 12px; }
            .si-stat { min-height: 150px; padding: 18px; }
        }

        /* SECTION LABEL */
        .si-section-label {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 6px 0 -8px;
        }

        .si-section-label-text {
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--ink-400);
        }

        .si-section-label-line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, var(--ink-200), transparent);
        }

        /* MAIN */
        .si-main {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 1024px) {
            .si-main { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
        }

        /* CARD */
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
            justify-content: space-between;
            gap: 12px;
            padding: 18px 22px;
            border-bottom: 1px solid var(--ink-100);
        }

        .si-card-title {
            margin: 0;
            font-size: 15px;
            font-weight: 750;
            color: var(--ink-900);
        }

        .si-card-sub {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-card-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 700;
            color: var(--green);
            text-decoration: none;
            white-space: nowrap;
            transition: color 0.2s var(--ease);
        }

        .si-card-link:hover { color: var(--green-dark); }
        .si-card-link svg { width: 14px; height: 14px; }

        /* CHART */
        .si-chart-body { padding: 20px 22px 24px; }

        .si-chart-legend {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--ink-100);
        }

        .si-chart-legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .si-chart-legend-dot {
            width: 10px; height: 10px;
            border-radius: 3px;
            background: var(--green);
        }

        .si-chart-legend-label {
            font-size: 12px;
            color: var(--ink-500);
            font-weight: 600;
        }

        .si-chart-legend-value {
            font-size: 16px;
            font-weight: 800;
            color: var(--ink-900);
        }

        /* ============================================
           DONUT CHART — REDESIGN
        ============================================ */
        .si-donut-card {
            padding: 22px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            display: flex;
            flex-direction: column;
        }

        .si-donut-head {
            margin-bottom: 18px;
        }

        .si-donut-title {
            margin: 0;
            font-size: 15px;
            font-weight: 750;
            color: var(--ink-900);
        }

        .si-donut-sub {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-donut-wrap {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 4px 0 20px;
        }

        .si-donut-svg {
            width: 200px;
            height: 200px;
            transform: rotate(-90deg);
            overflow: visible;
            filter: drop-shadow(0 6px 16px rgba(15, 23, 42, .08));
        }

        .si-donut-segment {
            fill: none;
            stroke-width: 22;
            stroke-linecap: butt;
            transition: stroke-width .3s var(--ease), opacity .3s var(--ease);
        }

        .si-donut-svg:hover .si-donut-segment {
            opacity: .55;
        }

        .si-donut-svg .si-donut-segment:hover {
            opacity: 1;
            stroke-width: 26;
        }

        .si-donut-bg {
            fill: none;
            stroke: var(--ink-100);
            stroke-width: 22;
        }

        .si-donut-center {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .si-donut-center-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -1.4px;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .si-donut-center-label {
            margin-top: 5px;
            font-size: 10.5px;
            color: var(--ink-400);
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .si-donut-legend {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-top: 16px;
            border-top: 1px solid var(--ink-100);
        }

        .si-donut-legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 10px;
            transition: background .2s var(--ease);
        }

        .si-donut-legend-item:hover {
            background: var(--ink-50);
        }

        .si-donut-legend-color {
            flex-shrink: 0;
            width: 10px;
            height: 10px;
            border-radius: 3px;
            background: var(--dot);
            box-shadow: 0 0 8px color-mix(in srgb, var(--dot) 50%, transparent);
        }

        .si-donut-legend-label {
            flex: 1;
            min-width: 0;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--ink-600);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .si-donut-legend-value {
            font-size: 13px;
            font-weight: 800;
            color: var(--ink-900);
            font-variant-numeric: tabular-nums;
        }

        .si-donut-legend-pct {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--ink-100);
            font-size: 10.5px;
            font-weight: 800;
            color: var(--ink-500);
            font-variant-numeric: tabular-nums;
            min-width: 38px;
            justify-content: center;
        }

        .si-donut-empty {
            padding: 40px 20px;
            text-align: center;
            color: var(--ink-400);
            font-size: 12.5px;
        }

        /* TICKET LIST */
        .si-ticket-list { display: flex; flex-direction: column; }

        .si-ticket-item {
            display: block;
            padding: 14px 22px;
            border-bottom: 1px solid var(--ink-100);
            text-decoration: none;
            transition: background 0.2s var(--ease);
        }

        .si-ticket-item:last-child { border-bottom: none; }
        .si-ticket-item:hover { background: var(--ink-50); }

        .si-ticket-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }

        .si-ticket-info { min-width: 0; flex: 1; }

        .si-ticket-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-900);
            line-height: 1.4;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
        }

        .si-ticket-item:hover .si-ticket-title { color: var(--green); }

        .si-ticket-meta {
            margin: 5px 0 0;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-ticket-meta-dot {
            width: 3px; height: 3px;
            border-radius: 50%;
            background: var(--ink-300);
        }

        .si-badge {
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .si-badge::before {
            content: "";
            width: 6px; height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-badge[data-status="baru"] { background: #eff6ff; color: #2563eb; }
        .si-badge[data-status="diproses"] { background: #fffbeb; color: #d97706; }
        .si-badge[data-status="selesai"] { background: #ecfdf5; color: #059669; }
        .si-badge[data-status="ditolak"],
        .si-badge[data-status="ditutup"] { background: #fef2f2; color: #dc2626; }
        .si-badge[data-status="default"] { background: var(--ink-100); color: var(--ink-500); }

        /* FEED */
        .si-feed { display: flex; flex-direction: column; padding: 8px 0; }

        .si-feed-item {
            display: flex;
            gap: 12px;
            padding: 12px 22px;
            text-decoration: none;
            transition: background 0.2s var(--ease);
        }

        .si-feed-item:hover { background: var(--ink-50); }

        .si-feed-dot {
            flex-shrink: 0;
            width: 28px; height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--green-light);
            color: var(--green);
            margin-top: 2px;
        }

        .si-feed-dot svg { width: 13px; height: 13px; }

        .si-feed-item[data-status="baru"] .si-feed-dot { background: #eff6ff; color: #2563eb; }
        .si-feed-item[data-status="diproses"] .si-feed-dot { background: #fffbeb; color: #d97706; }
        .si-feed-item[data-status="selesai"] .si-feed-dot { background: #ecfdf5; color: #059669; }

        .si-feed-content { flex: 1; min-width: 0; }

        .si-feed-text {
            font-size: 13px;
            line-height: 1.5;
            color: var(--ink-700);
            font-weight: 500;
        }

        .si-feed-text strong { color: var(--ink-900); font-weight: 700; }

        .si-feed-time {
            font-size: 11.5px;
            color: var(--ink-400);
            font-weight: 500;
            margin-top: 3px;
        }

        /* ACTIONS */
        .si-actions {
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .si-action {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--ink-200);
            background: white;
            text-decoration: none;
            transition: all 0.25s var(--ease);
        }

        .si-action:hover {
            border-color: rgba(41,140,55,0.3);
            background: #fbfdfb;
            transform: translateX(3px);
        }

        .si-action.is-primary {
            border-color: rgba(41,140,55,0.25);
            background: linear-gradient(135deg, #f0faf2 0%, #eef8f0 100%);
        }

        .si-action-icon {
            flex-shrink: 0;
            width: 38px; height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: var(--green-light);
            color: var(--green);
        }

        .si-action-icon svg { width: 18px; height: 18px; }

        .si-action-content { flex: 1; min-width: 0; }

        .si-action-title {
            margin: 0;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-action.is-primary .si-action-title { color: var(--green-dark); }

        .si-action-desc {
            margin: 3px 0 0;
            font-size: 11.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-action-arrow {
            flex-shrink: 0;
            width: 16px; height: 16px;
            color: var(--ink-300);
            transition: all 0.25s var(--ease);
        }

        .si-action:hover .si-action-arrow {
            color: var(--green);
            transform: translateX(3px);
        }

        /* PROFILE */
        .si-profile {
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .si-profile-avatar {
            width: 72px; height: 72px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            color: white;
            font-size: 26px;
            font-weight: 800;
            box-shadow: 0 12px 24px rgba(41,140,55,0.25);
            position: relative;
        }

        .si-profile-avatar::after {
            content: "";
            position: absolute;
            bottom: -3px; right: -3px;
            width: 20px; height: 20px;
            border-radius: 50%;
            background: #10b981;
            border: 3px solid white;
        }

        .si-profile-name {
            margin: 14px 0 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--ink-900);
        }

        .si-profile-role {
            display: inline-flex;
            align-items: center;
            margin-top: 6px;
            padding: 4px 12px;
            border-radius: 999px;
            background: var(--green-light);
            color: var(--green);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .si-profile-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid var(--ink-100);
            width: 100%;
        }

        .si-profile-info-row {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12.5px;
            color: var(--ink-500);
            text-align: left;
        }

        .si-profile-info-row svg {
            flex-shrink: 0;
            width: 15px; height: 15px;
            color: var(--ink-300);
        }

        .si-profile-info-row span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 500;
        }

        /* EMPTY */
        .si-empty {
            padding: 48px 22px;
            text-align: center;
        }

        .si-empty-icon {
            display: inline-flex;
            width: 64px; height: 64px;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: var(--green-light);
            color: var(--green);
            margin-bottom: 14px;
        }

        .si-empty-icon svg { width: 30px; height: 30px; }

        .si-empty-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-empty-desc {
            margin: 6px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            line-height: 1.6;
            max-width: 320px;
            margin-left: auto;
            margin-right: auto;
        }

        /* KNOWLEDGE BASE */
        .si-kb { padding: 20px 22px; }

        .si-kb-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 14px;
        }

        .si-kb-item {
            display: flex;
            flex-direction: column;
            padding: 18px;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-md);
            background: white;
            text-decoration: none;
            transition: all 0.3s var(--ease);
        }

        .si-kb-item:hover {
            transform: translateY(-4px);
            border-color: rgba(41,140,55,0.3);
            box-shadow: 0 12px 28px rgba(11,18,32,0.08);
        }

        .si-kb-cat {
            align-self: flex-start;
            display: inline-flex;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--green-light);
            color: var(--green);
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .si-kb-title {
            margin: 12px 0 0;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-900);
            line-height: 1.45;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .si-kb-item:hover .si-kb-title { color: var(--green); }

        .si-kb-desc {
            margin: 8px 0 0;
            font-size: 12px;
            line-height: 1.6;
            color: var(--ink-400);
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .si-kb-foot {
            margin-top: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 700;
            color: var(--green);
        }

        .si-kb-foot svg { width: 13px; height: 13px; }

        /* TIPS */
        .si-tips {
            display: flex;
            gap: 16px;
            padding: 20px 22px;
            border-radius: var(--radius-lg);
            background: linear-gradient(135deg, #f0faf2 0%, #eaf7ed 100%);
            border: 1px solid rgba(41,140,55,0.2);
        }

        .si-tips-icon {
            flex-shrink: 0;
            width: 44px; height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: white;
            color: var(--green);
            box-shadow: 0 4px 12px rgba(41,140,55,0.12);
        }

        .si-tips-icon svg { width: 22px; height: 22px; }

        .si-tips-content { flex: 1; min-width: 0; }

        .si-tips-title {
            margin: 0;
            font-size: 14px;
            font-weight: 750;
            color: #175623;
        }

        .si-tips-text {
            margin: 6px 0 0;
            font-size: 13px;
            line-height: 1.65;
            color: #2a6b35;
        }

        /* ANIMATIONS */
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
            .si-dash * {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
    </style>


    {{-- HERO --}}
    <div class="si-hero si-fade-up">
        <div class="si-hero-inner">
            <div>
                <span class="si-hero-label">
                    <span class="si-hero-label-dot"></span>
                    {{ $judul }}
                </span>

                <h1 class="si-hero-title">
                    {{ $greeting }}, {{ $user->name }} 👋
                </h1>

                <p class="si-hero-desc">{{ $deskripsi }}</p>

                <div class="si-hero-date">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    {{ $tanggalHariIni }}
                </div>

                <div class="si-hero-chips">
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                        </svg>
                        <strong>{{ $totalTiket }}</strong> Total
                    </span>
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                        <strong>{{ $tiketDiproses }}</strong> Proses
                    </span>
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <strong>{{ $tiketSelesai }}</strong> Selesai
                    </span>
                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        {{ $periodLabel }}
                    </span>
                </div>
            </div>

            @if ($role === 'pegawai')
                <div>
                    <a href="{{ route('tickets.create') }}" class="si-hero-action">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Buat Tiket Baru
                    </a>
                </div>
            @endif
        </div>
    </div>


    {{-- FILTER --}}
    <form method="GET" action="{{ route('dashboard') }}" class="si-filter si-fade-up">
        <div class="si-filter-head">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
            </svg>
            Filter Periode Ringkasan
        </div>

        <div class="si-filter-row">

            <div class="si-field">
                <label for="period" class="si-field-label">Periode</label>
                <select id="period" name="period" class="si-select" onchange="this.form.submit()">
                    <option value="all" @selected($periodType === 'all')>Semua Waktu</option>
                    <option value="month" @selected($periodType === 'month')>Per Bulan</option>
                    <option value="year" @selected($periodType === 'year')>Per Tahun</option>
                    <option value="custom" @selected($periodType === 'custom')>Custom Range</option>
                </select>
            </div>

            @if ($periodType === 'month')
                <div class="si-field">
                    <label for="month" class="si-field-label">Bulan</label>
                    <select id="month" name="month" class="si-select" onchange="this.form.submit()">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}" @selected($periodMonth === $m)>
                                {{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="si-field">
                    <label for="year" class="si-field-label">Tahun</label>
                    <select id="year" name="year" class="si-select" onchange="this.form.submit()">
                        @foreach (range(now()->year - 3, now()->year + 1) as $y)
                            <option value="{{ $y }}" @selected($periodYear === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif ($periodType === 'year')
                <div class="si-field">
                    <label for="year" class="si-field-label">Tahun</label>
                    <select id="year" name="year" class="si-select" onchange="this.form.submit()">
                        @foreach (range(now()->year - 3, now()->year + 1) as $y)
                            <option value="{{ $y }}" @selected($periodYear === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif ($periodType === 'custom')
                <div class="si-field">
                    <label for="date_from" class="si-field-label">Dari</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}" class="si-input">
                </div>
                <div class="si-field">
                    <label for="date_to" class="si-field-label">Sampai</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}" class="si-input">
                </div>
                <button type="submit" class="si-btn is-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    Terapkan
                </button>
            @endif

            @if ($periodType !== 'all')
                <a href="{{ route('dashboard') }}" class="si-btn is-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Reset
                </a>
            @endif

        </div>
    </form>


    {{-- STATISTIK --}}
    <div class="si-section-label si-fade-up">
        <span class="si-section-label-text">Ringkasan · {{ $periodLabel }}</span>
        <span class="si-section-label-line"></span>
    </div>

    <div class="si-stats">

        {{-- Total --}}
        <a href="{{ route('tickets.index') }}" class="si-stat si-fade-up" data-color="slate" data-delay="1">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Total Tiket</span>
                    <span class="si-stat-desc">Seluruh tiket pada periode</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value" data-count="{{ $totalTiket }}">{{ $totalTiket }}</p>
            <span class="si-stat-foot">TOTAL TIKET</span>
        </a>

        {{-- Baru --}}
        <a href="{{ route('tickets.index', ['status' => 'baru']) }}" class="si-stat si-fade-up" data-color="blue" data-delay="2">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Tiket Baru</span>
                    <span class="si-stat-desc">Menunggu ditangani</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2v20"/><path d="M17 7l-5-5-5 5"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value" data-count="{{ $tiketBaru }}">{{ $tiketBaru }}</p>
            <span class="si-stat-foot">BARU</span>
        </a>

        {{-- Diproses --}}
        <a href="{{ route('tickets.index', ['status' => 'diproses']) }}" class="si-stat si-fade-up" data-color="amber" data-delay="3">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Diproses</span>
                    <span class="si-stat-desc">Sedang dalam penanganan</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value" data-count="{{ $tiketDiproses }}">{{ $tiketDiproses }}</p>
            <span class="si-stat-foot">DALAM PROSES</span>
        </a>

        {{-- Selesai --}}
        <a href="{{ route('tickets.index', ['status' => 'selesai']) }}" class="si-stat si-fade-up" data-color="green" data-delay="4">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Selesai</span>
                    <span class="si-stat-desc">Tiket terselesaikan</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value" data-count="{{ $tiketSelesai }}">{{ $tiketSelesai }}</p>
            <span class="si-stat-foot">SELESAI</span>
        </a>

    </div>


    {{-- ANALITIK --}}
    <div class="si-section-label si-fade-up">
        <span class="si-section-label-text">Analitik · {{ $periodLabel }}</span>
        <span class="si-section-label-line"></span>
    </div>

    <div class="si-main">

        {{-- CHART --}}
        <div class="si-card si-fade-up" data-delay="1">
            <div class="si-card-head">
                <div>
                    <h2 class="si-card-title">{{ $chartTitle }}</h2>
                    <p class="si-card-sub">Jumlah tiket yang dibuat per periode</p>
                </div>
            </div>

            <div class="si-chart-body">
                @php
                    $chartWidth = 760;
                    $chartHeight = 220;
                    $chartPaddingLeft = 42;
                    $chartPaddingRight = 18;
                    $chartPaddingTop = 18;
                    $chartPaddingBottom = 38;

                    $plotWidth = $chartWidth - $chartPaddingLeft - $chartPaddingRight;
                    $plotHeight = $chartHeight - $chartPaddingTop - $chartPaddingBottom;

                    $points = [];
                    foreach ($chartData as $index => $value) {
                        $x = count($chartData) > 1
                            ? $chartPaddingLeft + ($index / (count($chartData) - 1)) * $plotWidth
                            : $chartPaddingLeft + ($plotWidth / 2);

                        $y = $chartPaddingTop + $plotHeight - (($value / $chartMax) * $plotHeight);

                        $points[] = [
                            'x' => $x,
                            'y' => $y,
                            'value' => $value,
                            'label' => $chartLabels[$index] ?? '',
                        ];
                    }

                    $linePoints = collect($points)
                        ->map(fn ($p) => round($p['x'], 2) . ',' . round($p['y'], 2))
                        ->implode(' ');

                    $areaPoints = $linePoints
                        . ' ' . ($chartWidth - $chartPaddingRight) . ',' . ($chartHeight - $chartPaddingBottom)
                        . ' ' . $chartPaddingLeft . ',' . ($chartHeight - $chartPaddingBottom);
                @endphp

                <div style="width:100%;height:240px;overflow:hidden;">
                    <svg
                        viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
                        width="100%"
                        height="100%"
                        preserveAspectRatio="none"
                        role="img"
                        aria-label="Grafik aktivitas tiket"
                    >
                        <defs>
                            <linearGradient id="siMonthlyGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="rgba(41,140,55,0.28)" />
                                <stop offset="100%" stop-color="rgba(41,140,55,0.02)" />
                            </linearGradient>
                        </defs>

                        @for ($i = 0; $i <= 4; $i++)
                            @php
                                $gridY = $chartPaddingTop + ($i / 4) * $plotHeight;
                                $gridValue = round($chartMax - (($i / 4) * $chartMax));
                            @endphp
                            <line
                                x1="{{ $chartPaddingLeft }}"
                                y1="{{ $gridY }}"
                                x2="{{ $chartWidth - $chartPaddingRight }}"
                                y2="{{ $gridY }}"
                                stroke="#f3f4f6"
                                stroke-width="1"
                            />
                            <text
                                x="{{ $chartPaddingLeft - 8 }}"
                                y="{{ $gridY + 4 }}"
                                text-anchor="end"
                                font-size="10"
                                fill="#9ca3af"
                            >
                                {{ $gridValue }}
                            </text>
                        @endfor

                        <polygon points="{{ $areaPoints }}" fill="url(#siMonthlyGradient)" />

                        <polyline
                            points="{{ $linePoints }}"
                            fill="none"
                            stroke="#298c37"
                            stroke-width="3"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />

                        @foreach ($points as $point)
                            <circle
                                cx="{{ round($point['x'], 2) }}"
                                cy="{{ round($point['y'], 2) }}"
                                r="4.5"
                                fill="white"
                                stroke="#298c37"
                                stroke-width="2.5"
                            />
                            <text
                                x="{{ round($point['x'], 2) }}"
                                y="{{ $chartHeight - 15 }}"
                                text-anchor="middle"
                                font-size="10"
                                font-weight="600"
                                fill="#6b7280"
                            >
                                {{ $point['label'] }}
                            </text>
                        @endforeach
                    </svg>
                </div>

                <div class="si-chart-legend">
                    <div class="si-chart-legend-item">
                        <span class="si-chart-legend-dot"></span>
                        <div>
                            <div class="si-chart-legend-label">Periode terakhir</div>
                            <div class="si-chart-legend-value">{{ end($chartData) }} tiket</div>
                        </div>
                    </div>
                    <div class="si-chart-legend-item">
                        <div>
                            <div class="si-chart-legend-label">Rata-rata</div>
                            <div class="si-chart-legend-value">
                                {{ $chartData ? round(array_sum($chartData) / count($chartData), 1) : 0 }} tiket
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- DONUT CHART — DISTRIBUSI STATUS --}}
        <div class="si-donut-card si-fade-up" data-delay="2">
            <div class="si-donut-head">
                <h3 class="si-donut-title">Distribusi Status</h3>
                <p class="si-donut-sub">Ringkasan tiket berdasarkan status</p>
            </div>

            @if ($statusTotal > 0)

                <div class="si-donut-wrap">
                    <svg class="si-donut-svg" viewBox="0 0 140 140">
                        {{-- Background ring --}}
                        <circle
                            class="si-donut-bg"
                            cx="70"
                            cy="70"
                            r="{{ $donutRadius }}"
                        />

                        {{-- Segments --}}
                        @foreach ($donutSegments as $segment)
                            <circle
                                class="si-donut-segment"
                                cx="70"
                                cy="70"
                                r="{{ $donutRadius }}"
                                stroke="{{ $segment['color'] }}"
                                stroke-dasharray="{{ $segment['dash'] }} {{ $donutCircumference - $segment['dash'] }}"
                                stroke-dashoffset="{{ -$segment['offset'] }}"
                            >
                                <title>{{ $segment['label'] }}: {{ $segment['count'] }} ({{ $segment['percentage'] }}%)</title>
                            </circle>
                        @endforeach
                    </svg>

                    <div class="si-donut-center">
                        <div class="si-donut-center-value">{{ $statusTotal }}</div>
                        <div class="si-donut-center-label">TOTAL</div>
                    </div>
                </div>

                <div class="si-donut-legend">
                    @foreach ($statusData as $key => $data)
                        @if ($data['count'] > 0)
                            @php
                                $pct = $statusTotal > 0 ? round(($data['count'] / $statusTotal) * 100) : 0;
                            @endphp
                            <div class="si-donut-legend-item">
                                <span class="si-donut-legend-color" style="--dot: {{ $data['color'] }};"></span>
                                <span class="si-donut-legend-label">{{ $data['label'] }}</span>
                                <span class="si-donut-legend-pct">{{ $pct }}%</span>
                                <span class="si-donut-legend-value">{{ $data['count'] }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

            @else

                <div class="si-donut-empty">
                    <div class="si-empty-icon" style="margin: 0 auto 14px;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                    </div>
                    <p class="si-empty-title">Belum ada data</p>
                    <p class="si-empty-desc">Data distribusi status akan muncul di sini.</p>
                </div>

            @endif
        </div>

    </div>


    {{-- AKTIVITAS --}}
    <div class="si-section-label si-fade-up">
        <span class="si-section-label-text">Aktivitas · {{ $periodLabel }}</span>
        <span class="si-section-label-line"></span>
    </div>

    <div class="si-main">

        {{-- TIKET TERBARU --}}
        <div class="si-card si-fade-up" data-delay="1">
            <div class="si-card-head">
                <div>
                    <h2 class="si-card-title">Tiket Terbaru</h2>
                    <p class="si-card-sub">Aktivitas tiket yang baru dibuat</p>
                </div>
                <a href="{{ route('tickets.history') }}" class="si-card-link">
                    Lihat semua
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>
            </div>

            <div class="si-ticket-list">
                @forelse ($tiketTerbaru as $ticket)
                    @php
                        $statusKey = in_array($ticket->status, ['baru', 'diproses', 'selesai', 'ditolak', 'ditutup'])
                            ? $ticket->status
                            : 'default';
                    @endphp

                    <a href="{{ route('tickets.show', $ticket) }}" class="si-ticket-item">
                        <div class="si-ticket-row">
                            <div class="si-ticket-info">
                                <p class="si-ticket-title">
                                    {{ $ticket->title ?? $ticket->subject ?? 'Tiket #' . $ticket->id }}
                                </p>
                                <p class="si-ticket-meta">
                                    <span>Tiket #{{ $ticket->id }}</span>
                                    <span class="si-ticket-meta-dot"></span>
                                    <span>{{ $ticket->created_at?->diffForHumans() }}</span>
                                </p>
                            </div>
                            <span class="si-badge" data-status="{{ $statusKey }}">
                                {{ ucfirst($ticket->status) }}
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="si-empty">
                        <div class="si-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </div>
                        <p class="si-empty-title">Belum ada tiket</p>
                        <p class="si-empty-desc">Buat tiket pertama Anda jika membutuhkan bantuan dari tim IT.</p>
                    </div>
                @endforelse
            </div>
        </div>


        {{-- ACTIVITY FEED --}}
        <div class="si-card si-fade-up" data-delay="2">
            <div class="si-card-head">
                <div>
                    <h2 class="si-card-title">Aktivitas Terbaru</h2>
                    <p class="si-card-sub">Update dari tiket Anda</p>
                </div>
            </div>

            <div class="si-feed">
                @forelse ($activities as $activity)
                    @php
                        $statusKey = in_array($activity['status'], ['baru', 'diproses', 'selesai', 'ditolak', 'ditutup'])
                            ? $activity['status']
                            : 'default';
                        $iconPath = match ($activity['status']) {
                            'baru' => '<path d="M12 2v20"/><path d="M17 7l-5-5-5 5"/>',
                            'diproses' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
                            'selesai' => '<polyline points="20 6 9 17 4 12"/>',
                            default => '<circle cx="12" cy="12" r="10"/>',
                        };
                        $verb = match ($activity['status']) {
                            'baru' => 'dibuat',
                            'diproses' => 'sedang diproses',
                            'selesai' => 'telah selesai',
                            'ditolak' => 'ditolak',
                            'ditutup' => 'ditutup',
                            default => 'diperbarui',
                        };
                    @endphp

                    <a href="{{ route('tickets.show', $activity['id']) }}" class="si-feed-item" data-status="{{ $statusKey }}">
                        <span class="si-feed-dot">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                {!! $iconPath !!}
                            </svg>
                        </span>
                        <div class="si-feed-content">
                            <div class="si-feed-text">
                                <strong>{{ $activity['title'] }}</strong> {{ $verb }}
                            </div>
                            <div class="si-feed-time">
                                {{ $activity['time']?->diffForHumans() }}
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="si-empty">
                        <div class="si-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </div>
                        <p class="si-empty-title">Belum ada aktivitas</p>
                        <p class="si-empty-desc">Aktivitas tiket akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>


    {{-- MENU CEPAT + PROFILE --}}
    <div class="si-section-label si-fade-up">
        <span class="si-section-label-text">Menu Cepat</span>
        <span class="si-section-label-line"></span>
    </div>

    <div class="si-main">

        {{-- QUICK ACTIONS --}}
        <div class="si-card si-fade-up" data-delay="1">
            <div class="si-card-head">
                <div>
                    <h2 class="si-card-title">Akses Cepat</h2>
                    <p class="si-card-sub">Menu yang sering digunakan</p>
                </div>
            </div>

            <div class="si-actions">
                @if ($role === 'pegawai')
                    <a href="{{ route('tickets.create') }}" class="si-action is-primary">
                        <span class="si-action-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </span>
                        <div class="si-action-content">
                            <p class="si-action-title">Buat Tiket</p>
                            <p class="si-action-desc">Laporkan kendala IT</p>
                        </div>
                        <svg class="si-action-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </a>
                @endif

                <a href="{{ route('tickets.index') }}" class="si-action">
                    <span class="si-action-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                        </svg>
                    </span>
                    <div class="si-action-content">
                        <p class="si-action-title">Daftar Tiket</p>
                        <p class="si-action-desc">Lihat tiket yang tersedia</p>
                    </div>
                    <svg class="si-action-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>

                <a href="{{ route('knowledge.index') }}" class="si-action">
                    <span class="si-action-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        </svg>
                    </span>
                    <div class="si-action-content">
                        <p class="si-action-title">Pusat Bantuan</p>
                        <p class="si-action-desc">Cari panduan dan solusi</p>
                    </div>
                    <svg class="si-action-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>
            </div>
        </div>


        {{-- PROFILE --}}
        <div class="si-card si-fade-up" data-delay="2">
            <div class="si-profile">
                <div class="si-profile-avatar">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>

                <p class="si-profile-name">{{ $user->name }}</p>

                <span class="si-profile-role">{{ $role ?? 'User' }}</span>

                <div class="si-profile-info">
                    <div class="si-profile-info-row">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                        </svg>
                        <span>{{ $user->email }}</span>
                    </div>

                    <div class="si-profile-info-row">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                        </svg>
                        <span>Bergabung {{ $user->created_at?->translatedFormat('F Y') }}</span>
                    </div>

                    <div class="si-profile-info-row">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                        </svg>
                        <span>{{ $totalTiket }} tiket total</span>
                    </div>
                </div>
            </div>
        </div>

    </div>


    {{-- PUSAT BANTUAN --}}
    <div class="si-section-label si-fade-up">
        <span class="si-section-label-text">Pusat Bantuan</span>
        <span class="si-section-label-line"></span>
    </div>

    <div class="si-card si-fade-up">
        <div class="si-card-head">
            <div>
                <h2 class="si-card-title">Pusat Bantuan &amp; Panduan</h2>
                <p class="si-card-sub">Temukan solusi sebelum membuat tiket</p>
            </div>
            <a href="{{ route('knowledge.index') }}" class="si-card-link">
                Lihat semua
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </a>
        </div>

        <div class="si-kb">
            <div class="si-kb-grid">
                @forelse ($artikelTerbaru as $artikel)
                    <a href="{{ route('knowledge.show', $artikel) }}" class="si-kb-item">
                        @if ($artikel->category)
                            <span class="si-kb-cat">{{ $artikel->category }}</span>
                        @endif
                        <h3 class="si-kb-title">{{ $artikel->title }}</h3>
                        <p class="si-kb-desc">
                            {{ \Illuminate\Support\Str::limit(strip_tags($artikel->content), 110) }}
                        </p>
                        <span class="si-kb-foot">
                            Baca panduan
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </span>
                    </a>
                @empty
                    <div class="si-empty" style="grid-column: 1 / -1;">
                        <div class="si-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                            </svg>
                        </div>
                        <p class="si-empty-title">Belum ada panduan</p>
                        <p class="si-empty-desc">Artikel panduan akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>


    {{-- TIPS --}}
    @if ($role === 'pegawai')
        <div class="si-tips si-fade-up">
            <div class="si-tips-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 18h6"/>
                    <path d="M10 22h4"/>
                    <path d="M12 2a7 7 0 0 0-7 7c0 2.38 1.19 4.47 3 5.74V17a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1v-2.26c1.81-1.27 3-3.36 3-5.74a7 7 0 0 0-7-7z"/>
                </svg>
            </div>
            <div class="si-tips-content">
                <h3 class="si-tips-title">Tips sebelum membuat tiket</h3>
                <p class="si-tips-text">
                    Coba cari solusi melalui Pusat Bantuan terlebih dahulu.
                    Jika kendala masih belum terselesaikan, buat tiket dan jelaskan
                    masalah secara lengkap agar petugas dapat membantu lebih cepat.
                </p>
            </div>
        </div>
    @endif

</div>

</x-layouts::app>


@push('scripts')
<script>
(function () {
    function animateCounters() {
        var counters = document.querySelectorAll('.si-stat-value[data-count]');

        if (!counters.length) return;

        counters.forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10);

            if (isNaN(target)) target = 0;

            el.dataset.animated = '1';
            el.textContent = target;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', animateCounters);
    } else {
        animateCounters();
    }

    document.addEventListener('livewire:navigated', animateCounters);

    document.addEventListener('livewire:init', function () {
        Livewire.hook('morphed', function () {
            animateCounters();
        });
    });
})();
</script>
@endpush