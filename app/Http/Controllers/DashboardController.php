<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Upload;
use App\Jobs\UploadCSV;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function dashboard()
    {
        return view('dashboard');
    }

    public function uploadList()
    {
        $uploads = Upload::orderBy('created_at', 'desc')->take(50)->get();

        return response()->json([
            'data' => $uploads
        ]);
    }

    public function uploads(Request $request)
    {
        if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
            return response()->json([
                'error' => 'No valid file uploaded.'
            ], 400);
        }

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();

        Log::info("Uploading file: $originalName ($mime)");

        $filenameOnly = pathinfo($originalName, PATHINFO_FILENAME);
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filenameOnly);
        $finalName = time() . '_' . $safeName . '.' . $ext;

        // checksum
        $contents = file_get_contents($file->getRealPath());
        $checksum = hash('sha256', $contents);

        $path = $file->storeAs('uploads', $finalName, 'public');
        Log::info("Stored file: $path");

        $upload = Upload::updateOrCreate(
            ['checksum' => $checksum],
            [
                'original_name' => $originalName,
                'path' => $path,
                'status' => 'pending',
                'rows_processed' => 0,
            ]
        );

        Log::info("Upload record ID {$upload->id}, status: {$upload->status}");

        if ($upload->status != 'completed') {
            UploadCSV::dispatch($upload->id);
            Log::info("Job dispatched with upload ID {$upload->id}");
        } else {
            Log::info("Upload already completed");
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
