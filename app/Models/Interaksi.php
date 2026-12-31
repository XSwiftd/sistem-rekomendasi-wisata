<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interaksi extends Model
{
    use HasFactory;

    protected $table = 'interaksis';
    protected $primaryKey = 'interaksi_id';
    
    // UBAH DARI false MENJADI true 
    // Agar saat user baru memberi rating di web, MySQL otomatis membuatkan interaksi_id baru (+1)
    public $incrementing = true; 

    public $timestamps = false; // Matikan jika tabel tidak pakai updated_at

    protected $fillable = [
        'interaksi_id',
        'user_id',
        'wisata_id',
        'jenis_interaksi',
        'rating',
        'ulasan',
        'tanggal_interaksi',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function wisata()
    {
        return $this->belongsTo(Wisata::class, 'wisata_id', 'wisata_id');
    }
}