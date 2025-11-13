<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UploadCSV implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $uploadId;
    public $tries = 3;
    public $timeout = 300;

    protected $upload;

    public function __construct($uploadId)
    {
        $this->uploadId = $uploadId;
    }

    public function handle()
    {
        try {
            $this->upload = Upload::findOrFail($this->uploadId);
            Log::info("start upload csv job for ID {$this->upload->id}");

            $this->upload->update(['status' => 'processing']);

            $filePath = Storage::disk('public')->path($this->upload->path);

            if (!file_exists($filePath)) {
                throw new \Exception("File not found: $filePath");
            }

            $contents = file_get_contents($filePath);
            if ($contents === false) {
                throw new \Exception("Failed to read file: $filePath");
            }


            $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
            $contents = str_replace(["\r\n", "\r"], "\n", $contents);

            $firstLine = strtok($contents, "\n");
            $delimiter = (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) ? "\t" : ",";
            Log::info("Delimiter detected: " . ($delimiter === "\t" ? "tab" : "comma"));

            $handle = fopen('php://memory', 'r+');
            fwrite($handle, $contents);
            rewind($handle);

            $header = fgetcsv($handle, 0, $delimiter);
            if (!$header) {
                throw new \Exception("Couldn't read CSV header");
            }

            $header = array_map(function ($h) {
                $h = preg_replace('/[\x00-\x1F\x7F]/u', '', $h);
                return trim($h);
            }, $header);

            Log::info("Header columns: " . json_encode($header));

            $rowsProcessed = 0;
            $rowsInserted = 0;
            $rowsSkipped = 0;
            $emptyCount = 0;
            $maxEmptyRows = 50;

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowsProcessed++;

                $data = [];
                foreach ($header as $i => $col) {
                    $value = trim($row[$i] ?? '');
                    $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                    $value = preg_replace('/[^\P{C}\n]+/u', '', $value);
                    $value = html_entity_decode($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
                    $data[$col] = $value;
                }

                $uniqueKey = $data['UNIQUE_KEY'] ?? null;

                if (empty($uniqueKey)) {
                    $rowsSkipped++;
                    $emptyCount++;
                    if ($emptyCount >= $maxEmptyRows) {
                        Log::info("{$emptyCount} empty UNIQUE_KEY rows detected, stopping early.");
                        break;
                    }
                    continue;
                }

                $emptyCount = 0;

                try {
                    Product::updateOrCreate(
                        ['unique_key' => $uniqueKey],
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
                    $rowsInserted++;
                } catch (\Exception $e) {
                    $rowsSkipped++;
                    Log::error("Row {$rowsProcessed} error: " . $e->getMessage());
                }

                if ($rowsProcessed % 100 === 0) {
                    $this->upload->update(['rows_processed' => $rowsProcessed]);
                    Log::info("Processed {$rowsProcessed} rows for upload ID {$this->upload->id}");
                }
            }

            fclose($handle);

            $this->upload->update([
                'rows_processed' => $rowsProcessed,
                'status' => 'completed',
            ]);

            Log::info("end upload csv done for ID {$this->upload->id}");
            Log::info("Summary: {$rowsProcessed} processed, {$rowsInserted} inserted/updated, {$rowsSkipped} skipped.");
        } catch (Throwable $e) {
            Log::error("failed upload csv for ID {$this->upload?->id}: " . $e->getMessage());

            if ($this->upload) {
                $this->upload->update([
                    'status' => 'failed',
                    'message' => $e->getMessage(),
                ]);
            }

            throw $e;
        }
    }

    public function failed(Throwable $exception)
    {
        Log::error("upload csv permanently failed for ID {$this->upload?->id}");

        if ($this->upload) {
            $this->upload->update([
                'status' => 'failed',
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
