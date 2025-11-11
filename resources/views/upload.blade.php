<!DOCTYPE html>
<html>
<head>
    <title>CSV Upload</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Dropzone CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css" />
    <style>
        .dropzone {
            border: 2px dashed #999;
            border-radius: 10px;
            background: #fafafa;
            padding: 40px 20px;
            text-align: center;
        }
        .dropzone .dz-message {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 400;
        }
    </style>
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2 class="mb-4">Upload CSV File</h2>

    {{-- Upload Box --}}
    <div class="card mb-4">
        <div class="card-body p-0">
            <form action="{{ route('upload.store') }}" 
                class="dropzone" 
                id="csv-upload-dropzone"
                method="POST"
                enctype="multipart/form-data">
                @csrf
                <div class="dz-message">
                    <p class="mb-2">Click or drag a CSV file here</p>
                    <p class="mb-0 text-muted">Only .csv or .txt files allowed (max 50MB)</p>
                </div>
            </form>
        </div>
    </div>

    {{-- Table Upload History --}}
    <div class="card">
        <div class="card-header">
            <strong>Upload History</strong>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>File Name</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($uploads as $upload)
                        <tr>
                            <td>
                                {{ $upload->created_at }} <br>
                                <small class="text-muted">
                                    ({{ $upload->created_at->diffForHumans() }})
                                </small>
                            </td>

                            <td>{{ $upload->file_name }}</td>

                            <td>
                                @if($upload->status == 'pending')
                                    <span class="badge bg-secondary">Pending</span>
                                @elseif($upload->status == 'processing')
                                    <span class="badge bg-info">Processing</span>
                                @elseif($upload->status == 'completed')
                                    <span class="badge bg-success">Completed</span>
                                @else
                                    <span class="badge bg-danger">Failed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-3">No files uploaded yet.</td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>
    </div>

</div>

<!-- Dropzone JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.js"></script>

<script>
    Dropzone.options.csvUploadDropzone = {
        url: "{{ route('upload.store') }}",
        paramName: "file",
        maxFilesize: 50, // MB
        acceptedFiles: ".csv,.txt",
        addRemoveLinks: false,
        dictDefaultMessage: "Click or drag a CSV file here",
        dictInvalidFileType: "File must be a CSV",
        dictFileTooBig: "File is too large (max 50MB)",
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        init: function() {
            this.on("success", function(file, response) {
                // Reload page after successful upload to update history
                window.location.reload();
            });
            this.on("error", function(file, errorMessage) {
                alert("Upload failed: " + errorMessage);
            });
        }
    };

    function refreshStatus() {
        fetch("{{ route('upload.status') }}")
            .then(response => response.json())
            .then(data => {
                let tbody = document.querySelector("table tbody");
                tbody.innerHTML = "";

                data.forEach(item => {
                    let badge = "";

                    if (item.status === "pending") {
                        badge = '<span class="badge bg-warning">Pending</span>';
                    } else if (item.status === "processing") {
                        badge = '<span class="badge bg-info">Processing</span>';
                    } else if (item.status === "completed") {
                        badge = '<span class="badge bg-success">Completed</span>';
                    } else {
                        badge = '<span class="badge bg-danger">Failed</span>';
                    }

                    tbody.innerHTML += `
                        <tr>
                            <td>${item.created_at}</td>
                            <td>${item.file_name}</td>
                            <td>${badge}</td>
                        </tr>
                    `;
                });
            });
    }

    // Refresh every 3 seconds
    setInterval(refreshStatus, 3000);
    refreshStatus();
</script>

</body>
</html>