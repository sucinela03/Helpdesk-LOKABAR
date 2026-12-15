<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


// =====================================================
// HALAMAN AWAL
// =====================================================

Route::view('/', 'welcome')
    ->name('home');


// =====================================================
// KNOWLEDGE BASE - PUBLIC
// Bisa dibaca TANPA LOGIN
// =====================================================

Route::livewire('/knowledge', 'knowledge.index')
    ->name('knowledge.index');


// =====================================================
// AREA LOGIN
// =====================================================

Route::middleware(['auth', 'verified'])->group(function () {

        // =================================================
    // ADMIN - MANAJEMEN PENGGUNA
    // =================================================

    Route::view('/admin/users', 'pages.admin.users.index')
        ->middleware('role:admin')
        ->name('admin.users.index');

    Route::view('/admin/users/create', 'pages.admin.users.create')
        ->middleware('role:admin')
        ->name('admin.users.create');

    Route::post('/admin/users', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'digits:18'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $validated['is_active'] = true;

        User::create($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    })
        ->middleware('role:admin')
        ->name('admin.users.store');

    Route::get('/admin/users/{user}/edit', function (User $user) {
        $roles = \App\Models\Role::orderBy('name')->get();
        $units = \App\Models\Unit::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('pages.admin.users.edit', compact('user', 'roles', 'units'));
    })
        ->middleware('role:admin')
        ->name('admin.users.edit');

    Route::patch('/admin/users/{user}/toggle-status', function (User $user) {
        $user->update(['is_active' => ! $user->is_active]);

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                $user->is_active
                    ? 'Pengguna berhasil diaktifkan.'
                    : 'Pengguna berhasil dinonaktifkan.'
            );
    })
        ->middleware('role:admin')
        ->name('admin.users.toggle-status');

    Route::put('/admin/users/{user}', function (User $user, Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'digits:18'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'unit_id' => ['nullable', 'exists:units,id'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    })
        ->middleware('role:admin')
        ->name('admin.users.update');


    // =================================================
    // DASHBOARD
    // =================================================

    Route::view(
        'dashboard',
        'dashboard'
    )
        ->middleware('role:admin,petugas,pegawai')
        ->name('dashboard');


    // =================================================
    // PROFILE
    // =================================================

    Route::livewire(
        '/profile',
        'profile.index'
    )
        ->name('profile.edit');


    // =================================================
    // TIKET
    // =================================================

    Route::view(
        '/tickets',
        'pages.tickets.index'
    )
        ->name('tickets.index');

    Route::livewire(
        '/tickets/create',
        'tickets.create'
    )
        ->name('tickets.create');

    Route::view(
        '/tickets/history',
        'pages.tickets.history'
    )
        ->middleware('role:admin,petugas,pegawai')
        ->name('tickets.history');

    Route::livewire(
        '/tickets/{ticket}',
        'tickets.show'
    )
        ->name('tickets.show');
    // =================================================
    // ADMIN - HAPUS TIKET
    // =================================================

    Route::delete('/admin/tickets/{ticket}', function (\App\Models\Ticket $ticket) {
        $ticket->delete();

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Tiket ' . $ticket->ticket_number . ' berhasil dihapus.');
    })
        ->middleware('role:admin')
        ->name('admin.tickets.destroy');

    // =================================================
    // KNOWLEDGE BASE - ADMIN/PETUGAS
    // Create & Edit wajib LOGIN
    // =================================================

    Route::livewire(
        '/knowledge/create',
        'knowledge.create'
    )
        ->middleware('role:admin,petugas')
        ->name('knowledge.create');

    Route::livewire(
        '/knowledge/{article}/edit',
        'knowledge.edit'
    )
        ->middleware('role:admin,petugas')
        ->name('knowledge.edit');


    // =================================================
    // ADMIN - MANAJEMEN UNIT
    // =================================================

    Route::livewire(
        '/admin/units',
        'pages::admin.units.index'
    )
        ->middleware('role:admin')
        ->name('admin.units.index');


    // =================================================
    // ADMIN - MANAJEMEN DEPARTEMEN
    // =================================================

    Route::livewire(
        '/admin/departments',
        'pages::admin.departments.index'
    )
        ->middleware('role:admin')
        ->name('admin.departments.index');


    // =================================================
    // ADMIN - MANAJEMEN KATEGORI
    // =================================================

    Route::livewire(
        '/admin/categories',
        'pages::admin.categories.index'
    )
        ->middleware('role:admin')
        ->name('admin.categories.index');


    // =================================================
    // ADMIN - LAPORAN
    // =================================================

    Route::livewire(
        '/admin/reports',
        'pages::admin.reports.index'
    )
        ->middleware('role:admin')
        ->name('admin.reports.index');

});


// =====================================================
// DETAIL KNOWLEDGE BASE - PUBLIC
// Bisa dibaca TANPA LOGIN
// =====================================================

Route::livewire(
    '/knowledge/{article}',
    'knowledge.show'
)
    ->name('knowledge.show');