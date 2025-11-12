<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Upload;
use App\Jobs\UploadCSV;

class DashboardController extends Controller
{
    public function dashboard()
    {
        return view('dashboard'); 
    }

    public function uploadList()
    {
        $uploads = Upload::latest()->take(50)->get();

        return response()->json([
            'data' => $uploads
        ]);
    }

    public function uploads(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();

        $contents = file_get_contents($file->getRealPath());
        $checksum = hash('sha256', $contents);

        $path = $file->store('uploads');

        $upload = Upload::firstOrCreate(
            ['checksum' => $checksum],
            [
                'original_name' => $originalName,
                'path' => $path,
                'status' => 'pending',
                'rows_processed' => 0,
            ]
        );

        if ($upload->status !== 'completed') {
            $upload->update(['path' => $path, 'status' => 'pending']);
            UploadCSV::dispatch($upload);
        }

        return response()->json([
            'id' => $upload->id,
            'original_name' => $upload->original_name,
            'path' => $upload->path,
            'status' => $upload->status,
            'rows_processed' => $upload->rows_processed,
            'created_at' => $upload->created_at,
        ], 201);
    }
}
