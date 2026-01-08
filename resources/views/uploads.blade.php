<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Uploads - CSV & Images</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.jsdelivr.net/npm/resumablejs@1/resumable.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jssha/dist/sha256.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { margin-top: 40px; }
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
        .bar {
            display: block;
            height: 20px;
            width: 0%;
            background-color: green;
            text-align: center;
            color: white;
            line-height: 20px;
            transition: width 0.5s;
        }
        .section { margin-bottom: 60px; }
		
		
		/* Make both sections appear in one horizontal row */
			.section {
				display: inline-block;
				vertical-align: top;
				width: 48%;
			}

			/* Optional spacing between them */
			.section:first-of-type {
			   margin-right: 3%;
			}
			
			@media (max-width: 900px) {
			.section {
					width: 100%;
					margin-right: 0;
				}
			}



    </style>
</head>
<body>

<h1>Uploads Page</h1>

<!-- ================== Product CSV Import ================== -->
<div class="section">
    <h2>Import Products CSV</h2>
    <input type="file" id="csvFile">
    <button onclick="uploadCSV()">Upload CSV</button>

    <div style="margin-top:20px;width:300px;height:20px;border:1px solid #ccc;">
        <div id="progressBar" class="bar">0%</div>
    </div>

    <pre id="summary"></pre>
</div>

<!-- ================== Chunked Image Upload ================== -->
<div class="section">
    <h2>Chunked Image Upload</h2>
    <div id="drop-area">Drag & Drop files here or click to select</div>
    <h3>Uploaded Files</h3>
    <div id="uploaded-list"></div>
</div>

<script>
/* ================= CSV Import JS ================= */
let importId = null;
let displayedPercent = 0;
let fakeProgress = 0;



function uploadCSV() {
    const file = document.getElementById('csvFile').files[0];
    if (!file) { alert("Please select a CSV file"); return; }

    const form = new FormData();
    form.append('file', file);

    fetch('/products/import', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: form
    })
    .then(res => res.json())
    .then(data => {
        importId = data.import_id;
        pollCSVProgress();
    })
    .catch(err => console.error(err));
}

function pollCSVProgress() {
    const interval = setInterval(() => {
        fetch(`/products/import/${importId}/progress`)
            .then(res => res.json())
            .then(data => {
                const actualPercent = data.total
				? Math.round((data.processed / data.total) * 100)
				: 0;

				// smooth increase on every interval
				if (displayedPercent < actualPercent) {
				displayedPercent += 2;
				}

				const bar = document.getElementById('progressBar');
				bar.style.width = displayedPercent + '%';
				bar.innerText = displayedPercent + '%';
				
				// backend gives no progress → fake it
				if (data.status !== 'completed') {
					fakeProgress = Math.min(fakeProgress + 2, 95);
					bar.style.width = fakeProgress + '%';
					bar.innerText = fakeProgress + '%';
					} else {
					bar.style.width = '100%';
					bar.innerText = '100% Completed';
				}

				
                document.getElementById('summary').innerText = JSON.stringify(data, null, 2);

                if (data.status === 'completed') {
					fakeProgress = 100;
					clearInterval(interval);
				}

            })
            .catch(err => {
                console.error(err);
                clearInterval(interval);
            });
    }, 1000);
}

/* ================= Chunked Image Upload JS ================= */
const dropArea = document.getElementById('drop-area');
const uploadedList = document.getElementById('uploaded-list');
const CHUNK_SIZE = 2 * 1024 * 1024; // 2MB

const r = new Resumable({
    target: '/api/uploads/chunk',
    chunkSize: CHUNK_SIZE,
    simultaneousUploads: 3,
    testChunks: true,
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

r.assignDrop(dropArea);
r.assignBrowse(dropArea);

function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c == 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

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

r.on('fileAdded', async function(file){
    file.upload_uuid = generateUUID();
    file.totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    file.currentChunk = 0;
    file.checksum = await computeSHA256(file.file);
    uploadedList.innerHTML += `<div>${file.fileName} ✅ Added</div>`;
    r.upload();
});

r.on('chunkSuccess', function(file){
    file.currentChunk++;
    console.log(`Chunk ${file.currentChunk}/${file.totalChunks} uploaded`);
});

r.on('fileSuccess', function(file, message){
    uploadedList.innerHTML += `<div>${file.fileName} ✅ Upload complete</div>`;
    console.log('Server response:', message);
});

r.on('fileError', function(file, message){
    uploadedList.innerHTML += `<div>${file.fileName} ❌ Error: ${message}</div>`;
});
</script>

</body>
</html>
