<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Product;
use App\Models\Import;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_upserts_products_and_tracks_import_summary()
    {
        // Arrange: existing product
        $existingProduct = Product::factory()->create([
            'sku' => 'ABC123',
            'name' => 'Old Name',
        ]);

        // Mock CSV data
        $csvData = [
            ['sku' => 'ABC123', 'name' => 'Updated Name'], // update
            ['sku' => 'XYZ789', 'name' => 'New Product'],   // insert
            ['sku' => '', 'name' => 'Invalid Product'],    // invalid
            ['sku' => 'XYZ789', 'name' => 'Duplicate'],    // duplicate in CSV
        ];

        // Act: simulate import
        $import = Import::create([
            'type' => 'products',
            'status' => 'processing',
            'total' => count($csvData)
        ]);

        $imported = 0;
        $updated = 0;
        $invalid = 0;
        $duplicates = 0;
        $seen = [];

        foreach ($csvData as $row) {
            if (empty($row['sku'])) {
                $invalid++;
                continue;
            }

            if (in_array($row['sku'], $seen)) {
                $duplicates++;
                continue;
            }

            $seen[] = $row['sku'];

            $product = Product::updateOrCreate(
                ['sku' => $row['sku']],
                ['name' => $row['name']]
            );

            $product->wasRecentlyCreated ? $imported++ : $updated++;
        }

        $import->update([
            'processed' => count($csvData),
            'imported' => $imported,
            'updated' => $updated,
            'invalid' => $invalid,
            'duplicates' => $duplicates,
            'status' => 'completed',
        ]);

        // Assert database
        $this->assertDatabaseHas('products', [
            'sku' => 'ABC123',
            'name' => 'Updated Name'
        ]);

        $this->assertDatabaseHas('products', [
            'sku' => 'XYZ789',
            'name' => 'New Product'
        ]);

        // Assert summary
        $this->assertEquals(1, $import->updated);
        $this->assertEquals(1, $import->imported);
        $this->assertEquals(1, $import->invalid);
        $this->assertEquals(1, $import->duplicates);
    }
}
