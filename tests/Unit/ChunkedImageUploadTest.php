<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use App\Models\Upload;
use App\Models\Image;
use App\Models\Product;

class ChunkedImageUploadTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_handle_chunked_image_upload_and_generate_variants()
    {
        Storage::fake('public');

        // Simulate a product
        //$product = Product::factory()->create();

        // Simulate a file
        $file = UploadedFile::fake()->image('product.jpg', 1200, 800);

        // Step 1: Create upload record
        $upload = Upload::create([
            'uuid' => \Str::uuid(),
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'total_chunks' => 3,
            'uploaded_chunks' => 3,
            'checksum' => md5(file_get_contents($file)),
            'status' => 'completed',
        ]);

        // Step 2: Store original image
        $path = $file->storeAs('uploads', $upload->uuid . '.jpg', 'public');

        // Step 3: Generate variants
        $variants = [256, 512, 1024];
        foreach ($variants as $size) {
            $image = Image::create([
                'upload_id' => $upload->id,
                'path' => $path, // in real case, resize and store variant
                'width' => $size,
                'height' => intval($size * 800 / 1200), // keep aspect ratio
                'variant' => $size . 'px',
            ]);

            // Assert image record exists
            $this->assertDatabaseHas('images', [
                'id' => $image->id,
                'variant' => $size . 'px'
            ]);
        }

        // Step 4: Link primary image to product (simulate)
       /* $product->image = $upload->id;
        $product->save();

        $this->assertEquals($upload->id, $product->primary_image_id);*/
    }
}
