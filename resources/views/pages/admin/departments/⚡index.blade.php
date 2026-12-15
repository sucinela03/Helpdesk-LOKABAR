<?php

use App\Models\Department;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $description = '';
    public bool $is_active = true;

    protected $queryString = ['search'];

    public function updatingSearch(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'description']);
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $dept = Department::findOrFail($id);
        $this->editingId = $dept->id;
        $this->name = $dept->name;
        $this->description = $dept->description ?? '';
        $this->is_active = $dept->is_active;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editingId', 'name', 'description']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']);

        if ($this->editingId) {
            Department::findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Departemen berhasil diperbarui.');
        } else {
            Department::create($validated);
            session()->flash('success', 'Departemen berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function toggleStatus(int $id): void
    {
        $dept = Department::findOrFail($id);
        $dept->update(['is_active' => ! $dept->is_active]);
        session()->flash('success', 'Status departemen berhasil diubah.');
    }

    public function delete(int $id): void
    {
        $dept = Department::withCount('categories')->findOrFail($id);

        if ($dept->categories_count > 0) {
            session()->flash('error', "Tidak dapat menghapus. Masih ada {$dept->categories_count} kategori terkait.");
            return;
        }

        $dept->delete();
        session()->flash('success', 'Departemen berhasil dihapus.');
    }

    public function with(): array
    {
        return [
            'departments' => Department::query()
                ->withCount('categories')
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('name')
                ->paginate(10),
        ];
    }
}
?>

<div class="si-admin">
    <style>
        /* sama persis dengan unit — reuse style */
        .si-admin { --green: #298c37; --green-dark: #1f6f2b; --green-light: #eef8f0; --ink-900: #0b1220; --ink-800: #111827; --ink-700: #1f2937; --ink-600: #374151; --ink-500: #4b5563; --ink-400: #6b7280; --ink-300: #9ca3af; --ink-200: #e5e7eb; --ink-100: #f3f4f6; --ink-50: #f9fafb; --danger: #dc2626; --radius-lg: 16px; --radius-xl: 20px; --ease: cubic-bezier(0.22,1,0.36,1); display: flex; flex-direction: column; gap: 20px; width: 100%; }
        .si-admin * { box-sizing: border-box; }
        .si-hero { position: relative; overflow: hidden; border-radius: var(--radius-xl); padding: 28px 30px; background: radial-gradient(circle at 90% 20%, rgba(255,255,255,0.15), transparent 45%), linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%); color: white; box-shadow: 0 16px 40px rgba(41,140,55,0.22); }
        .si-hero::before { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px); background-size: 36px 36px; pointer-events: none; }
        .si-hero-inner { position: relative; z-index: 2; display: flex; flex-direction: column; justify-content: space-between; gap: 20px; }
        @media (min-width: 768px) { .si-hero-inner { flex-direction: row; align-items: center; } }
        .si-hero-label { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2); font-size: 11.5px; font-weight: 700; letter-spacing: 0.4px; }
        .si-hero-dot { width: 7px; height: 7px; border-radius: 50%; background: #a7f3c0; }
        .si-hero-title { margin: 12px 0 0; font-size: clamp(22px, 3vw, 28px); font-weight: 800; letter-spacing: -0.6px; color: white; }
        .si-hero-desc { margin: 8px 0 0; font-size: 14px; line-height: 1.6; color: rgba(255,255,255,0.88); }
        .si-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 11px 20px; border: none; border-radius: 10px; font-family: inherit; font-size: 13.5px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: all 0.25s var(--ease); text-decoration: none; }
        .si-btn svg { width: 15px; height: 15px; }
        .si-btn.is-white { background: white; color: var(--green); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        .si-btn.is-white:hover { transform: translateY(-2px); }
        .si-btn.is-primary { background: var(--green); color: white; }
        .si-btn.is-primary:hover { background: var(--green-dark); }
        .si-btn.is-ghost { background: white; color: var(--ink-600); border: 1px solid var(--ink-200); }
        .si-btn.is-ghost:hover { color: var(--green); border-color: rgba(41,140,55,0.35); }
        .si-card { background: white; border: 1px solid var(--ink-200); border-radius: var(--radius-lg); box-shadow: 0 1px 2px rgba(11,18,32,0.04); overflow: hidden; }
        .si-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid var(--ink-100); }
        .si-search { position: relative; flex: 1; max-width: 320px; }
        .si-search input { width: 100%; padding: 10px 14px 10px 38px; border: 1px solid var(--ink-200); border-radius: 10px; font-family: inherit; font-size: 13.5px; }
        .si-search input:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 3px rgba(41,140,55,0.15); }
        .si-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--ink-400); pointer-events: none; }
        .si-table-wrap { overflow-x: auto; }
        .si-table { width: 100%; border-collapse: collapse; min-width: 700px; }
        .si-table thead th { padding: 13px 20px; text-align: left; font-size: 11.5px; font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; color: var(--ink-400); background: var(--ink-50); border-bottom: 1px solid var(--ink-200); }
        .si-table tbody tr:hover { background: var(--ink-50); }
        .si-table tbody td { padding: 14px 20px; font-size: 13.5px; color: var(--ink-700); border-bottom: 1px solid var(--ink-100); }
        .si-table tbody tr:last-child td { border-bottom: none; }
        .si-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
        .si-badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: 0.7; }
        .si-badge.is-active { background: #ecfdf5; color: #059669; }
        .si-badge.is-inactive { background: var(--ink-100); color: var(--ink-500); }
        .si-actions { display: flex; gap: 6px; justify-content: flex-end; }
        .si-icon-btn { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--ink-200); border-radius: 9px; background: white; color: var(--ink-500); cursor: pointer; }
        .si-icon-btn svg { width: 14px; height: 14px; }
        .si-icon-btn:hover { border-color: rgba(41,140,55,0.4); color: var(--green); background: #fbfdfb; }
        .si-icon-btn.is-danger:hover { border-color: rgba(220,38,38,0.4); color: var(--danger); background: #fef2f2; }
        .si-modal-backdrop { position: fixed; inset: 0; z-index: 1000; background: rgba(11,18,32,0.55); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; padding: 20px; }
        .si-modal { width: 100%; max-width: 500px; background: white; border-radius: 18px; box-shadow: 0 25px 60px rgba(11,18,32,0.15); overflow: hidden; }
        .si-modal-header { padding: 20px 24px; border-bottom: 1px solid var(--ink-100); display: flex; align-items: center; justify-content: space-between; }
        .si-modal-title { margin: 0; font-size: 16px; font-weight: 800; color: var(--ink-900); }
        .si-modal-close { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border: none; border-radius: 8px; background: var(--ink-100); color: var(--ink-500); cursor: pointer; }
        .si-modal-body { padding: 22px 24px; }
        .si-modal-footer { padding: 16px 24px; background: var(--ink-50); border-top: 1px solid var(--ink-100); display: flex; justify-content: flex-end; gap: 10px; }
        .si-field { margin-bottom: 16px; }
        .si-label { display: block; margin-bottom: 7px; font-size: 13px; font-weight: 700; color: var(--ink-800); }
        .si-label .req { color: var(--danger); }
        .si-label .opt { font-weight: 500; color: var(--ink-400); font-size: 11.5px; }
        .si-input, .si-textarea { width: 100%; padding: 11px 14px; border: 1px solid var(--ink-200); border-radius: 10px; font-family: inherit; font-size: 13.5px; }
        .si-input:focus, .si-textarea:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 3px rgba(41,140,55,0.15); }
        .si-textarea { resize: vertical; min-height: 80px; }
        .si-error { margin-top: 6px; font-size: 12px; color: var(--danger); }
        .si-checkbox { display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13.5px; color: var(--ink-700); font-weight: 500; }
        .si-checkbox input { width: 18px; height: 18px; accent-color: var(--green); }
        .si-pagination { padding: 16px 22px; border-top: 1px solid var(--ink-100); }
        .si-empty { padding: 60px 22px; text-align: center; }
        .si-empty-icon { display: inline-flex; width: 64px; height: 64px; align-items: center; justify-content: center; border-radius: 18px; background: var(--green-light); color: var(--green); margin-bottom: 14px; }
        .si-empty-icon svg { width: 30px; height: 30px; }
        .si-empty-title { margin: 0; font-size: 15px; font-weight: 700; color: var(--ink-800); }
        .si-empty-desc { margin: 6px 0 0; font-size: 13px; color: var(--ink-400); }
        .si-alert { display: flex; align-items: center; gap: 10px; padding: 13px 16px; border-radius: 12px; font-size: 13.5px; font-weight: 600; }
        .si-alert.is-success { background: var(--green-light); border: 1px solid rgba(41,140,55,0.25); color: #175623; }
        .si-alert.is-error { background: #fef2f2; border: 1px solid rgba(220,38,38,0.25); color: #991b1b; }
        .si-alert svg { flex-shrink: 0; width: 18px; height: 18px; }
    </style>

    <div class="si-hero">
        <div class="si-hero-inner">
            <div>
                <span class="si-hero-label"><span class="si-hero-dot"></span>Admin Panel</span>
                <h1 class="si-hero-title">Manajemen Departemen</h1>
                <p class="si-hero-desc">Kelola departemen yang menjadi induk dari kategori tiket.</p>
            </div>
            <button type="button" wire:click="openCreate" class="si-btn is-white">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Departemen
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="si-alert is-success">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="si-alert is-error">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="si-card">
        <div class="si-toolbar">
            <div class="si-search">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari departemen...">
            </div>
            <div style="font-size:12.5px;color:var(--ink-400);font-weight:600;">{{ $departments->total() }} departemen</div>
        </div>

        @if ($departments->count())
            <div class="si-table-wrap">
                <table class="si-table">
                    <thead>
                        <tr>
                            <th>Nama Departemen</th>
                            <th>Jumlah Kategori</th>
                            <th>Status</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departments as $dept)
                            <tr wire:key="dept-{{ $dept->id }}">
                                <td>
                                    <div style="font-weight:700;color:var(--ink-900);">{{ $dept->name }}</div>
                                    @if ($dept->description)
                                        <div style="font-size:12px;color:var(--ink-400);margin-top:3px;">{{ \Illuminate\Support\Str::limit($dept->description, 60) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-weight:700;color:var(--ink-900);">{{ $dept->categories_count }}</span>
                                    <span style="font-size:12px;color:var(--ink-400);">kategori</span>
                                </td>
                                <td>
                                    <span class="si-badge {{ $dept->is_active ? 'is-active' : 'is-inactive' }}">
                                        {{ $dept->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="si-actions">
                                        <button type="button" wire:click="toggleStatus({{ $dept->id }})" class="si-icon-btn" title="Toggle status">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                                        </button>
                                        <button type="button" wire:click="openEdit({{ $dept->id }})" class="si-icon-btn" title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        </button>
                                        <button type="button" wire:click="delete({{ $dept->id }})" wire:confirm="Yakin ingin menghapus departemen ini?" class="si-icon-btn is-danger" title="Hapus">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="si-pagination">{{ $departments->links() }}</div>
        @else
            <div class="si-empty">
                <div class="si-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                </div>
                <p class="si-empty-title">{{ $search ? 'Departemen tidak ditemukan' : 'Belum ada departemen' }}</p>
                <p class="si-empty-desc">{{ $search ? 'Coba kata kunci lain.' : 'Klik "Tambah Departemen" untuk membuat departemen pertama.' }}</p>
            </div>
        @endif
    </div>

    @if ($showModal)
        <div class="si-modal-backdrop" wire:click.self="closeModal">
            <div class="si-modal">
                <div class="si-modal-header">
                    <h2 class="si-modal-title">{{ $editingId ? 'Edit Departemen' : 'Tambah Departemen Baru' }}</h2>
                    <button type="button" wire:click="closeModal" class="si-modal-close">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <form wire:submit="save">
                    <div class="si-modal-body">
                        <div class="si-field">
                            <label class="si-label">Nama Departemen <span class="req">*</span></label>
                            <input type="text" wire:model="name" placeholder="Contoh: Teknologi Informasi" class="si-input">
                            @error('name') <p class="si-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="si-field">
                            <label class="si-label">Deskripsi <span class="opt">(opsional)</span></label>
                            <textarea wire:model="description" rows="3" placeholder="Deskripsi singkat..." class="si-textarea"></textarea>
                        </div>
                        <div class="si-field">
                            <label class="si-checkbox">
                                <input type="checkbox" wire:model="is_active">
                                Aktifkan departemen ini
                            </label>
                        </div>
                    </div>
                    <div class="si-modal-footer">
                        <button type="button" wire:click="closeModal" class="si-btn is-ghost">Batal</button>
                        <button type="submit" class="si-btn is-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            {{ $editingId ? 'Simpan' : 'Tambah' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>