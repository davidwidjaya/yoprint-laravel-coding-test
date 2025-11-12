@extends('layouts.app')

@section('content')
    <div class="container mx-auto p-6">
        <div class="grid grid-cols-2 gap-6">
            {{-- Upload Section --}}
            <div>
                <h2 class="text-xl font-semibold mb-4">Upload CSV</h2>
                <form id="uploadForm"
                    class="border-2 border-dashed border-gray-300 rounded-lg p-6 flex flex-col items-center justify-center h-64 cursor-pointer hover:border-blue-400">
                    <input type="file" name="file" id="fileInput" class="hidden" accept=".csv,.txt">
                    <p id="uploadText" class="text-gray-500 text-center">Drag & drop your CSV file here<br>or click to
                        select</p>
                    <button type="submit"
                        class="mt-4 px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Upload</button>
                </form>
                <p id="uploadStatus" class="mt-2 text-green-600"></p>
            </div>

            <div>
                <h2 class="text-xl font-semibold mb-4">Recent Uploads</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="py-2 px-4 border-b">File Name</th>
                                <th class="py-2 px-4 border-b">Status</th>
                                <th class="py-2 px-4 border-b">Rows Processed</th>
                                <th class="py-2 px-4 border-b">Uploaded At</th>
                            </tr>
                        </thead>
                        <tbody id="uploadsTable">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const uploadForm = document.getElementById('uploadForm');
        const fileInput = document.getElementById('fileInput');
        const uploadText = document.getElementById('uploadText');
        const uploadStatus = document.getElementById('uploadStatus');
        const uploadsTable = document.getElementById('uploadsTable');

        uploadForm.addEventListener('click', () => fileInput.click());
        uploadForm.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadForm.classList.add('border-blue-400');
        });
        uploadForm.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadForm.classList.remove('border-blue-400');
        });
        uploadForm.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadForm.classList.remove('border-blue-400');
            fileInput.files = e.dataTransfer.files;
        });

        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!fileInput.files.length) {
                alert('Please select a file.');
                return;
            }

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            uploadStatus.textContent = 'Uploading...';

            const res = await fetch("{{ route('uploads') }}", {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                }
            });

            const data = await res.json();
            if (res.ok) {
                uploadStatus.textContent = 'Upload queued!';
                fileInput.value = '';
                fetchUploads();
            } else {
                uploadStatus.textContent = 'Upload failed!';
            }
        });

        // Fetch uploads
        async function fetchUploads() {
            const res = await fetch("{{ route('uploads.list') }}");
            const data = await res.json();

            uploadsTable.innerHTML = '';
            data.data.forEach(upload => {
                const row = document.createElement('tr');
                row.innerHTML = `
                <td class="py-2 px-4 border-b">${upload.original_name}</td>
                <td class="py-2 px-4 border-b">${upload.status}</td>
                <td class="py-2 px-4 border-b">${upload.rows_processed}</td>
                <td class="py-2 px-4 border-b">${new Date(upload.created_at).toLocaleString()}</td>
            `;
                uploadsTable.appendChild(row);
            });
        }

        // Initial fetch
        fetchUploads();

        // Long-Polling per 5 seconds
        setInterval(fetchUploads, 5000);
    </script>
@endsection
