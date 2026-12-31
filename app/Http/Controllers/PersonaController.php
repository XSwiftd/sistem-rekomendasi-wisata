<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RecommenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PersonaController extends Controller
{
    /**
     * Quick Register persona baru tanpa password (8 field demografis).
     */
    public function store(Request $request, RecommenderService $recommenderService)
    {
        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:100'],
            'usia' => ['required', 'integer', 'min:15', 'max:100'],
            'jenis_kelamin' => ['required', 'string', 'in:Laki-laki,Perempuan'],
            'domisili' => ['required', 'string', 'max:100'],
            'pekerjaan' => ['required', 'string', 'max:100'],
            'minat_kategori' => ['required', 'string', 'max:100'],
            'preferensi_anggaran' => ['required', 'string', 'in:Rendah,Menengah,Tinggi'],
            'preferensi_kesulitan' => ['required', 'string', 'in:Mudah,Sedang,Sulit'],
        ], [
            'nama_pengguna.required' => 'Nama pengguna wajib diisi.',
            'usia.required' => 'Usia wajib diisi.',
            'usia.integer' => 'Usia harus berupa angka.',
            'usia.min' => 'Usia minimal 15 tahun.',
            'usia.max' => 'Usia maksimal 100 tahun.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak valid.',
            'domisili.required' => 'Domisili wajib diisi.',
            'pekerjaan.required' => 'Pekerjaan wajib diisi.',
            'minat_kategori.required' => 'Minat kategori wajib diisi.',
            'preferensi_anggaran.required' => 'Preferensi anggaran wajib dipilih.',
            'preferensi_anggaran.in' => 'Preferensi anggaran tidak valid.',
            'preferensi_kesulitan.required' => 'Preferensi kesulitan wajib dipilih.',
            'preferensi_kesulitan.in' => 'Preferensi kesulitan tidak valid.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            // user_id bukan AUTO_INCREMENT pada tabel users (MySQL & SQLite test),
            // jadi generate ID berikutnya secara manual di dalam transaksi.
            $nextId = ((int) User::query()->max('user_id')) + 1;

            return User::create(array_merge($validated, [
                'user_id' => $nextId,
            ]));
        });

        session(['active_user_id' => (int) $user->user_id]);

        // Muat ulang snapshot engine Python agar persona baru langsung dikenali.
        $recommenderService->triggerReloadModel();

        return redirect()
            ->back()
            ->with('success', "Persona \"{$user->nama_pengguna}\" berhasil dibuat dan langsung diaktifkan.");
    }
}
