<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'supplier_id' => $this->supplier_id,
            'supplier_code' => $this->kodeSupplier(),
            'supplier_name' => $this->supplier_name,
            'no_telp' => $this->no_telp,
            'jenis_barang' => $this->jenis_barang,
            'alamat' => $this->alamat,
            'jumlah_pembelian' => $this->whenCounted('pembelian'),
        ];
    }
}
