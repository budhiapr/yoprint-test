<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCsvUpload;
use App\Models\Product;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    public function index() {
        $uploads = Upload::orderBy('created_at', 'desc')->get();
        return view('upload', compact('uploads'));
    }

    public function store(Request $request)
    {
        $request->validate(['file' => 'required|mimes:csv,txt']);

        $file = $request->file('file');

        if (!$file->isValid()) {
            dd('File is not valid:', $file->getErrorMessage());
        }

        $filename = time() . '-' . $file->getClientOriginalName();

        $destination = storage_path('app/private/uploads');

        if (!file_exists($destination)) {
            mkdir($destination, 0777, true);
        }

        $file->move($destination, $filename);

        $path = 'uploads/' . $filename;


        if (!$path) {
            dd('Failed saved into local.');
        }

        $upload = Upload::create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => 'pending',
        ]);

        // dispatch to background
        ProcessCsvUpload::dispatch($upload->id);

        return back()->with('success', 'File uploaded and processing started.');
    }

    public function status()
    {
        $uploads = Upload::latest()->get();

        return response()->json($uploads);
    }

}
