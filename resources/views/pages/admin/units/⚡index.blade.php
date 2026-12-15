<?php

use App\Models\Unit;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $code = '';
    public string $description = '';
    public bool $is_active = true;

    protected $queryString = ['search'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'code', 'description']);
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();

        $unit = Unit::findOrFail($id);

        $this->editingId = $unit->id;
        $this->name = $unit->name;
        $this->code = $unit->code ?? '';
        $this->description = $unit->description ?? '';
        $this->is_active = (bool) $unit->is_active;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editingId', 'name', 'code', 'description']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Nama unit wajib diisi.',
        ]);

        if ($this->editingId) {
            Unit::findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Unit berhasil diperbarui.');
        } else {
            Unit::create($validated);
            session()->flash('success', 'Unit berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function toggleStatus(int $id): void
    {
        $unit = Unit::findOrFail($id);
        $unit->update(['is_active' => ! $unit->is_active]);
        session()->flash('success', 'Status unit berhasil diubah.');
    }

    public function delete(int $id): void
    {
        $unit = Unit::findOrFail($id);

        if ($unit->users()->exists()) {
            session()->flash('error', 'Unit tidak dapat dihapus karena masih digunakan oleh pengguna.');
            return;
        }

        $unit->delete();
        session()->flash('success', 'Unit berhasil dihapus.');
    }

    public function with(): array
    {
        return [
            'units' => Unit::query()
                ->withCount('users')
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%"))
                ->orderBy('name')
                ->paginate(10),
        ];
    }
};
?>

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
            --shadow-md: 0 10px 30px rgba(11,18,32,0.08);
            --shadow-xl: 0 25px 60px rgba(11,18,32,0.15);
            --ease: cubic-bezier(0.22, 1, 0.36, 1);

            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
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
            background: white;
            color: var(--green);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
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
           ALERT
        ============================================ */

        .si-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 16px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            animation: si-slide-down 0.4s var(--ease);
        }

        .si-alert svg {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
        }

        .si-alert.is-success {
            background: var(--green-light);
            border: 1px solid rgba(41,140,55,0.25);
            color: #175623;
        }

        .si-alert.is-error {
            background: #fef2f2;
            border: 1px solid rgba(220,38,38,0.25);
            color: #991b1b;
        }

        @keyframes si-slide-down {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ============================================
           TOOLBAR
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
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            display: none;
        }

        @media (min-width: 768px) {
            .si-table-wrap { display: block; }
        }

        .si-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }

        .si-table thead th {
            padding: 13px 20px;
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

        .si-table thead th.is-center { text-align: center; }
        .si-table thead th.is-right { text-align: right; }

        .si-table tbody tr { transition: background 0.15s var(--ease); }
        .si-table tbody tr:hover { background: var(--ink-50); }

        .si-table tbody td {
            padding: 14px 20px;
            font-size: 13.5px;
            color: var(--ink-700);
            border-bottom: 1px solid var(--ink-100);
            vertical-align: middle;
        }

        .si-table tbody tr:last-child td { border-bottom: none; }

        .si-table tbody td.is-center { text-align: center; }
        .si-table tbody td.is-right { text-align: right; }

        /* Unit cell */
        .si-unit-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .si-unit-icon {
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: var(--green-light);
            color: var(--green);
        }

        .si-unit-icon svg { width: 18px; height: 18px; }

        .si-unit-info { min-width: 0; }

        .si-unit-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-900);
        }

        .si-unit-desc {
            font-size: 12px;
            color: var(--ink-400);
            margin-top: 2px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 320px;
        }

        /* Code badge */
        .si-code {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 700;
            color: var(--ink-900);
            background: var(--ink-100);
            padding: 4px 9px;
            border-radius: 6px;
            letter-spacing: -0.2px;
            white-space: nowrap;
        }

        /* User count */
        .si-count {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-count svg {
            width: 13px;
            height: 13px;
            color: var(--ink-400);
        }

        /* Status badge */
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

        .si-badge.is-active {
            background: #ecfdf5;
            color: #059669;
        }

        .si-badge.is-inactive {
            background: var(--ink-100);
            color: var(--ink-500);
        }

        /* Action buttons */
        .si-actions-cell {
            display: flex;
            gap: 6px;
            justify-content: flex-end;
        }

        .si-icon-btn {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--ink-200);
            border-radius: 9px;
            background: white;
            color: var(--ink-500);
            cursor: pointer;
            transition: all 0.2s var(--ease);
        }

        .si-icon-btn svg { width: 14px; height: 14px; }

        .si-icon-btn:hover {
            border-color: rgba(41,140,55,0.4);
            color: var(--green);
            background: #fbfdfb;
        }

        .si-icon-btn.is-danger:hover {
            border-color: rgba(220,38,38,0.4);
            color: var(--danger);
            background: #fef2f2;
        }

        /* Pagination */
        .si-pagination {
            padding: 16px 20px;
            border-top: 1px solid var(--ink-100);
        }

        /* ============================================
           MOBILE CARD LIST
        ============================================ */

        .si-units-cards {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        @media (min-width: 768px) {
            .si-units-cards { display: none; }
        }

        .si-unit-card {
            position: relative;
            padding: 16px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
            transition: all 0.2s var(--ease);
        }

        .si-unit-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
            background: var(--accent, var(--green));
        }

        .si-unit-card.is-active { --accent: var(--green); }
        .si-unit-card.is-inactive { --accent: var(--ink-300); }

        .si-unit-card.is-inactive {
            opacity: 0.75;
        }

        .si-unit-card-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 12px;
        }

        .si-unit-card-icon {
            flex-shrink: 0;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--green-light);
            color: var(--green);
        }

        .si-unit-card.is-inactive .si-unit-card-icon {
            background: var(--ink-100);
            color: var(--ink-400);
        }

        .si-unit-card-icon svg {
            width: 22px;
            height: 22px;
        }

        .si-unit-card-info {
            flex: 1;
            min-width: 0;
        }

        .si-unit-card-name {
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

        .si-unit-card-code {
            margin: 4px 0 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--ink-500);
            background: var(--ink-100);
            padding: 3px 8px;
            border-radius: 5px;
            display: inline-block;
            letter-spacing: -0.2px;
        }

        .si-unit-card-status {
            flex-shrink: 0;
        }

        .si-unit-card-status .si-badge {
            font-size: 10.5px;
            padding: 3px 9px;
        }

        .si-unit-card-desc {
            margin: 0 0 12px;
            font-size: 12.5px;
            line-height: 1.5;
            color: var(--ink-500);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .si-unit-card-desc.is-empty {
            color: var(--ink-300);
            font-style: italic;
        }

        .si-unit-card-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-top: 1px dashed var(--ink-200);
            border-bottom: 1px dashed var(--ink-200);
            font-size: 12.5px;
            color: var(--ink-600);
        }

        .si-unit-card-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }

        .si-unit-card-meta-item svg {
            width: 14px;
            height: 14px;
            color: var(--ink-400);
        }

        .si-unit-card-meta-item strong {
            color: var(--ink-900);
            font-weight: 800;
        }

        .si-unit-card-foot {
            display: flex;
            gap: 8px;
            padding-top: 12px;
        }

        .si-unit-card-foot .si-card-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid var(--ink-200);
            background: white;
            color: var(--ink-600);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s var(--ease);
        }

        .si-unit-card-foot .si-card-btn svg {
            width: 14px;
            height: 14px;
        }

        .si-unit-card-foot .si-card-btn:hover {
            border-color: rgba(41,140,55,0.4);
            color: var(--green);
            background: #fbfdfb;
        }

        .si-unit-card-foot .si-card-btn.is-danger {
            color: var(--danger);
            border-color: rgba(220,38,38,0.25);
        }

        .si-unit-card-foot .si-card-btn.is-danger:hover {
            background: #fef2f2;
            border-color: rgba(220,38,38,0.5);
        }

        /* ============================================
           EMPTY STATE
        ============================================ */

        .si-empty-wrap {
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
        }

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
           MODAL
        ============================================ */

        .si-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1000;
            background: rgba(11,18,32,0.55);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: si-fade-in 0.2s var(--ease);
        }

        @keyframes si-fade-in {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        .si-modal {
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 18px;
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            animation: si-scale-in 0.25s var(--ease);
        }

        @keyframes si-scale-in {
            from { opacity: 0; transform: scale(0.95) translateY(10px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        .si-modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--ink-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .si-modal-title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -0.3px;
        }

        .si-modal-close {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 8px;
            background: var(--ink-100);
            color: var(--ink-500);
            cursor: pointer;
            transition: all 0.2s var(--ease);
        }

        .si-modal-close:hover {
            background: var(--ink-200);
            color: var(--ink-800);
        }

        .si-modal-body { padding: 22px 24px; }

        .si-modal-footer {
            padding: 16px 24px;
            background: var(--ink-50);
            border-top: 1px solid var(--ink-100);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Form */
        .si-field { margin-bottom: 16px; }
        .si-field:last-child { margin-bottom: 0; }

        .si-label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-label .req { color: var(--danger); }
        .si-label .opt {
            font-weight: 500;
            color: var(--ink-400);
            font-size: 11.5px;
        }

        .si-input,
        .si-textarea {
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

        .si-input:focus,
        .si-textarea:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
        }

        .si-textarea {
            resize: vertical;
            min-height: 80px;
        }

        .si-input.has-error,
        .si-textarea.has-error {
            border-color: var(--danger);
            background: #fffafa;
        }

        .si-error {
            margin-top: 6px;
            font-size: 12px;
            color: var(--danger);
            font-weight: 500;
        }

        /* Checkbox */
        .si-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 13.5px;
            color: var(--ink-700);
            font-weight: 500;
        }

        .si-checkbox input {
            width: 18px;
            height: 18px;
            accent-color: var(--green);
            cursor: pointer;
        }

        /* Modal buttons */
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
           ANIMATIONS
        ============================================ */

        .si-fade-up {
            animation: si-fade-up 0.5s var(--ease) both;
        }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-admin * {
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

            .si-pagination {
                padding: 14px 16px;
            }

            .si-modal {
                border-radius: 16px;
                max-height: calc(100vh - 40px);
                overflow-y: auto;
            }

            .si-modal-header {
                padding: 16px 20px;
            }

            .si-modal-body {
                padding: 18px 20px;
            }

            .si-modal-footer {
                padding: 14px 20px;
                flex-direction: column-reverse;
                gap: 8px;
            }

            .si-modal-footer .si-btn {
                width: 100%;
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
                    Manajemen Unit
                </h1>

                <p class="si-hero-desc">
                    Kelola unit kerja yang digunakan dalam sistem LOKABAR.
                </p>
            </div>

            <button type="button" wire:click="openCreate" class="si-hero-action">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Tambah Unit
            </button>

        </div>
    </div>


    {{-- =====================================================
         ALERT
    ====================================================== --}}
    @if (session('success'))
        <div class="si-alert is-success si-fade-up">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="si-alert is-error si-fade-up">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif


    {{-- =====================================================
         TOOLBAR
    ====================================================== --}}
    <div class="si-toolbar si-fade-up">
        <div class="si-search">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari unit atau kode..."
            >
        </div>

        <div class="si-toolbar-count">
            {{ $units->total() }} unit
        </div>
    </div>


    {{-- =====================================================
         DATA: TABLE (DESKTOP) + CARDS (MOBILE) + EMPTY
    ====================================================== --}}
    @if ($units->count())

        {{-- ===== DESKTOP: TABLE ===== --}}
        <div class="si-table-wrap si-fade-up">
            <table class="si-table">
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Kode</th>
                        <th class="is-center">Pengguna</th>
                        <th class="is-center">Status</th>
                        <th class="is-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($units as $unit)
                        <tr wire:key="unit-row-{{ $unit->id }}">

                            <td>
                                <div class="si-unit-cell">
                                    <span class="si-unit-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 21h18"/>
                                            <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                                            <path d="M9 7h1"/><path d="M14 7h1"/>
                                            <path d="M9 11h1"/><path d="M14 11h1"/>
                                            <path d="M9 15h1"/><path d="M14 15h1"/>
                                        </svg>
                                    </span>
                                    <div class="si-unit-info">
                                        <div class="si-unit-name">{{ $unit->name }}</div>
                                        @if ($unit->description)
                                            <div class="si-unit-desc" title="{{ $unit->description }}">
                                                {{ \Illuminate\Support\Str::limit($unit->description, 60) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td>
                                @if ($unit->code)
                                    <span class="si-code">{{ $unit->code }}</span>
                                @else
                                    <span style="color:var(--ink-300);">—</span>
                                @endif
                            </td>

                            <td class="is-center">
                                <span class="si-count">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                    </svg>
                                    {{ $unit->users_count }}
                                </span>
                            </td>

                            <td class="is-center">
                                <span class="si-badge {{ $unit->is_active ? 'is-active' : 'is-inactive' }}">
                                    {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="is-right">
                                <div class="si-actions-cell">

                                    <button
                                        type="button"
                                        wire:click="openEdit({{ $unit->id }})"
                                        class="si-icon-btn"
                                        title="Edit unit"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="toggleStatus({{ $unit->id }})"
                                        class="si-icon-btn"
                                        title="Toggle status"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="23 4 23 10 17 10"/>
                                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="delete({{ $unit->id }})"
                                        wire:confirm="Yakin ingin menghapus unit ini?"
                                        class="si-icon-btn is-danger"
                                        title="Hapus unit"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                                        </svg>
                                    </button>

                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="si-pagination">
                {{ $units->links() }}
            </div>
        </div>


        {{-- ===== MOBILE: CARD LIST ===== --}}
        <div class="si-units-cards si-fade-up">

            @foreach ($units as $unit)

                <div
                    class="si-unit-card {{ $unit->is_active ? 'is-active' : 'is-inactive' }}"
                    wire:key="unit-card-{{ $unit->id }}"
                >

                    <div class="si-unit-card-head">

                        <div class="si-unit-card-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 21h18"/>
                                <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                                <path d="M9 7h1"/><path d="M14 7h1"/>
                                <path d="M9 11h1"/><path d="M14 11h1"/>
                                <path d="M9 15h1"/><path d="M14 15h1"/>
                            </svg>
                        </div>

                        <div class="si-unit-card-info">
                            <h3 class="si-unit-card-name" title="{{ $unit->name }}">
                                {{ $unit->name }}
                            </h3>
                            @if ($unit->code)
                                <span class="si-unit-card-code">{{ $unit->code }}</span>
                            @endif
                        </div>

                        <div class="si-unit-card-status">
                            <span class="si-badge {{ $unit->is_active ? 'is-active' : 'is-inactive' }}">
                                {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                    </div>

                    @if ($unit->description)
                        <p class="si-unit-card-desc">
                            {{ $unit->description }}
                        </p>
                    @else
                        <p class="si-unit-card-desc is-empty">
                            Tidak ada deskripsi
                        </p>
                    @endif

                    <div class="si-unit-card-meta">
                        <div class="si-unit-card-meta-item">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                            </svg>
                            <strong>{{ $unit->users_count }}</strong> pengguna
                        </div>
                    </div>

                    <div class="si-unit-card-foot">

                        <button
                            type="button"
                            wire:click="openEdit({{ $unit->id }})"
                            class="si-card-btn"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                            </svg>
                            Edit
                        </button>

                        <button
                            type="button"
                            wire:click="toggleStatus({{ $unit->id }})"
                            class="si-card-btn"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="23 4 23 10 17 10"/>
                                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                            </svg>
                            {{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>

                        <button
                            type="button"
                            wire:click="delete({{ $unit->id }})"
                            wire:confirm="Yakin ingin menghapus unit ini?"
                            class="si-card-btn is-danger"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                            </svg>
                            Hapus
                        </button>

                    </div>

                </div>

            @endforeach

            {{-- Pagination di mobile --}}
            <div style="padding: 8px 0;">
                {{ $units->links() }}
            </div>

        </div>

    @else

        {{-- ===== EMPTY STATE ===== --}}
        <div class="si-empty-wrap si-fade-up">
            <div class="si-empty">
                <div class="si-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"/>
                        <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                    </svg>
                </div>
                <p class="si-empty-title">
                    {{ $search ? 'Unit tidak ditemukan' : 'Belum ada unit' }}
                </p>
                <p class="si-empty-desc">
                    {{ $search ? 'Coba kata kunci lain atau reset pencarian.' : 'Klik "Tambah Unit" untuk membuat unit pertama.' }}
                </p>
            </div>
        </div>

    @endif


    {{-- =====================================================
         MODAL
    ====================================================== --}}
    @if ($showModal)
        <div class="si-modal-backdrop" wire:click.self="closeModal">
            <div class="si-modal">

                <div class="si-modal-header">
                    <h2 class="si-modal-title">
                        {{ $editingId ? 'Edit Unit' : 'Tambah Unit Baru' }}
                    </h2>

                    <button type="button" wire:click="closeModal" class="si-modal-close">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="save">

                    <div class="si-modal-body">

                        {{-- Nama --}}
                        <div class="si-field">
                            <label for="name" class="si-label">
                                Nama Unit <span class="req">*</span>
                            </label>
                            <input
                                id="name"
                                type="text"
                                wire:model="name"
                                placeholder="Contoh: Sub Bagian IT"
                                class="si-input @error('name') has-error @enderror"
                            >
                            @error('name')
                                <p class="si-error">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Kode --}}
                        <div class="si-field">
                            <label for="code" class="si-label">
                                Kode Unit <span class="opt">(opsional)</span>
                            </label>
                            <input
                                id="code"
                                type="text"
                                wire:model="code"
                                placeholder="Contoh: IT"
                                class="si-input @error('code') has-error @enderror"
                            >
                            @error('code')
                                <p class="si-error">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Deskripsi --}}
                        <div class="si-field">
                            <label for="description" class="si-label">
                                Deskripsi <span class="opt">(opsional)</span>
                            </label>
                            <textarea
                                id="description"
                                wire:model="description"
                                rows="3"
                                placeholder="Deskripsi singkat unit..."
                                class="si-textarea @error('description') has-error @enderror"
                            ></textarea>
                            @error('description')
                                <p class="si-error">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Status --}}
                        <div class="si-field">
                            <label class="si-checkbox">
                                <input type="checkbox" wire:model="is_active">
                                Aktifkan unit ini
                            </label>
                        </div>

                    </div>

                    <div class="si-modal-footer">
                        <button type="button" wire:click="closeModal" class="si-btn is-ghost">
                            Batal
                        </button>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="si-btn is-primary"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            {{ $editingId ? 'Simpan Perubahan' : 'Tambah Unit' }}
                        </button>
                    </div>

                </form>

            </div>
        </div>
    @endif

</div>