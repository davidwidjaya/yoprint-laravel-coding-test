@extends('layouts.app')

@section('content')
    <div class="max-w-6xl mx-auto p-6">
        <div class="grid md:grid-cols-2 gap-8">

            <div>
                <h2 class="text-lg font-bold mb-4">Upload CSV</h2>

                <form action="{{ route('uploads') }}" method="POST" enctype="multipart/form-data"
                    class="dropzone bg-white border-2 border-dashed border-gray-300 p-6 rounded-lg flex flex-col items-center justify-center h-64"
                    id="csvDropzone">
                    @csrf
                    <p class="text-gray-500 text-center">Drag & drop your CSV file here<br>or click to select</p>
                </form>

                <p id="uploadStatus" class="mt-3 text-green-600 font-medium"></p>
            </div>

            <div>
                <h2 class="text-lg font-bold mb-4">Recent Uploads</h2>

                <div class="bg-white border rounded-lg overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100 text-left">
                            <tr>
                                <th class="py-2 px-3 border-b">File Name</th>
                                <th class="py-2 px-3 border-b">Status</th>
                                <th class="py-2 px-3 border-b">Rows</th>
                                <th class="py-2 px-3 border-b">Uploaded</th>
                            </tr>
                        </thead>
                        <tbody id="uploadsTable">
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://unpkg.com/dropzone@5/dist/min/dropzone.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css" />

    <script>
        Dropzone.autoDiscover = false;

        let dropzone = new Dropzone("#csvDropzone", {
            paramName: "file",
            maxFilesize: 50,
            acceptedFiles: ".csv,.txt",
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            init: function() {
                this.on("sending", function() {
                    document.getElementById('uploadStatus').innerText = "Uploading...";
                });

                this.on("success", function(file, response) {
                    document.getElementById('uploadStatus').innerText = "Upload successful!";
                    fetchUploads();
                    this.removeFile(file);
                });

                this.on("error", function(file, errorMessage) {
                    console.error(errorMessage);
                    document.getElementById('uploadStatus').innerText = "Upload failed!";
                });
            }
        });

        async function fetchUploads() {
            try {
                const res = await fetch("{{ route('uploads.list') }}");
                const data = await res.json();
                let uploadsTable = document.getElementById('uploadsTable');
                uploadsTable.innerHTML = '';

                data.data.forEach(item => {
                    let row = document.createElement('tr');
                    row.innerHTML = `
                    <td class="py-2 px-3 border-b">${item.original_name}</td>
                    <td class="py-2 px-3 border-b">${item.status}</td>
                    <td class="py-2 px-3 border-b">${item.rows_processed}</td>
                    <td class="py-2 px-3 border-b">${new Date(item.created_at).toLocaleString()}</td>
                `;
                    uploadsTable.appendChild(row);
                });
            } catch (e) {
                console.error(e);
            }
        }

        fetchUploads();
        setInterval(fetchUploads, 5000);
    </script>
@endsection
