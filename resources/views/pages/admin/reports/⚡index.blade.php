<?php

use App\Models\Category;
use App\Models\Ticket;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component
{
    public string $periodType = 'month';

    public ?int $month = null;
    public ?int $year = null;

    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public ?int $filterCategory = null;
    public ?int $filterUnit = null;
    public ?string $filterStatus = null;
    public ?string $filterPriority = null;
    public ?string $search = null;

    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public int $perPage = 10;

    public function mount(): void
    {
        $this->month = now()->month;
        $this->year = now()->year;

        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->endOfMonth()->toDateString();
    }

    public function updatedPeriodType(): void
    {
        if ($this->periodType === 'month') {
            $this->month = now()->month;
            $this->year = now()->year;

            $this->dateFrom = now()->startOfMonth()->toDateString();
            $this->dateTo = now()->endOfMonth()->toDateString();
        }

        if ($this->periodType === 'year') {
            $this->year = now()->year;

            $this->dateFrom = now()->startOfYear()->toDateString();
            $this->dateTo = now()->endOfYear()->toDateString();
        }
    }

    public function updatedMonth(): void
    {
        $this->syncCustomDate();
    }

    public function updatedYear(): void
    {
        $this->syncCustomDate();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function resetFilter(): void
    {
        $this->filterCategory = null;
        $this->filterUnit = null;
        $this->filterStatus = null;
        $this->filterPriority = null;
        $this->search = null;

        $this->periodType = 'month';
        $this->month = now()->month;
        $this->year = now()->year;

        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->endOfMonth()->toDateString();
    }

    protected function syncCustomDate(): void
    {
        if ($this->periodType === 'month' && $this->month && $this->year) {
            $start = \Carbon\Carbon::create($this->year, $this->month, 1)->startOfMonth();

            $this->dateFrom = $start->toDateString();
            $this->dateTo = $start->copy()->endOfMonth()->toDateString();
        }

        if ($this->periodType === 'year' && $this->year) {
            $start = \Carbon\Carbon::create($this->year, 1, 1)->startOfYear();

            $this->dateFrom = $start->toDateString();
            $this->dateTo = $start->copy()->endOfYear()->toDateString();
        }
    }

    protected function baseQuery()
    {
        $query = Ticket::query();

        if ($this->dateFrom && $this->dateTo) {
            $query->whereBetween('created_at', [
                $this->dateFrom . ' 00:00:00',
                $this->dateTo . ' 23:59:59',
            ]);
        }

        if ($this->filterCategory) {
            $query->where('category_id', $this->filterCategory);
        }

        if ($this->filterUnit) {
            $query->whereHas('user', fn ($q) => $q->where('unit_id', $this->filterUnit));
        }

        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterPriority) {
            $query->where('priority', $this->filterPriority);
        }

        if ($this->search) {
            $search = '%' . $this->search . '%';

            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', $search)
                    ->orWhere('title', 'like', $search)
                    ->orWhere('location', 'like', $search);
            });
        }

        return $query;
    }

    public function exportCsv()
    {
        $tickets = $this->baseQuery()
            ->with(['user.unit', 'category', 'assignedTo'])
            ->latest()
            ->get();

        $filename = 'laporan-tiket-' . now()->format('Ymd-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($tickets) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No', 'No. Tiket', 'Judul', 'Kategori', 'Pelapor', 'Unit',
                'Petugas', 'Prioritas', 'Status', 'Lokasi',
                'Tanggal Dibuat', 'Tanggal Selesai',
            ]);

            foreach ($tickets as $index => $ticket) {
                fputcsv($handle, [
                    $index + 1,
                    $ticket->ticket_number,
                    $ticket->title,
                    $ticket->category->name ?? '-',
                    $ticket->user->name ?? '-',
                    $ticket->user->unit->name ?? '-',
                    $ticket->assignedTo->name ?? '-',
                    ucfirst($ticket->priority),
                    ucfirst($ticket->status),
                    $ticket->location ?? '-',
                    $ticket->created_at?->format('d/m/Y H:i') ?? '-',
                    $ticket->resolved_at?->format('d/m/Y H:i') ?? '-',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function with(): array
    {
        $query = $this->baseQuery();

        $totalTiket = (clone $query)->count();

        $tiketSelesai = (clone $query)
            ->whereIn('status', ['selesai', 'ditutup'])
            ->count();

        $tiketBaru = (clone $query)
            ->where('status', 'baru')
            ->count();

        $tiketDiproses = (clone $query)
            ->whereIn('status', ['diverifikasi', 'diproses', 'menunggu'])
            ->count();

        $tiketPrioritasTinggi = (clone $query)
            ->where('priority', 'tinggi')
            ->count();

        $avgSelesai = (clone $query)
            ->whereIn('status', ['selesai', 'ditutup'])
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
            ->value('avg_hours');

        $persenSelesai = $totalTiket > 0
            ? round(($tiketSelesai / $totalTiket) * 100)
            : 0;

        $chartLabels = [];
        $chartData = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->copy()->subMonths($i);
            $chartLabels[] = $date->translatedFormat('M Y');

            $chartData[] = Ticket::query()
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        $statusDist = (clone $query)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $priorityDist = (clone $query)
            ->select('priority', DB::raw('COUNT(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->toArray();

        $topCategories = (clone $query)
            ->select('category_id', DB::raw('COUNT(*) as total'))
            ->with('category')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();

        $statuses = [
            'baru' => 'Baru',
            'diverifikasi' => 'Diverifikasi',
            'diproses' => 'Diproses',
            'menunggu' => 'Menunggu',
            'selesai' => 'Selesai',
            'ditutup' => 'Ditutup',
        ];

        $priorities = [
            'rendah' => 'Rendah',
            'sedang' => 'Sedang',
            'tinggi' => 'Tinggi',
            'kritis' => 'Kritis',
        ];

        $ticketList = (clone $query)
            ->with(['user', 'category', 'assignedTo'])
            ->orderBy($this->sortField, $this->sortDirection)
            ->limit($this->perPage)
            ->get();

        $maxChartValue = max($chartData ?: [1]);

        return [
            'totalTiket' => $totalTiket,
            'tiketSelesai' => $tiketSelesai,
            'tiketBaru' => $tiketBaru,
            'tiketDiproses' => $tiketDiproses,
            'tiketPrioritasTinggi' => $tiketPrioritasTinggi,
            'avgSelesai' => round($avgSelesai ?? 0, 1),
            'persenSelesai' => $persenSelesai,
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'maxChartValue' => $maxChartValue,
            'statusDist' => $statusDist,
            'priorityDist' => $priorityDist,
            'topCategories' => $topCategories,
            'categories' => $categories,
            'units' => $units,
            'statuses' => $statuses,
            'priorities' => $priorities,
            'ticketList' => $ticketList,
        ];
    }
};
?>

<div class="si-report">

    <style>
        .si-report {
            --green: #00923F;
            --green-dark: #007A34;
            --green-light: #E6F5EC;
            --green-glow: rgba(0, 146, 63, .25);

            --yellow: #FFFDE6;
            --yellow-dark: #E6DC00;
            --yellow-light: #FFFDE6;
            --yellow-glow: rgba(255, 245, 0, .35);

            --black: #298c37;
            --dark: #1F1A17;
            --dark-soft: #2A2420;

            --white: #FFFFFF;

            --gray-50: #FAFAFA;
            --gray-100: #F5F5F5;
            --gray-200: #E5E5E5;
            --gray-300: #D4D4D4;
            --gray-400: #A3A3A3;
            --gray-500: #737373;
            --gray-600: #525252;
            --gray-700: #404040;

            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 18px;
            --radius-xl: 24px;

            --shadow-xs: 0 1px 3px rgba(0, 0, 0, .06);
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, .08);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, .10);
            --shadow-lg: 0 16px 48px rgba(0, 0, 0, .14);
            --shadow-green: 0 8px 24px rgba(0, 146, 63, .25);
            --shadow-yellow: 0 8px 24px rgba(255, 245, 0, .30);

            --ease: cubic-bezier(0.22, 1, 0.36, 1);
            --ease-bounce: cubic-bezier(0.34, 1.56, 0.64, 1);

            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .si-report * { box-sizing: border-box; }

        /* ============================================
           HERO
        ============================================ */
        .si-hero {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-xl);
            padding: 32px 36px;
            background: linear-gradient(135deg, var(--dark) 0%, var(--black) 50%, var(--dark-soft) 100%);
            color: white;
            box-shadow: var(--shadow-lg);
        }

        .si-hero::before {
            content: "";
            position: absolute;
            top: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--green-glow) 0%, transparent 70%);
            pointer-events: none;
        }

        .si-hero::after {
            content: "";
            position: absolute;
            bottom: -40%;
            left: -5%;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--yellow-glow) 0%, transparent 70%);
            pointer-events: none;
        }

        .si-hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 24px;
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
            gap: 8px;
            padding: 6px 16px;
            border-radius: 999px;
            background: rgba(0, 146, 63, .2);
            border: 1px solid rgba(0, 146, 63, .4);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: var(--yellow);
        }

        .si-hero-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--yellow);
            box-shadow: 0 0 12px var(--yellow);
            animation: pulse-dot 2s ease-in-out infinite;
        }

        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: .6; transform: scale(1.2); }
        }

        .si-hero-title {
            margin: 16px 0 0;
            font-size: clamp(24px, 3.5vw, 32px);
            font-weight: 800;
            letter-spacing: -0.8px;
            line-height: 1.15;
        }

        .si-hero-title .si-highlight {
            color: var(--yellow);
        }

        .si-hero-desc {
            margin: 10px 0 0;
            font-size: 14.5px;
            line-height: 1.6;
            color: rgba(255, 255, 255, .75);
            max-width: 560px;
        }

        /* BUTTONS */
        .si-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .si-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 20px;
            border: 2px solid transparent;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all .25s var(--ease);
            text-decoration: none;
        }

        .si-btn svg { width: 16px; height: 16px; }

        .si-btn.is-white {
            background: white;
            color: var(--green);
            box-shadow: var(--shadow-sm);
        }

        .si-btn.is-white:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: var(--yellow);
        }

        .si-btn.is-yellow {
            background: var(--yellow);
            color: var(--dark);
            box-shadow: var(--shadow-yellow);
        }

        .si-btn.is-yellow:hover {
            transform: translateY(-2px);
            background: var(--yellow-dark);
        }

        /* ============================================
           FILTER
        ============================================ */
        .si-filter {
            background: white;
            border: 2px solid var(--dark);
            border-radius: var(--radius-lg);
            padding: 20px 24px;
            box-shadow: var(--shadow-xs);
        }

        .si-filter-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .si-filter-head-left {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--dark);
        }

        .si-filter-head-left svg { width: 16px; height: 16px; color: var(--green); }

        .si-filter-reset {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--gray-100);
            border: 2px solid var(--gray-200);
            color: var(--gray-600);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all .25s var(--ease);
        }

        .si-filter-reset:hover {
            background: var(--gray-200);
            color: var(--dark);
            border-color: var(--dark);
        }

        .si-filter-reset svg { width: 12px; height: 12px; }

        .si-filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
            align-items: end;
        }

        .si-field-label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: var(--dark);
            letter-spacing: .3px;
        }

        .si-input,
        .si-select {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 13.5px;
            background: white;
            color: var(--dark);
            font-weight: 500;
            transition: all .25s var(--ease);
        }

        .si-input:focus,
        .si-select:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 4px var(--green-glow);
        }

        .si-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2300923F' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
            cursor: pointer;
        }

        /* SEARCH */
        .si-search-wrap {
            position: relative;
        }

        .si-search-wrap svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--gray-400);
            pointer-events: none;
        }

        .si-search-wrap .si-input { padding-left: 38px; }

        /* ============================================
           STATS — MODERN
        ============================================ */
        .si-stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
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

        .si-stat:hover::after { transform: scale(1.25); }

        .si-stat[data-color="dark"]   { --accent: #334155; --accent-soft: #64748b; --accent-bg: #e2e8f0; --accent-fg: #334155; }
        .si-stat[data-color="green"]  { --accent: #16a34a; --accent-soft: #4ade80; --accent-bg: #dcfce7; --accent-fg: #15803d; }
        .si-stat[data-color="yellow"] { --accent: #eab308; --accent-soft: #facc15; --accent-bg: #fef9c3; --accent-fg: #a16207; }
        .si-stat[data-color="amber"]  { --accent: #f59e0b; --accent-soft: #fbbf24; --accent-bg: #ffedd5; --accent-fg: #c2410c; }
        .si-stat[data-color="red"]    { --accent: #ef4444; --accent-soft: #f87171; --accent-bg: #fee2e2; --accent-fg: #dc2626; }

        .si-stat-head {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .si-stat-label-wrap { min-width: 0; }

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

        .si-stat:hover .si-stat-icon { transform: scale(1.1) rotate(-4deg); }

        .si-stat-icon svg { width: 20px; height: 20px; }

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

        .si-stat-small {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0;
            color: var(--accent-fg);
            margin-left: 2px;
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

        @media (max-width: 1200px) {
            .si-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 760px) {
            .si-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .si-stat {
                min-height: 150px;
                padding: 18px;
            }
        }

        @media (max-width: 480px) {
            .si-stats { grid-template-columns: 1fr; }
        }

        /* ============================================
           CARD
        ============================================ */
        .si-grid-2 {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 1024px) {
            .si-grid-2 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
        }

        .si-card {
            background: white;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-xs);
            transition: border-color .3s var(--ease);
        }

        .si-card:hover { border-color: var(--gray-300); }

        .si-card-head {
            padding: 18px 22px;
            border-bottom: 2px solid var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: linear-gradient(180deg, white 0%, var(--gray-50) 100%);
        }

        .si-card-title {
            margin: 0;
            font-size: 15px;
            font-weight: 750;
            color: var(--dark);
            letter-spacing: -0.3px;
        }

        .si-card-sub {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--gray-400);
        }

        .si-card-badge {
            font-size: 11px;
            font-weight: 800;
            color: var(--green);
            background: var(--green-light);
            padding: 6px 12px;
            border-radius: 999px;
            border: 2px solid var(--green);
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
        }

        .si-card-body { padding: 22px; }

        /* ============================================
           CHART
        ============================================ */
        .si-chart {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .si-chart-inner { min-width: 650px; }

        @media (max-width: 767px) {
            .si-chart-inner { min-width: 500px; }
        }

        .si-chart-svg {
            display: block;
            width: 100%;
            height: 280px;
            overflow: visible;
        }

        @media (max-width: 767px) {
            .si-chart-svg { height: 220px; }
        }

        .si-chart-label {
            font-size: 10px;
            fill: var(--gray-400);
            font-weight: 600;
        }

        .si-chart-value {
            font-size: 10px;
            fill: var(--gray-500);
            font-weight: 800;
        }

        .si-grid-line {
            stroke: var(--gray-100);
            stroke-width: 1;
            stroke-dasharray: 4 4;
        }

        .si-chart-area { fill: rgba(0, 146, 63, .12); }

        .si-chart-line {
            fill: none;
            stroke: url(#reportLineGradient);
            stroke-width: 3;
            stroke-linecap: round;
            stroke-linejoin: round;
            filter: drop-shadow(0 4px 8px rgba(0, 146, 63, .25));
        }

        .si-chart-point {
            fill: white;
            stroke: var(--green);
            stroke-width: 3;
        }

        .si-chart-point.is-max {
            fill: var(--yellow);
            stroke: var(--dark);
            stroke-width: 3;
        }

        /* ============================================
           TOP LIST
        ============================================ */
        .si-top-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .si-top-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            background: var(--gray-50);
            border: 2px solid transparent;
            transition: all .25s var(--ease);
        }

        .si-top-item:hover {
            background: var(--green-light);
            border-color: var(--green);
            transform: translateX(4px);
        }

        .si-top-left {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .si-rank {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 8px;
            background: var(--green);
            color: white;
            font-size: 11px;
            font-weight: 800;
        }

        .si-top-item:nth-child(1) .si-rank {
            background: var(--yellow);
            color: var(--dark);
        }

        .si-top-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-top-count {
            font-size: 14px;
            font-weight: 800;
            color: var(--green);
            white-space: nowrap;
        }

        /* ============================================
           STATUS LIST
        ============================================ */
        .si-status-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .si-status-row {
            display: grid;
            grid-template-columns: 120px 1fr 50px;
            align-items: center;
            gap: 12px;
        }

        .si-status-name {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--gray-600);
        }

        .si-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--dot, var(--green));
            box-shadow: 0 0 8px var(--dot, var(--green));
        }

        .si-progress {
            height: 10px;
            overflow: hidden;
            border-radius: 999px;
            background: var(--gray-100);
        }

        .si-progress-bar {
            height: 100%;
            border-radius: 999px;
            background: var(--green);
            transition: width .5s var(--ease);
        }

        .si-status-count {
            text-align: right;
            font-size: 13px;
            font-weight: 800;
            color: var(--dark);
        }

        @media (max-width: 480px) {
            .si-status-row { grid-template-columns: 100px 1fr 40px; gap: 8px; }
            .si-status-name { font-size: 11.5px; }
        }

        /* ============================================
           TICKET TABLE (DESKTOP)
        ============================================ */
        .si-table-wrap {
            width: 100%;
            overflow-x: auto;
            display: none;
        }

        @media (min-width: 768px) {
            .si-table-wrap { display: block; }
        }

        .si-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 1000px;
        }

        .si-table thead { background: var(--gray-50); }

        .si-table th {
            padding: 14px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--gray-500);
            border-bottom: 2px solid var(--gray-200);
            white-space: nowrap;
        }

        .si-table th.is-sortable {
            cursor: pointer;
            user-select: none;
            transition: color .2s var(--ease);
        }

        .si-table th.is-sortable:hover { color: var(--green); }

        .si-table th .si-sort-icon {
            display: inline-flex;
            align-items: center;
            margin-left: 4px;
            opacity: .4;
        }

        .si-table th.is-active .si-sort-icon {
            opacity: 1;
            color: var(--green);
        }

        .si-table th .si-sort-icon svg { width: 12px; height: 12px; }

        .si-table td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--gray-100);
            color: var(--gray-700);
            vertical-align: middle;
        }

        .si-table tbody tr { transition: background .2s var(--ease); }
        .si-table tbody tr:hover { background: var(--green-light); }
        .si-table tbody tr:last-child td { border-bottom: none; }

        .si-ticket-number {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 8px;
            background: var(--dark);
            color: var(--yellow);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .5px;
            font-family: ui-monospace, "SF Mono", Menlo, monospace;
            border: 2px solid var(--dark);
        }

        .si-ticket-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--dark);
            line-height: 1.4;
            max-width: 280px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .si-user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .si-avatar {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: linear-gradient(135deg, var(--green) 0%, var(--green-dark) 100%);
            color: white;
            font-size: 12px;
            font-weight: 800;
            box-shadow: 0 4px 8px rgba(0, 146, 63, .25);
        }

        .si-avatar.is-empty {
            background: var(--gray-100);
            color: var(--gray-400);
            box-shadow: none;
        }

        .si-user-name {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--dark);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-user-role {
            font-size: 10.5px;
            color: var(--gray-400);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .si-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
            border: 2px solid transparent;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        .si-tag.is-priority-tinggi  { background: #FEF2F2; color: #DC2626; border-color: #DC2626; }
        .si-tag.is-priority-sedang  { background: #EFF6FF; color: #2563EB; border-color: #2563EB; }
        .si-tag.is-priority-rendah  { background: var(--gray-100); color: var(--gray-600); border-color: var(--gray-300); }
        .si-tag.is-priority-kritis  { background: var(--dark); color: var(--yellow); border-color: var(--dark); }
        .si-tag.is-status-baru         { background: #EFF6FF; color: #2563EB; border-color: #2563EB; }
        .si-tag.is-status-diverifikasi { background: #F5F3FF; color: #7C3AED; border-color: #7C3AED; }
        .si-tag.is-status-diproses     { background: var(--yellow-light); color: #B8AD00; border-color: var(--yellow); }
        .si-tag.is-status-menunggu     { background: var(--gray-100); color: var(--gray-600); border-color: var(--gray-300); }
        .si-tag.is-status-selesai      { background: var(--green); color: white; border-color: var(--green); }
        .si-tag.is-status-ditutup      { background: var(--dark); color: white; border-color: var(--dark); }
        .si-tag.is-status-default      { background: var(--gray-100); color: var(--gray-600); }

        .si-category-cell {
            font-size: 12px;
            color: var(--gray-600);
            font-weight: 600;
            max-width: 160px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .si-table-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: var(--radius-sm);
            background: var(--green);
            color: white;
            font-size: 11.5px;
            font-weight: 800;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
            transition: all .25s var(--ease);
            box-shadow: 0 4px 12px rgba(0, 146, 63, .25);
            border: 2px solid var(--green);
        }

        .si-table-action:hover {
            background: var(--green-dark);
            transform: translateY(-2px);
            border-color: var(--yellow);
            box-shadow: 0 8px 20px rgba(0, 146, 63, .35);
        }

        .si-table-action svg { width: 13px; height: 13px; }

        /* ============================================
           TICKET CARD LIST (MOBILE)
        ============================================ */
        .si-ticket-cards {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 16px;
        }

        @media (min-width: 768px) {
            .si-ticket-cards { display: none; }
        }

        .si-ticket-card {
            position: relative;
            display: block;
            padding: 16px;
            background: white;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            text-decoration: none;
            color: inherit;
            transition: all .2s var(--ease);
            overflow: hidden;
        }

        .si-ticket-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
            background: var(--accent, var(--green));
        }

        .si-ticket-card[data-priority="rendah"] { --accent: var(--gray-400); }
        .si-ticket-card[data-priority="sedang"] { --accent: #2563EB; }
        .si-ticket-card[data-priority="tinggi"] { --accent: #DC2626; }
        .si-ticket-card[data-priority="kritis"] { --accent: var(--dark); }

        .si-ticket-card:active {
            transform: scale(0.985);
            background: var(--gray-50);
        }

        .si-ticket-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .si-ticket-card-number {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 8px;
            background: var(--dark);
            color: var(--yellow);
            font-size: 10.5px;
            font-weight: 800;
            font-family: ui-monospace, "SF Mono", Menlo, monospace;
            letter-spacing: .4px;
        }

        .si-ticket-card-badges {
            display: flex;
            gap: 5px;
            flex-shrink: 0;
        }

        .si-ticket-card-badges .si-tag {
            font-size: 9.5px;
            padding: 3px 8px;
        }

        .si-ticket-card-title {
            margin: 0 0 12px;
            font-size: 14px;
            font-weight: 700;
            color: var(--dark);
            line-height: 1.4;
            letter-spacing: -0.2px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .si-ticket-card-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 12px;
            color: var(--gray-500);
            margin-bottom: 12px;
        }

        .si-ticket-card-meta-row {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }

        .si-ticket-card-meta-row svg {
            flex-shrink: 0;
            width: 13px;
            height: 13px;
            color: var(--gray-400);
        }

        .si-ticket-card-meta-row strong {
            color: var(--gray-700);
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-ticket-card-foot {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-top: 12px;
            border-top: 1px dashed var(--gray-200);
        }

        .si-ticket-card-cta {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            font-weight: 800;
            color: var(--green);
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .si-ticket-card-cta svg { width: 12px; height: 12px; }

        /* ============================================
           EMPTY STATE
        ============================================ */
        .si-empty {
            padding: 48px 24px;
            text-align: center;
            color: var(--gray-400);
            font-size: 13px;
        }

        .si-empty-icon {
            display: inline-flex;
            width: 64px;
            height: 64px;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: var(--green-light);
            color: var(--green);
            margin-bottom: 14px;
            border: 2px dashed var(--green);
        }

        .si-empty-icon svg { width: 30px; height: 30px; }

        .si-empty-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--dark);
        }

        .si-empty-desc {
            margin: 6px 0 0;
            font-size: 12.5px;
            color: var(--gray-400);
        }

        .si-table-foot {
            padding: 14px 22px;
            background: var(--gray-50);
            border-top: 2px solid var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .si-table-foot-info {
            font-size: 12.5px;
            color: var(--gray-500);
            font-weight: 600;
        }

        .si-table-foot-info strong {
            color: var(--dark);
            font-weight: 800;
        }

        /* ============================================
           MOBILE
        ============================================ */
        @media (max-width: 767px) {
            .si-report { gap: 16px; }

            .si-hero {
                padding: 22px 20px;
                border-radius: 18px;
            }

            .si-hero-title { font-size: 22px; }

            .si-hero-desc { font-size: 13px; }

            .si-actions { width: 100%; }

            .si-actions .si-btn {
                flex: 1;
                padding: 11px 16px;
                font-size: 13px;
            }

            .si-filter { padding: 16px; }

            .si-filter-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .si-card-body { padding: 16px; }
            .si-card-head { padding: 16px; }

            .si-card-head {
                flex-wrap: wrap;
            }

            .si-card-badge { font-size: 10px; padding: 5px 10px; }
        }

                /* ============================================
           PRINT — FULL OPTIMIZATION
        ============================================ */
        @media print {
            /* Reset layout */
            .si-report {
                gap: 10px;
            }

            /* Hero tanpa shadow + hemat warna */
            .si-hero {
                box-shadow: none;
                border: 1px solid var(--gray-300);
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Sembunyikan yang ga perlu */
            .si-actions,
            .si-filter,
            .si-table-action,
            .si-ticket-card-foot,
            .si-btn {
                display: none !important;
            }

            /* Card & stat jangan kepotong di tengah */
            .si-card,
            .si-stat,
            .si-ticket-card,
            .si-top-item,
            .si-status-row {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            /* ============================================
               TABEL — paksa tampil & compact
            ============================================ */
            .si-table-wrap {
                display: block !important;
                overflow: visible !important;
                border: 1px solid var(--gray-300);
            }

            /* Sembunyikan card mobile saat print */
            .si-ticket-cards {
                display: none !important;
            }

            .si-table {
                width: 100% !important;
                min-width: 0 !important;
                font-size: 9px !important;
                table-layout: fixed !important;
            }

            .si-table th {
                padding: 5px 4px !important;
                font-size: 8px !important;
                letter-spacing: 0 !important;
                background: var(--gray-100) !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .si-table td {
                padding: 5px 4px !important;
                font-size: 9px !important;
                word-break: break-word;
                overflow-wrap: anywhere;
            }

            /* Lebar kolom tabel — biar muat di A4 landscape */
            .si-table th:nth-child(1),
            .si-table td:nth-child(1) { width: 12% !important; }
            .si-table th:nth-child(2),
            .si-table td:nth-child(2) { width: 25% !important; }
            .si-table th:nth-child(3),
            .si-table td:nth-child(3) { width: 12% !important; }
            .si-table th:nth-child(4),
            .si-table td:nth-child(4) { width: 14% !important; }
            .si-table th:nth-child(5),
            .si-table td:nth-child(5) { width: 14% !important; }
            .si-table th:nth-child(6),
            .si-table td:nth-child(6) { width: 8% !important; }
            .si-table th:nth-child(7),
            .si-table td:nth-child(7) { width: 8% !important; }
            .si-table th:nth-child(8),
            .si-table td:nth-child(8) { width: 7% !important; }

            .si-ticket-number {
                font-size: 8px !important;
                padding: 2px 5px !important;
                border-width: 1px !important;
            }

            .si-ticket-title {
                -webkit-line-clamp: unset !important;
                font-size: 9px !important;
                max-width: none !important;
                display: block !important;
            }

            .si-avatar {
                width: 22px !important;
                height: 22px !important;
                font-size: 9px !important;
                border-radius: 6px !important;
            }

            .si-user-name { font-size: 8.5px !important; }
            .si-user-role { font-size: 7.5px !important; }
            .si-category-cell { font-size: 8.5px !important; -webkit-line-clamp: unset !important; display: block !important; }

            .si-tag {
                font-size: 7.5px !important;
                padding: 2px 5px !important;
                border-width: 1px !important;
                letter-spacing: 0 !important;
            }

            /* ============================================
               CHART — paksa masuk 1 halaman
            ============================================ */
            .si-chart {
                overflow: visible !important;
            }

            .si-chart-inner {
                min-width: 0 !important;
                width: 100% !important;
            }

            .si-chart-svg {
                width: 100% !important;
                height: auto !important;
                max-height: 220px !important;
            }

            /* ============================================
               STATS — biar ga kepotong
            ============================================ */
            .si-stats {
                grid-template-columns: repeat(3, 1fr) !important;
                gap: 8px !important;
            }

            .si-stat {
                min-height: 0 !important;
                padding: 12px !important;
                border-radius: 12px !important;
            }

            .si-stat-value {
                font-size: 22px !important;
                padding-top: 12px !important;
            }

            .si-stat-icon {
                width: 32px !important;
                height: 32px !important;
                border-radius: 10px !important;
            }

            .si-stat-icon svg {
                width: 15px !important;
                height: 15px !important;
            }

            .si-stat-label { font-size: 10px !important; }
            .si-stat-desc { font-size: 8.5px !important; }
            .si-stat-foot { font-size: 8px !important; padding: 3px 7px !important; }

            /* ============================================
               GRID 2 KOLOM — jadi 1 kolom di print
            ============================================ */
            .si-grid-2 {
                grid-template-columns: 1fr !important;
                gap: 10px !important;
            }

            /* ============================================
               CARD HEAD
            ============================================ */
            .si-card-head {
                padding: 10px 14px !important;
                border-bottom-width: 1px !important;
            }

            .si-card-body { padding: 12px !important; }

            .si-card-title { font-size: 12px !important; }
            .si-card-sub { font-size: 10px !important; }
            .si-card-badge {
                font-size: 8.5px !important;
                padding: 3px 8px !important;
                border-width: 1px !important;
            }

            /* ============================================
               TOP LIST & STATUS
            ============================================ */
            .si-top-item {
                padding: 6px 8px !important;
                border-width: 1px !important;
            }

            .si-rank {
                width: 20px !important;
                height: 20px !important;
                font-size: 9px !important;
                border-radius: 5px !important;
            }

            .si-top-name { font-size: 10px !important; }
            .si-top-count { font-size: 11px !important; }

            .si-status-row {
                grid-template-columns: 100px 1fr 40px !important;
                gap: 8px !important;
            }

            .si-status-name { font-size: 10px !important; }
            .si-status-count { font-size: 10px !important; }
            .si-progress { height: 6px !important; }

            /* ============================================
               PAGE SETUP
            ============================================ */
            @page {
                size: A4 landscape;
                margin: 12mm 10mm;
            }
        }

    </style>
        {{-- =========================================================
        HERO
    ========================================================== --}}
    <div class="si-hero">
        <div class="si-hero-inner">

            <div>
                <span class="si-hero-label">
                    <span class="si-hero-dot"></span>
                    Admin Panel
                </span>

                <h1 class="si-hero-title">
                    Laporan & <span class="si-highlight">Statistik</span>
                </h1>

                <p class="si-hero-desc">
                    Analisis data tiket helpdesk LOKABAR — pantau tren, distribusi, dan daftar tiket secara real-time.
                </p>
            </div>

            <div class="si-actions">
                <button type="button" wire:click="exportCsv" class="si-btn is-yellow">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Export CSV
                </button>

                <button type="button" onclick="window.print()" class="si-btn is-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect x="6" y="14" width="12" height="8"/>
                    </svg>
                    Cetak PDF
                </button>
            </div>

        </div>
    </div>

    {{-- =========================================================
        FILTER
    ========================================================== --}}
    <div class="si-filter">

        <div class="si-filter-head">
            <div class="si-filter-head-left">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filter Laporan
            </div>

            <button type="button" wire:click="resetFilter" class="si-filter-reset">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                </svg>
                Reset
            </button>
        </div>

        <div class="si-filter-grid">

            <div>
                <label class="si-field-label">Periode</label>
                <select wire:model.live="periodType" class="si-select">
                    <option value="month">Per Bulan</option>
                    <option value="year">Per Tahun</option>
                    <option value="custom">Custom</option>
                </select>
            </div>

            @if ($periodType === 'month')
                <div>
                    <label class="si-field-label">Bulan</label>
                    <select wire:model.live="month" class="si-select">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">
                                {{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="si-field-label">Tahun</label>
                    <select wire:model.live="year" class="si-select">
                        @foreach (range(now()->year - 3, now()->year + 1) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif ($periodType === 'year')
                <div>
                    <label class="si-field-label">Tahun</label>
                    <select wire:model.live="year" class="si-select">
                        @foreach (range(now()->year - 3, now()->year + 1) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="si-field-label">Dari</label>
                    <input type="date" wire:model.live="dateFrom" class="si-input">
                </div>

                <div>
                    <label class="si-field-label">Sampai</label>
                    <input type="date" wire:model.live="dateTo" class="si-input">
                </div>
            @endif

            <div>
                <label class="si-field-label">Kategori</label>
                <select wire:model.live="filterCategory" class="si-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="si-field-label">Unit</label>
                <select wire:model.live="filterUnit" class="si-select">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="si-field-label">Status</label>
                <select wire:model.live="filterStatus" class="si-select">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="si-field-label">Prioritas</label>
                <select wire:model.live="filterPriority" class="si-select">
                    <option value="">Semua Prioritas</option>
                    @foreach ($priorities as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="si-field-label">Cari Tiket</label>
                <div class="si-search-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input
                        type="text"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Cari nomor, judul..."
                        class="si-input"
                    >
                </div>
            </div>

        </div>
    </div>

    {{-- =========================================================
        STATISTIK UTAMA
    ========================================================== --}}
    <div class="si-stats">

        <div class="si-stat" data-color="dark">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Total Tiket</span>
                    <span class="si-stat-desc">Seluruh tiket pada periode</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ number_format($totalTiket) }}</p>
            <p class="si-stat-foot">TOTAL TIKET</p>
        </div>

        <div class="si-stat" data-color="green">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Selesai</span>
                    <span class="si-stat-desc">Tiket terselesaikan</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ number_format($tiketSelesai) }}</p>
            <p class="si-stat-foot">SELESAI</p>
        </div>

        <div class="si-stat" data-color="yellow">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Diproses</span>
                    <span class="si-stat-desc">Sedang dalam penanganan</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15.5 14"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ number_format($tiketDiproses) }}</p>
            <p class="si-stat-foot">DALAM PROSES</p>
        </div>

        <div class="si-stat" data-color="red">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Prioritas Tinggi</span>
                    <span class="si-stat-desc">Perlu perhatian khusus</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.3 3.8 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.8a2 2 0 0 0-3.4 0Z"/>
                        <path d="M12 9v4"/>
                        <path d="M12 17h.01"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ number_format($tiketPrioritasTinggi) }}</p>
            <p class="si-stat-foot">PRIORITAS TINGGI</p>
        </div>

        <div class="si-stat" data-color="amber">
            <div class="si-stat-head">
                <div class="si-stat-label-wrap">
                    <span class="si-stat-label">Rata-rata Selesai</span>
                    <span class="si-stat-desc">Waktu penyelesaian tiket</span>
                </div>
                <span class="si-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 16 14"/>
                    </svg>
                </span>
            </div>
            <p class="si-stat-value">{{ $avgSelesai }} <span class="si-stat-small">jam</span></p>
            <p class="si-stat-foot">RATA-RATA WAKTU</p>
        </div>

    </div>

    {{-- =========================================================
        GRAFIK + TOP KATEGORI
    ========================================================== --}}
    <div class="si-grid-2">

        <div class="si-card">
            <div class="si-card-head">
                <div>
                    <h2 class="si-card-title">Tiket per Bulan</h2>
                    <p class="si-card-sub">Tren pembuatan tiket 12 bulan terakhir</p>
                </div>
                <span class="si-card-badge">12 Bulan</span>
            </div>

            <div class="si-card-body">
                @php
                    $chartWidth = 760;
                    $chartHeight = 250;
                    $paddingLeft = 45;
                    $paddingRight = 15;
                    $paddingTop = 20;
                    $paddingBottom = 45;
                    $plotWidth = $chartWidth - $paddingLeft - $paddingRight;
                    $plotHeight = $chartHeight - $paddingTop - $paddingBottom;
                    $pointCount = count($chartData);
                    $points = [];

                    if ($pointCount > 0) {
                        foreach ($chartData as $index => $value) {
                            $x = $paddingLeft + (
                                $pointCount === 1
                                    ? 0
                                    : ($index / ($pointCount - 1)) * $plotWidth
                            );

                            $y = $paddingTop + $plotHeight - (
                                $maxChartValue > 0
                                    ? ($value / $maxChartValue) * $plotHeight
                                    : 0
                            );

                            $points[] = [
                                'x' => $x,
                                'y' => $y,
                                'value' => $value,
                                'isMax' => $value === $maxChartValue && $value > 0,
                            ];
                        }
                    }

                    $polylinePoints = collect($points)
                        ->map(fn ($point) => $point['x'] . ',' . $point['y'])
                        ->implode(' ');

                    $areaPoints = $polylinePoints;

                    if (count($points)) {
                        $areaPoints .= ' ' . end($points)['x'] . ',' . ($paddingTop + $plotHeight);
                        $areaPoints .= ' ' . $points[0]['x'] . ',' . ($paddingTop + $plotHeight);
                    }
                @endphp

                @if ($pointCount)
                    <div class="si-chart">
                        <div class="si-chart-inner">
                            <svg
                                class="si-chart-svg"
                                viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
                                preserveAspectRatio="none"
                            >
                                <defs>
                                    <linearGradient id="reportLineGradient" x1="0" y1="0" x2="1" y2="0">
                                        <stop offset="0%" stop-color="#00923F"/>
                                        <stop offset="70%" stop-color="#00B84F"/>
                                        <stop offset="100%" stop-color="#FFF500"/>
                                    </linearGradient>
                                    <linearGradient id="reportAreaGradient" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="rgba(0, 146, 63, 0.28)"/>
                                        <stop offset="100%" stop-color="rgba(0, 146, 63, 0.02)"/>
                                    </linearGradient>
                                </defs>

                                @for ($i = 0; $i <= 4; $i++)
                                    @php
                                        $gridY = $paddingTop + ($i / 4) * $plotHeight;
                                        $gridValue = round($maxChartValue * (1 - $i / 4));
                                    @endphp

                                    <line
                                        x1="{{ $paddingLeft }}"
                                        y1="{{ $gridY }}"
                                        x2="{{ $chartWidth - $paddingRight }}"
                                        y2="{{ $gridY }}"
                                        class="si-grid-line"
                                    />

                                    <text
                                        x="{{ $paddingLeft - 8 }}"
                                        y="{{ $gridY + 4 }}"
                                        text-anchor="end"
                                        class="si-chart-label"
                                    >
                                        {{ $gridValue }}
                                    </text>
                                @endfor

                                @if (count($points))
                                    <polygon
                                        points="{{ $areaPoints }}"
                                        fill="url(#reportAreaGradient)"
                                    />

                                    <polyline
                                        points="{{ $polylinePoints }}"
                                        class="si-chart-line"
                                    />

                                    @foreach ($points as $index => $point)
                                        <circle
                                            cx="{{ $point['x'] }}"
                                            cy="{{ $point['y'] }}"
                                            r="{{ $point['isMax'] ? 6 : 5 }}"
                                            class="si-chart-point {{ $point['isMax'] ? 'is-max' : '' }}"
                                        />

                                        <text
                                            x="{{ $point['x'] }}"
                                            y="{{ max(14, $point['y'] - 12) }}"
                                            text-anchor="middle"
                                            class="si-chart-value"
                                        >
                                            {{ $point['value'] }}
                                        </text>
                                    @endforeach
                                @endif

                                @foreach ($chartLabels as $index => $label)
                                    @if (isset($points[$index]))
                                        <text
                                            x="{{ $points[$index]['x'] }}"
                                            y="{{ $chartHeight - 15 }}"
                                            text-anchor="middle"
                                            class="si-chart-label"
                                        >
                                            {{ $label }}
                                        </text>
                                    @endif
                                @endforeach
                            </svg>
                        </div>
                    </div>
                @else
                    <div class="si-empty">
                        <div class="si-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18"/>
                                <path d="M18 17V9"/>
                                <path d="M13 17V5"/>
                            </svg>
                        </div>
                        <p class="si-empty-title">Belum ada data</p>
                        <p class="si-empty-desc">Data tiket akan muncul di sini.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="si-card">
            <div class="si-card-head">
                <div>
                    <h2 class="si-card-title">Top 5 Kategori</h2>
                    <p class="si-card-sub">Kategori dengan tiket terbanyak</p>
                </div>
            </div>

            <div class="si-card-body">
                @if ($topCategories->count())
                    <div class="si-top-list">
                        @foreach ($topCategories as $index => $category)
                            <div class="si-top-item">
                                <div class="si-top-left">
                                    <span class="si-rank">{{ $index + 1 }}</span>
                                    <span class="si-top-name">
                                        {{ $category->category->name ?? 'Tanpa Kategori' }}
                                    </span>
                                </div>
                                <span class="si-top-count">{{ $category->total }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="si-empty">
                        <div class="si-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 7h-9"/>
                                <path d="M14 17H5"/>
                                <circle cx="17" cy="17" r="3"/>
                                <circle cx="7" cy="7" r="3"/>
                            </svg>
                        </div>
                        <p class="si-empty-title">Belum ada data</p>
                        <p class="si-empty-desc">Data kategori akan muncul di sini.</p>
                    </div>
                @endif
            </div>
        </div>

    </div>

    {{-- =========================================================
        DAFTAR TIKET
    ========================================================== --}}
    <div class="si-card">

        <div class="si-card-head">
            <div>
                <h2 class="si-card-title">Daftar Tiket</h2>
                <p class="si-card-sub">Detail tiket sesuai filter yang aktif</p>
            </div>
            <span class="si-card-badge">
                {{ $ticketList->count() }} dari {{ $totalTiket }}
            </span>
        </div>

        @if ($ticketList->count())

            {{-- ===== DESKTOP: TABLE ===== --}}
            <div class="si-table-wrap">
                <table class="si-table">
                    <thead>
                        <tr>
                            <th
                                class="is-sortable {{ $sortField === 'ticket_number' ? 'is-active' : '' }}"
                                wire:click="sortBy('ticket_number')"
                            >
                                No. Tiket
                                <span class="si-sort-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 12 3 18 9"/>
                                        <polyline points="6 15 12 21 18 15"/>
                                    </svg>
                                </span>
                            </th>

                            <th
                                class="is-sortable {{ $sortField === 'title' ? 'is-active' : '' }}"
                                wire:click="sortBy('title')"
                            >
                                Judul
                                <span class="si-sort-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 12 3 18 9"/>
                                        <polyline points="6 15 12 21 18 15"/>
                                    </svg>
                                </span>
                            </th>

                            <th>Kategori</th>
                            <th>Pelapor</th>
                            <th>Petugas</th>

                            <th
                                class="is-sortable {{ $sortField === 'priority' ? 'is-active' : '' }}"
                                wire:click="sortBy('priority')"
                            >
                                Prioritas
                                <span class="si-sort-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 12 3 18 9"/>
                                        <polyline points="6 15 12 21 18 15"/>
                                    </svg>
                                </span>
                            </th>

                            <th
                                class="is-sortable {{ $sortField === 'status' ? 'is-active' : '' }}"
                                wire:click="sortBy('status')"
                            >
                                Status
                                <span class="si-sort-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 12 3 18 9"/>
                                        <polyline points="6 15 12 21 18 15"/>
                                    </svg>
                                </span>
                            </th>

                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($ticketList as $ticket)
                            @php
                                $statusKey = in_array($ticket->status, [
                                    'baru', 'diverifikasi', 'diproses',
                                    'menunggu', 'selesai', 'ditutup',
                                ]) ? $ticket->status : 'default';

                                $priorityKey = in_array($ticket->priority, [
                                    'rendah', 'sedang', 'tinggi', 'kritis',
                                ]) ? $ticket->priority : 'rendah';
                            @endphp

                            <tr wire:key="ticket-row-{{ $ticket->id }}">

                                <td>
                                    <span class="si-ticket-number">
                                        {{ $ticket->ticket_number }}
                                    </span>
                                </td>

                                <td>
                                    <div class="si-ticket-title">
                                        {{ $ticket->title }}
                                    </div>
                                </td>

                                <td>
                                    <div class="si-category-cell">
                                        {{ $ticket->category->name ?? '-' }}
                                    </div>
                                </td>

                                <td>
                                    <div class="si-user-cell">
                                        <div class="si-avatar">
                                            {{ strtoupper(substr($ticket->user->name ?? 'U', 0, 1)) }}
                                        </div>
                                        <div style="min-width:0;">
                                            <div class="si-user-name">
                                                {{ $ticket->user->name ?? 'Unknown' }}
                                            </div>
                                            <div class="si-user-role">
                                                {{ $ticket->user->role?->name ?? 'Pelapor' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    @if ($ticket->assignedTo)
                                        <div class="si-user-cell">
                                            <div class="si-avatar">
                                                {{ strtoupper(substr($ticket->assignedTo->name ?? 'P', 0, 1)) }}
                                            </div>
                                            <div style="min-width:0;">
                                                <div class="si-user-name">
                                                    {{ $ticket->assignedTo->name }}
                                                </div>
                                                <div class="si-user-role">
                                                    Petugas
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="si-user-cell">
                                            <div class="si-avatar is-empty">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;">
                                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                                </svg>
                                            </div>
                                            <div class="si-user-name" style="color:var(--gray-400);font-weight:500;">
                                                Belum ditugaskan
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                <td>
                                    <span class="si-tag is-priority-{{ $priorityKey }}">
                                        {{ ucfirst($ticket->priority) }}
                                    </span>
                                </td>

                                <td>
                                    <span class="si-tag is-status-{{ $statusKey }}">
                                        {{ ucfirst($ticket->status) }}
                                    </span>
                                </td>

                                <td>
                                    <a href="{{ route('tickets.show', $ticket) }}" class="si-table-action">
                                        Lihat
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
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


            {{-- ===== MOBILE: CARD LIST ===== --}}
            <div class="si-ticket-cards">

                @foreach ($ticketList as $ticket)
                    @php
                        $statusKey = in_array($ticket->status, [
                            'baru', 'diverifikasi', 'diproses',
                            'menunggu', 'selesai', 'ditutup',
                        ]) ? $ticket->status : 'default';

                        $priorityKey = in_array($ticket->priority, [
                            'rendah', 'sedang', 'tinggi', 'kritis',
                        ]) ? $ticket->priority : 'rendah';
                    @endphp

                    <a
                        href="{{ route('tickets.show', $ticket) }}"
                        class="si-ticket-card"
                        data-priority="{{ $priorityKey }}"
                        wire:key="ticket-card-{{ $ticket->id }}"
                    >
                        <div class="si-ticket-card-head">
                            <span class="si-ticket-card-number">
                                {{ $ticket->ticket_number }}
                            </span>

                            <div class="si-ticket-card-badges">
                                <span class="si-tag is-priority-{{ $priorityKey }}">
                                    {{ ucfirst($ticket->priority) }}
                                </span>
                                <span class="si-tag is-status-{{ $statusKey }}">
                                    {{ ucfirst($ticket->status) }}
                                </span>
                            </div>
                        </div>

                        <h3 class="si-ticket-card-title">
                            {{ $ticket->title }}
                        </h3>

                        <div class="si-ticket-card-meta">

                            <div class="si-ticket-card-meta-row">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                                </svg>
                                <strong>{{ $ticket->category->name ?? 'Tanpa kategori' }}</strong>
                            </div>

                            <div class="si-ticket-card-meta-row">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                <strong>{{ $ticket->user->name ?? '-' }}</strong>
                            </div>

                            <div class="si-ticket-card-meta-row">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="8.5" cy="7" r="4"/>
                                    <line x1="20" y1="8" x2="20" y2="14"/>
                                    <line x1="23" y1="11" x2="17" y2="11"/>
                                </svg>
                                <strong>{{ $ticket->assignedTo->name ?? 'Belum ditugaskan' }}</strong>
                            </div>

                        </div>

                        <div class="si-ticket-card-foot">
                            <span class="si-ticket-card-cta">
                                Lihat Detail
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach

            </div>

            <div class="si-table-foot">
                <div class="si-table-foot-info">
                    Menampilkan <strong>{{ $ticketList->count() }}</strong>
                    dari <strong>{{ $totalTiket }}</strong> tiket
                </div>
            </div>

        @else

            <div class="si-empty">
                <div class="si-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                </div>
                <p class="si-empty-title">Belum ada tiket</p>
                <p class="si-empty-desc">Tidak ada tiket yang sesuai dengan filter yang aktif.</p>
            </div>

        @endif

    </div>

    {{-- =========================================================
        DISTRIBUSI STATUS
    ========================================================== --}}
    <div class="si-card">

        <div class="si-card-head">
            <div>
                <h2 class="si-card-title">Distribusi Status Tiket</h2>
                <p class="si-card-sub">Ringkasan tiket berdasarkan status</p>
            </div>
        </div>

        <div class="si-card-body">
            @php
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

                $statusTotal = array_sum($statusDist);
            @endphp

            <div class="si-status-list">
                @foreach ($statusLabels as $statusKey => $statusLabel)
                    @php
                        $statusCount = (int) ($statusDist[$statusKey] ?? 0);

                        $statusPercentage = $statusTotal > 0
                            ? round(($statusCount / $statusTotal) * 100)
                            : 0;
                    @endphp

                    <div class="si-status-row">
                        <span class="si-status-name">
                            <span
                                class="si-status-dot"
                                style="--dot: {{ $statusColors[$statusKey] }};"
                            ></span>
                            {{ $statusLabel }}
                        </span>

                        <div class="si-progress">
                            <div
                                class="si-progress-bar"
                                style="
                                    width: {{ $statusPercentage }}%;
                                    background: {{ $statusColors[$statusKey] }};
                                "
                            ></div>
                        </div>

                        <span class="si-status-count">
                            {{ $statusCount }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

    </div>

</div>