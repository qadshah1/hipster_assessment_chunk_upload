<?php

namespace App\Jobs;

use App\Models\Image;
use App\Models\Upload;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image as ImageCreator;
use Intervention\Image\Encoders\JpegEncoder;


class AssembleUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private int $uploadId) {
		
		$this->uploadId = $uploadId;
	}

    public function handle(): void
    {
        DB::transaction(function () {
            $upload = Upload::lockForUpdate()->findOrFail($this->uploadId);

            if ($upload->status != 'pending') {
                return; // idempotent
            }

            $upload->update(['status' => 'assembling']);

            $finalPath = storage_path("app/uploads/{$upload->uuid}");
            File::ensureDirectoryExists(dirname($finalPath));

            $output = fopen($finalPath, 'wb');

            for ($i = 0; $i < $upload->total_chunks; $i++) {
                $chunkPath = storage_path("app/chunks/{$upload->uuid}/chunk_{$i}");
                fwrite($output, file_get_contents($chunkPath));
            }

            fclose($output);

            // Checksum validation
            if (hash_file('sha256', $finalPath) !== $upload->checksum) {
                $upload->update(['status' => 'failed']);
                throw new Exception('Checksum mismatch');
            }

            $this->generateVariants($upload, $finalPath);

            $upload->update(['status' => 'completed']);
        });
    }

    protected function generateVariants(Upload $upload, string $path): void
    {
        $dir = storage_path('app/images');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($dir);
	
		$image = ImageCreator::make($path);

        $variants = [
            'original' => null,
            '256' => 256,
            '512' => 512,
            '1024' => 1024,
        ];

        foreach ($variants as $variant => $size) {
            $img = clone $image;

            if ($size !== null) {
                $img->resize($size, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }

            $filePath = "app/images/{$upload->uuid}_{$variant}.jpg";

            //Storage::put($filePath, (string) $img->encode('jpg', 90));
			
			//$encoder = new JpegEncoder(90);
			//$encoded = $img->toJpeg(90);
            //Storage::put($filePath, (string) $encoded);
			
			$imagePath = storage_path($filePath);
			$img->save($imagePath, 90);
			// save directly
            //$img->toJpeg(90)->save($imagePath);

            Image::create([
                'upload_id' => $upload->id,
                'path' => $filePath,
                'width' => $img->width(),
                'height' => $img->height(),
                'variant' => $variant,
            ]);
        }
    }
}
