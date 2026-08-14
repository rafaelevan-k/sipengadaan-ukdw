<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'supplier';

    protected $primaryKey = 'supplier_id';

    public $timestamps = false;

    protected $fillable = [
        'supplier_name',
        'alamat',
        'no_telp',
    ];

    public function pembelian(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'supplier_id', 'supplier_id');
    }
}
