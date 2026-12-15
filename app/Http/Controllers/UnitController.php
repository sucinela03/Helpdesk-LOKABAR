<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    /**
     * Menampilkan daftar unit.
     */
    public function index()
    {
        $units = Unit::query()
            ->orderBy('name')
            ->get();

        return view('pages.admin.units.index', compact('units'));
    }

    /**
     * Menambahkan unit baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:units,name',
            ],
        ], [
            'name.required' => 'Nama unit wajib diisi.',
            'name.unique' => 'Unit tersebut sudah terdaftar.',
        ]);

        Unit::create([
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.units.index')
            ->with('success', 'Unit berhasil ditambahkan.');
    }

    /**
     * Menghapus unit.
     */
    public function destroy(Unit $unit)
    {
        // Jangan hapus unit jika masih digunakan oleh pengguna.
        if ($unit->users()->exists()) {
            return redirect()
                ->route('admin.units.index')
                ->with('error', 'Unit tidak dapat dihapus karena masih digunakan oleh pengguna.');
        }

        $unit->delete();

        return redirect()
            ->route('admin.units.index')
            ->with('success', 'Unit berhasil dihapus.');
    }
}
