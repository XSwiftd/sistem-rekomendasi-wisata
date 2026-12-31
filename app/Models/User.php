<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $table = 'users';
    protected $primaryKey = 'user_id';
    // Skema tabel users tidak memakai AUTO_INCREMENT untuk user_id,
    // jadi ID baru dihitung manual (max + 1) saat Quick Register.
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'nama_pengguna',
        'usia',
        'jenis_kelamin',
        'domisili',
        'pekerjaan', // <-- tambahkan 
        'minat_kategori',
        'preferensi_anggaran',
        'preferensi_kesulitan',
    ];

    public function interaksis()
    {
        return $this->hasMany(Interaksi::class, 'user_id', 'user_id');
    }
}