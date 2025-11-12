<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UploadCSV implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $upload;

    public function __construct(Upload $upload)
    {
        $this->upload = $upload;
    }

    public function handle()
    {
        $this->upload->status = 'processing';
        $this->upload->save();

        $filePath = storage_path('app/' . $this->upload->path);
        $rowsProcessed = 0;

        // Check file exists
        if (!file_exists($filePath)) {
            $this->upload->status = 'failed';
            $this->upload->save();
            return;
        }

        // Open CSV file
        $fileHandle = fopen($filePath, 'r');
        if ($fileHandle === false) {
            $this->upload->status = 'failed';
            $this->upload->save();
            return;
        }

        $header = fgetcsv($fileHandle);

        //Read each row
        while (($row = fgetcsv($fileHandle)) !== false) {
            $rowsProcessed++;

            $data = [];
            foreach ($header as $index => $columnName) {
                $data[$columnName] = $row[$index] ?? null;
            }

            // Check UTF-8
            foreach ($data as $key => $value) {
                $data[$key] = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            }

            Product::updateOrCreate(
                ['unique_key' => $data['UNIQUE_KEY']],
                [
                    'product_title' => $data['PRODUCT_TITLE'] ?? null,
                    'product_description' => $data['PRODUCT_DESCRIPTION'] ?? null,
                    'style' => $data['STYLE#'] ?? null,
                    'sanmar_mainframe_color' => $data['SANMAR_MAINFRAME_COLOR'] ?? null,
                    'size' => $data['SIZE'] ?? null,
                    'color_name' => $data['COLOR_NAME'] ?? null,
                    'piece_price' => $data['PIECE_PRICE'] ?? null,
                ]
            );
        }

        fclose($fileHandle);

        $this->upload->status = 'completed';
        $this->upload->rows_processed = $rowsProcessed;
        $this->upload->save();
    }
}
