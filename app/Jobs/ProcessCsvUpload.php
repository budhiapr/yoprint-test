<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessCsvUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $uploadId;

    public function __construct($uploadId)
    {
        $this->uploadId = $uploadId;
    }

    public function handle()
    {
        $upload = Upload::findOrFail($this->uploadId);
        $path = $upload->file_path;

         Log::info("DEBUG CSV JOB", [
            'upload_id' => $this->uploadId,
            'path_in_db' => $path,
            'full_local_path' => Storage::disk('local')->path($path),
            'exists_local' => Storage::disk('local')->exists($path),
            'exists_public' => Storage::disk('public')->exists($path),
        ]);

        if (!Storage::disk('local')->exists($path)) {
            $upload->update(['status' => 'failed']);

            Log::error("File not found in local disk", 
            [
                'path' => $path,
                'full_path' => Storage::disk('local')->path($path)
            ]);

            return;
        }

        $filePath = Storage::disk('local')->path($path);
        
        $handle = fopen($filePath, 'r');
        
        // Remove BOM 
        $this->removeBom($filePath);

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            $upload->update(['status' => 'failed']);
            Log::error("CSV header is empty", ['file' => $filePath]);
            return;
        }

        // Clean column from BOM + whitespace
        $header = array_map(function($col) {
            // Remove BOM 
            if (strpos($col, "\xEF\xBB\xBF") === 0) {
                $col = substr($col, 3);
            }
            return trim($col);
        }, $header);

        // Debug header
        Log::info("Cleaned CSV header", ['header' => $header]);

        if (!$header) {
            fclose($handle);
            $upload->update(['status' => 'failed']);
            return;
        }

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);

            // Cleaned non-UTF-8
            foreach ($data as $key => $value) {
                if (is_string($value)) {
                    $data[$key] = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                }
            }

            $uniqueKey =
            ($data['unique_key'] ?? null)
            ?? ($data['UNIQUE_KEY'] ?? null)
            ?? ($data['Unique Key'] ?? null)
            ?? null;

            if (empty($uniqueKey)) {
                Log::error("Missing UNIQUE_KEY for row", $data);
                continue; // skip row / or fail job
            }

            Product::updateOrCreate(
                ['unique_key' => $uniqueKey],
                [
                    'title' => $data['PRODUCT_TITLE'] ?? null,
                    'description' => $data['PRODUCT_DESCRIPTION'] ?? null,
                    'style' => $data['STYLE#'] ?? null,
                    'main_color' => $data['SANMAR_MAINFRAME_COLOR'] ?? null,
                    'size' => $data['SIZE'] ?? null,
                    'color_name' => $data['COLOR_NAME'] ?? null,
                    'price' => !empty($data['PIECE_PRICE']) ? (float) $data['PIECE_PRICE'] : null,
                ]
            );
        }

        fclose($handle);
        $upload->update(['status' => 'completed']);
    }

    private function removeBom($filePath)
    {
        $content = file_get_contents($filePath);
        if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
            $content = substr($content, 3);
            file_put_contents($filePath, $content);
            Log::info("BOM removed from file", ['file' => $filePath]);
        }
    }
}