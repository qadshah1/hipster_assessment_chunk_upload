<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chunked Image Upload</title>
    <script src="https://cdn.jsdelivr.net/npm/resumablejs@1/resumable.js"></script>
    <style>
        #drop-area {
            width: 400px;
            height: 200px;
            border: 2px dashed #ccc;
            border-radius: 10px;
            text-align: center;
            line-height: 200px;
            color: #999;
            margin-bottom: 20px;
            cursor: pointer;
        }
        #uploaded-list div { margin-bottom: 5px; }
    </style>
</head>
<body>

<h2>Chunked Image Upload</h2>
<div id="drop-area">Drag & Drop files here or click to select</div>

<h3>Uploaded Files</h3>
<div id="uploaded-list"></div>

<script>
const dropArea = document.getElementById('drop-area');
const uploadedList = document.getElementById('uploaded-list');

const CHUNK_SIZE = 2 * 1024 * 1024; // 2MB

// Initialize Resumable.js
const r = new Resumable({
    target: '/api/uploads/chunk',
    chunkSize: CHUNK_SIZE,
    simultaneousUploads: 3,
    testChunks: true,       // GET check if chunk exists
    query: function(file) {
        return {
            upload_uuid: file.upload_uuid,
            chunk_index: file.currentChunk,
            total_chunks: file.totalChunks,
            checksum: file.checksum,
            original_filename: file.fileName,
            mime_type: file.file.type,
            _token: '{{ csrf_token() }}'
        };
    }
});

// Assign drop & browse
r.assignDrop(dropArea);
r.assignBrowse(dropArea);

// Generate unique upload UUID using Resumable.js
function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c == 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

// Compute checksum using jsSHA (works in HTTP)
async function computeSHA256(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = function() {
            const shaObj = new jsSHA("SHA-256", "ARRAYBUFFER");
            shaObj.update(reader.result);
            resolve(shaObj.getHash("HEX"));
        };
        reader.onerror = reject;
        reader.readAsArrayBuffer(file);
    });
}

// File added
r.on('fileAdded', async function(file){
    file.upload_uuid = generateUUID();  // unique ID for backend
    file.totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    file.currentChunk = 0;

    file.checksum = await computeSHA256(file.file); // full file checksum

    uploadedList.innerHTML += `<div>${file.fileName} ✅ Added</div>`;

    r.upload(); // start uploading
});

// Chunk success
r.on('chunkSuccess', function(file){
    file.currentChunk++;
    console.log(`Chunk ${file.currentChunk}/${file.totalChunks} uploaded`);
});

// File complete
r.on('fileSuccess', function(file, message){
    uploadedList.innerHTML += `<div>${file.fileName} ✅ Upload complete</div>`;
    console.log('Server response:', message);
});

// File error
r.on('fileError', function(file, message){
    uploadedList.innerHTML += `<div>${file.fileName} ❌ Error: ${message}</div>`;
});
</script>

<!-- jsSHA for SHA-256 checksum -->
<script src="https://cdn.jsdelivr.net/npm/jssha/dist/sha256.min.js"></script>

</body>
</html>
