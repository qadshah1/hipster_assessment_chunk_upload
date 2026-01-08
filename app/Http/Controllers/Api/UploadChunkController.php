<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\AssembleUploadJob;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class UploadChunkController extends Controller
{
    // GET: chunk existence check
    public function check(Request $request)
    {
        $identifier  = $request->resumableIdentifier;
        $chunkNumber = $request->resumableChunkNumber;

        $chunkPath = storage_path("app/uploads_temp/{$identifier}/chunk{$chunkNumber}");

        if (file_exists($chunkPath)) {
            return response('', 200); // chunk exists
        }

        return response('', 404); // chunk missing
    }
	
	public function store(Request $request)
    {
		$data = $request->validate([
            'upload_uuid' => 'required|uuid',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
            'checksum' => 'required|string',
            'original_filename' => 'required|string',
            'mime_type' => 'required|string',
            'file' => 'required|file',
        ]);
		
		

        $upload = Upload::firstOrCreate(
            ['uuid' => $data['upload_uuid']],
            [
                'original_filename' => $data['original_filename'],
                'mime_type' => $data['mime_type'],
                'total_chunks' => $data['total_chunks'],
                'checksum' => $data['checksum'],
            ]
        );

        $chunkDir = storage_path("app/chunks/{$upload->uuid}");
        File::ensureDirectoryExists($chunkDir);

        $chunkPath = "{$chunkDir}/chunk_{$data['chunk_index']}";

        // Idempotent chunk write
        if (!file_exists($chunkPath)) {
            file_put_contents($chunkPath, $request->file('file')->get());
            $upload->increment('uploaded_chunks');
        }
		
		
		

        if ($upload->uploaded_chunks == $upload->total_chunks) {
			
			
            AssembleUploadJob::dispatch($upload->id);
        }
		
		

        return response()->json([
            'message' => 'Chunk received',
            'uploaded_chunks' => $upload->uploaded_chunks,
        ]);
    }
}
