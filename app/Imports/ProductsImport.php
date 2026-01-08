<?php

namespace App\Imports;

use App\Models\Import;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
//use Maatwebsite\Excel\Concerns\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class ProductsImport implements ToModel, WithHeadingRow, WithChunkReading, ShouldQueue
{
    public function __construct(
        protected Import $import
    ) {}

    protected array $seenSkus = [];

    public function model(array $row)
    {
        $this->import->increment('processed');

        if (empty($row['sku']) || empty($row['name'])) {
            $this->import->increment('invalid');
            return null;
        }

        $sku = trim($row['sku']);

        if (isset($this->seenSkus[$sku])) {
            $this->import->increment('duplicates');
            return null;
        }

        $this->seenSkus[$sku] = true;

        return DB::transaction(function () use ($row, $sku) {
            $product = Product::where('sku', $sku)->lockForUpdate()->first();

            if ($product) {
                $product->update([
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'price' => $row['price'] ?? null,
                ]);
                $this->import->increment('updated');
                return null;
            }

            $this->import->increment('imported');

            return new Product([
                'sku' => $sku,
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'price' => $row['price'] ?? null,
            ]);
        });
    }

    public function chunkSize(): int
    {
        return 10;
    }
}
