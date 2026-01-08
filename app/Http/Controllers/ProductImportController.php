<?php

namespace App\Http\Controllers;

use App\Imports\ProductsImport;
use App\Models\Import;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ProductImportController extends Controller
{
    public function index()
    {
        return view('products.import');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx',
        ]);

        $import = Import::create([
            'type' => 'products',
            'status' => 'processing',
        ]);

        Excel::queueImport(
            new ProductsImport($import),
            $request->file('file')
        )->chain([
            fn () => $import->update(['status' => 'completed']),
        ]);

        return response()->json([
            'import_id' => $import->id,
        ]);
    }

    public function progress(Import $import)
    {
        return response()->json($import);
    }
}
