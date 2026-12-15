<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public Ticket $ticket;

    public ?string $status = null;
    public $assigned_to = '';

    public function mount(Ticket $ticket): void
    {
        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Batasi akses tiket berdasarkan role
        |--------------------------------------------------------------------------
        */

        if ($user->role?->slug === 'pegawai') {

            abort_unless(
                $ticket->user_id === $user->id,
                403
            );

        } elseif ($user->role?->slug === 'petugas') {

            abort_unless(
                $ticket->assigned_to === $user->id,
                403
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Load data tiket
        |--------------------------------------------------------------------------
        */

        $this->ticket = $ticket->load([
            'user',
            'category.department',
            'assignedTo',
            'histories.user',
            'attachments.user',
        ]);

        $this->status = $this->ticket->status ?? 'baru';
        $this->assigned_to = $this->ticket->assigned_to ?? '';
    }

    /*
    |--------------------------------------------------------------------------
    | Update Status
    |--------------------------------------------------------------------------
    */

    public function updateStatus(): void
    {
        $user = Auth::user();

        // Pegawai tidak boleh mengubah status
        abort_unless(
            in_array($user->role?->slug, ['admin', 'petugas']),
            403
        );

        // Petugas hanya boleh mengubah tiket yang ditugaskan kepadanya
        if ($user->role?->slug === 'petugas') {
            abort_unless(
                $this->ticket->assigned_to === $user->id,
                403
            );
        }

        $this->validate([
            'status' => [
                'required',
                'in:baru,diverifikasi,diproses,menunggu,selesai,ditutup',
            ],
        ]);

        if ($this->status === $this->ticket->status) {
            return;
        }

        $oldStatus = $this->ticket->status;

        $this->ticket->update([
            'status' => $this->status,
        ]);

        $this->ticket->histories()->create([
            'user_id' => Auth::id(),
            'old_status' => $oldStatus,
            'new_status' => $this->status,
            'note' => 'Status tiket diperbarui.',
        ]);

        $this->ticket->refresh();

        $this->ticket->load([
            'user',
            'category.department',
            'assignedTo',
            'histories.user',
            'attachments.user',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Assignment
    |--------------------------------------------------------------------------
    */

    public function updateAssignment(): void
    {
        $user = Auth::user();

        // Hanya Admin yang boleh mengatur petugas
        abort_unless(
            $user->role?->slug === 'admin',
            403
        );

        $this->validate([
            'assigned_to' => [
                'nullable',
                'exists:users,id',
            ],
        ]);

        $oldAssignedTo = $this->ticket->assigned_to;
        $newAssignedTo = $this->assigned_to ?: null;

        if ($oldAssignedTo === $newAssignedTo) {
            return;
        }

        $this->ticket->update([
            'assigned_to' => $newAssignedTo,
        ]);

       if ($newAssignedTo) {

    $petugas = User::find($newAssignedTo);

    $this->ticket->histories()->create([
                'user_id' => Auth::id(),
                'old_status' => $this->ticket->status,
                'new_status' => $this->ticket->status,
                'note' => 'Tiket ditugaskan kepada ' . $petugas->name . '.',
            ]);

        } else {

            $this->ticket->histories()->create([
                'user_id' => Auth::id(),
                'old_status' => $this->ticket->status,
                'new_status' => $this->ticket->status,
                'note' => 'Penugasan petugas dibatalkan.',
            ]);
        }

        $this->ticket->refresh();

        $this->ticket->load([
            'user',
            'category.department',
            'assignedTo',
            'histories.user',
            'attachments.user',
        ]);
    }

    public function with(): array
    {
        return [
            'petugas' => User::whereHas('role', function ($query) {
                $query->where('slug', 'petugas');
            })
                ->orderBy('name')
                ->get(),
        ];
    }
}
?>

<div class="mx-auto max-w-5xl p-6">

    {{-- Header --}}
    <div class="mb-6">

        <h1 class="text-2xl font-bold text-gray-900">
            Detail Tiket
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            {{ $ticket->ticket_number }}
        </p>

    </div>

    {{-- Informasi Tiket --}}
    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">

        <div class="grid gap-5 md:grid-cols-2">

            {{-- Judul --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Judul
                </p>

                <p class="mt-1 font-semibold text-gray-900">
                    {{ $ticket->title }}
                </p>
            </div>

            {{-- Departemen --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Departemen
                </p>

                <p class="mt-1 text-gray-900">
                    {{ $ticket->category?->department?->name ?? '-' }}
                </p>
            </div>

            {{-- Kategori --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Kategori
                </p>

                <p class="mt-1 text-gray-900">
                    {{ $ticket->category?->name ?? '-' }}
                </p>
            </div>

            {{-- Prioritas --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Prioritas
                </p>

                <p class="mt-1 text-gray-900">
                    {{ ucfirst($ticket->priority) }}
                </p>
            </div>

            {{-- Pelapor --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Pelapor
                </p>

                <p class="mt-1 text-gray-900">
                    {{ $ticket->user?->name ?? '-' }}
                </p>
            </div>

            {{-- Petugas --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Petugas
                </p>

                <p class="mt-1 text-gray-900">
                    {{ $ticket->assignedTo?->name ?? 'Belum ditugaskan' }}
                </p>
            </div>

            {{-- Lokasi --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Lokasi
                </p>

                <p class="mt-1 text-gray-900">
                    {{ $ticket->location ?? '-' }}
                </p>
            </div>

            {{-- Dibuat --}}
            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Dibuat
                </p>

                <p class="mt-1 text-gray-900">
                    {{ $ticket->created_at?->format('d/m/Y H:i') ?? '-' }}
                </p>
            </div>

        </div>

        {{-- Status --}}
        @if (in_array(Auth::user()->role?->slug, ['admin', 'petugas']))

            <div class="mt-6 border-t pt-5">

                <label
                    for="status"
                    class="block text-sm font-medium text-gray-700"
                >
                    Status
                </label>

                <div class="mt-2 flex flex-wrap gap-2">

                    <select
                        id="status"
                        wire:model="status"
                        class="rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="baru">Baru</option>
                        <option value="diverifikasi">Diverifikasi</option>
                        <option value="diproses">Diproses</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditutup">Ditutup</option>
                    </select>

                    <button
                        type="button"
                        wire:click="updateStatus"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        Simpan Status
                    </button>

                </div>

                @error('status')
                    <p class="mt-1 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror

            </div>

        @endif

        {{-- Assignment --}}
        @if (Auth::user()->role?->slug === 'admin')

            <div class="mt-6 border-t pt-5">

                <label
                    for="assigned_to"
                    class="block text-sm font-medium text-gray-700"
                >
                    Petugas
                </label>

                <div class="mt-2 flex flex-wrap gap-2">

                    <select
                        id="assigned_to"
                        wire:model="assigned_to"
                        class="rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                        <option value="">
                            -- Belum ditugaskan --
                        </option>

                        @foreach ($petugas as $user)

                            <option value="{{ $user->id }}">
                                {{ $user->name }}
                            </option>

                        @endforeach

                    </select>

                    <button
                        type="button"
                        wire:click="updateAssignment"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        Simpan Petugas
                    </button>

                </div>

                @error('assigned_to')
                    <p class="mt-1 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror

            </div>

        @endif

    </div>

    {{-- Deskripsi --}}
    <div class="mt-6 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">

        <h2 class="text-lg font-semibold text-gray-900">
            Deskripsi / Keluhan
        </h2>

        <div class="mt-4 whitespace-pre-line text-sm leading-6 text-gray-700">
            {{ $ticket->description }}
        </div>

    </div>

    {{-- Dokumentasi --}}
    <div class="mt-6 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">

        <div class="mb-5">

            <h2 class="text-lg font-semibold text-gray-900">
                Foto / Dokumentasi
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Dokumentasi yang dilampirkan pada tiket ini.
            </p>

        </div>

        @if ($ticket->attachments->count())

            <div class="grid gap-4 sm:grid-cols-2">

                @foreach ($ticket->attachments as $attachment)

                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-gray-50">

                        @if (str_starts_with($attachment->mime_type ?? '', 'image/'))

                            <a
                                href="{{ asset('storage/' . $attachment->file_path) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >

                                <img
                                    src="{{ asset('storage/' . $attachment->file_path) }}"
                                    alt="{{ $attachment->original_name }}"
                                    class="h-56 w-full object-cover transition hover:opacity-90"
                                >

                            </a>

                        @else

                            <div class="flex h-56 items-center justify-center bg-gray-100">

                                <div class="text-center">

                                    <div class="text-5xl">
                                        📄
                                    </div>

                                    <p class="mt-2 text-sm font-medium text-gray-700">
                                        Dokumen PDF
                                    </p>

                                </div>

                            </div>

                        @endif

                        <div class="p-4">

                            <p
                                class="truncate text-sm font-semibold text-gray-900"
                                title="{{ $attachment->original_name }}"
                            >
                                {{ $attachment->original_name }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">

                                @if ($attachment->file_size)
                                    {{ number_format($attachment->file_size / 1024, 1) }} KB
                                @endif

                                @if ($attachment->user)
                                    · {{ $attachment->user->name }}
                                @endif

                            </p>

                            <div class="mt-3">

                                <a
                                    href="{{ asset('storage/' . $attachment->file_path) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex rounded-lg bg-indigo-50 px-3 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100"
                                >
                                    Buka File
                                </a>

                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

        @else

            <div class="rounded-lg border border-dashed border-gray-300 p-8 text-center">

                <div class="text-4xl">
                    📎
                </div>

                <p class="mt-2 text-sm font-medium text-gray-700">
                    Tidak ada dokumentasi
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    Tidak ada file yang dilampirkan pada tiket ini.
                </p>

            </div>

        @endif

    </div>

    {{-- Riwayat --}}
    <div class="mt-6 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">

        <h2 class="text-lg font-semibold text-gray-900">
            Riwayat Tiket
        </h2>

        <div class="mt-5">

            @forelse ($ticket->histories->sortByDesc('created_at') as $history)

                <div class="relative border-l-2 border-gray-200 pb-6 pl-5 last:pb-0">

                    <div class="absolute -left-[7px] top-0 h-3 w-3 rounded-full bg-indigo-600">
                    </div>

                    <div class="flex flex-wrap items-center gap-2">

                        <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                            {{ ucfirst($history->new_status) }}
                        </span>

                        <span class="text-xs text-gray-500">
                            {{ $history->created_at->format('d/m/Y H:i') }}
                        </span>

                    </div>

                    <p class="mt-2 text-sm text-gray-700">
                        {{ $history->note ?? 'Tidak ada catatan.' }}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Oleh {{ $history->user->name ?? '-' }}
                    </p>

                </div>

            @empty

                <p class="text-sm text-gray-500">
                    Belum ada riwayat.
                </p>

            @endforelse

        </div>

    </div>

    {{-- Kembali --}}
    <div class="mt-6">

        <a
            href="{{ route('tickets.index') }}"
            class="inline-flex rounded-lg px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
        >
            ← Kembali ke Daftar Tiket
        </a>

    </div>

</div>