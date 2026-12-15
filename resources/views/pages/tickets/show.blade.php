<x-layouts::app :title="'Detail Tiket'">

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">
                Detail Tiket
            </h1>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Informasi lengkap tiket Helpdesk LOKABAR.
            </p>
        </div>

        <a
            href="{{ route('tickets.index') }}"
            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100 dark:border-zinc-600 dark:text-gray-200 dark:hover:bg-zinc-800"
        >
            ← Kembali
        </a>
    </div>

    {{-- Informasi Tiket --}}
    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-zinc-900 dark:ring-zinc-700">

        <div class="grid gap-6 md:grid-cols-2">

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    No. Tiket
                </p>

                <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $ticket->ticket_number }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Judul
                </p>

                <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $ticket->title }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Kategori
                </p>

                <p class="mt-1 text-gray-900 dark:text-white">
                    {{ $ticket->category?->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Pelapor
                </p>

                <p class="mt-1 text-gray-900 dark:text-white">
                    {{ $ticket->user?->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Prioritas
                </p>

                <p class="mt-1 text-gray-900 dark:text-white">
                    {{ ucfirst($ticket->priority ?? '-') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Status
                </p>

                <p class="mt-1 text-gray-900 dark:text-white">
                    {{ ucfirst($ticket->status ?? '-') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Petugas
                </p>

                <p class="mt-1 text-gray-900 dark:text-white">
                    {{ $ticket->assignedTo?->name ?? 'Belum ditugaskan' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Dibuat
                </p>

                <p class="mt-1 text-gray-900 dark:text-white">
                    {{ $ticket->created_at?->format('d/m/Y H:i') ?? '-' }}
                </p>
            </div>

        </div>

        {{-- Deskripsi --}}
        <div class="mt-6 border-t border-gray-200 pt-6 dark:border-zinc-700">

            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                Deskripsi
            </p>

            <div class="mt-2 whitespace-pre-line text-gray-900 dark:text-white">
                {{ $ticket->description }}
            </div>

        </div>

    </div>

    {{-- Komentar --}}
    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-zinc-900 dark:ring-zinc-700">

        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
            Komentar
        </h2>

        @forelse ($ticket->comments as $comment)

            <div class="mt-5 rounded-lg bg-gray-50 p-4 dark:bg-zinc-800">

                <div class="flex items-center justify-between gap-4">

                    <p class="font-semibold text-gray-900 dark:text-white">
                        {{ $comment->user?->name ?? 'Pengguna' }}
                    </p>

                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $comment->created_at?->format('d/m/Y H:i') }}
                    </p>

                </div>

                <p class="mt-2 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">
                    {{ $comment->comment }}
                </p>

            </div>

        @empty

            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                Belum ada komentar.
            </p>

        @endforelse

    </div>

</div>
```

</x-layouts::app>
