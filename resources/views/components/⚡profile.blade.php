<?php

use App\Models\Unit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $name = '';
    public string $nip = '';
    public string $email = '';
    public string $jabatan = '';
    public string $unit_id = '';
    public string $no_hp = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name ?? '';
        $this->nip = $user->nip ?? '';
        $this->email = $user->email ?? '';
        $this->jabatan = $user->jabatan ?? '';
        $this->unit_id = $user->unit_id ?? '';
        $this->no_hp = $user->no_hp ?? '';
    }

    public function save(): void
    {
        $user = Auth::user();

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'nip')->ignore($user->id),
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'jabatan' => [
                'nullable',
                'string',
                'max:255',
            ],

            'unit_id' => [
                'nullable',
                'exists:units,id',
            ],

            'no_hp' => [
                'nullable',
                'string',
                'max:30',
            ],
        ]);

        $user->update([
            'name' => $this->name,
            'nip' => $this->nip ?: null,
            'email' => $this->email,
            'jabatan' => $this->jabatan ?: null,
            'unit_id' => $this->unit_id ?: null,
            'no_hp' => $this->no_hp ?: null,
        ]);

        session()->flash('success', 'Profil berhasil diperbarui.');
    }

    public function with(): array
    {
        return [
            'units' => Unit::where('is_active', true)
                ->orderBy('name')
                ->get(),
        ];
    }
}
?>

<div class="mx-auto max-w-3xl p-6">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">
            Profil Saya
        </h1>

        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
            Kelola informasi profil akun LOKABAR Anda.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

        <form wire:submit="save" class="space-y-6">

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Nama Lengkap
                </label>

                <input
                    type="text"
                    wire:model="name"
                    class="w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    NIP
                </label>

                <input
                    type="text"
                    wire:model="nip"
                    placeholder="Masukkan NIP"
                    class="w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >

                @error('nip')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Email
                </label>

                <input
                    type="email"
                    wire:model="email"
                    class="w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >

                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Jabatan
                </label>

                <input
                    type="text"
                    wire:model="jabatan"
                    placeholder="Masukkan jabatan"
                    class="w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >

                @error('jabatan')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Unit
                </label>

                <select
                    wire:model="unit_id"
                    class="w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >
                    <option value="">-- Pilih Unit --</option>

                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">
                            {{ $unit->name }}
                        </option>
                    @endforeach
                </select>

                @error('unit_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Nomor HP
                </label>

                <input
                    type="text"
                    wire:model="no_hp"
                    placeholder="Contoh: 081234567890"
                    class="w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >

                @error('no_hp')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Role
                </label>

                <input
                    type="text"
                    value="{{ Auth::user()->role?->name ?? '-' }}"
                    disabled
                    class="w-full rounded-lg border border-zinc-200 bg-zinc-100 px-4 py-2.5 text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400"
                >
            </div>

            <div class="flex justify-end border-t border-zinc-200 pt-6 dark:border-zinc-700">

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    <span wire:loading.remove>Simpan Perubahan</span>
                    <span wire:loading>Menyimpan...</span>
                </button>

            </div>

        </form>

    </div>

</div>