<?php

namespace Database\Seeders;

use App\Models\SientaItem;
use App\Services\SientaStock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Katalog awal persediaan SIENTA. Barang yang sudah ada tidak diubah, sehingga
 * stok & data dari halaman "Data Barang" tidak tertimpa saat seed ulang.
 */
class SientaSeeder extends Seeder
{
    public function run(SientaStock $stock): void
    {
        // [kode, nama, kategori, satuan, stok awal, stok minimum, harga]
        $items = [
            ['ATK-001', 'Kertas HVS A4 70gr', 'Kertas', 'Rim', 48, 20, 52000],
            ['ATK-002', 'Kertas HVS F4 70gr', 'Kertas', 'Rim', 12, 15, 56000],
            ['ATK-003', 'Pulpen Standard AE7 Hitam', 'Alat Tulis', 'Pcs', 96, 30, 2500],
            ['ATK-004', 'Pensil 2B', 'Alat Tulis', 'Pcs', 40, 20, 4000],
            ['ATK-005', 'Spidol Whiteboard', 'Alat Tulis', 'Pcs', 6, 12, 9500],
            ['ATK-006', 'Stabilo Kuning', 'Alat Tulis', 'Pcs', 18, 10, 11000],
            ['ATK-007', 'Map Snelhecter Plastik', 'Map & Arsip', 'Pcs', 75, 25, 3500],
            ['ATK-008', 'Ordner Folio', 'Map & Arsip', 'Pcs', 9, 10, 38000],
            ['ATK-009', 'Amplop Coklat Folio', 'Map & Arsip', 'Pak', 14, 5, 27000],
            ['ATK-010', 'Tinta Printer Epson 003 Hitam', 'Tinta & Toner', 'Botol', 4, 8, 85000],
            ['ATK-011', 'Tinta Printer Epson 003 Warna', 'Tinta & Toner', 'Botol', 11, 6, 85000],
            ['ATK-012', 'Toner HP 85A', 'Tinta & Toner', 'Pcs', 0, 2, 420000],
            ['ATK-013', 'Stapler HD-10', 'Perlengkapan', 'Pcs', 15, 5, 22000],
            ['ATK-014', 'Isi Staples No. 10', 'Perlengkapan', 'Kotak', 60, 20, 3000],
            ['ATK-015', 'Lakban Bening 2 inch', 'Perlengkapan', 'Roll', 22, 10, 12000],
            ['ATK-016', 'Baterai AA Alkaline', 'Perlengkapan', 'Pak', 7, 10, 28000],
        ];

        DB::transaction(function () use ($items, $stock) {
            foreach ($items as [$kode, $nama, $kategori, $satuan, $awal, $min, $harga]) {
                $item = SientaItem::firstOrCreate(['kode' => $kode], compact('nama', 'kategori', 'satuan', 'harga') + ['stok' => 0, 'stok_min' => $min]);
                if ($item->wasRecentlyCreated && $awal > 0) {
                    $stock->in($item, $awal, 'Stok awal');
                }
            }
        });
    }
}
