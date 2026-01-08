<!DOCTYPE html>
<html>
<head>
    <title>Product Import</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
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
    </style>
</head>
<body>
<h2>Import Products CSV</h2>

<input type="file" id="file">
<button onclick="upload()">Upload</button>

<div style="margin-top:20px;width:300px;height:20px;border:1px solid #ccc;">
    <div id="progressBar" class="bar">0%</div>
</div>

<pre id="summary"></pre>

<script>
let importId = null;

function upload() {
    const file = document.getElementById('file').files[0];
    const form = new FormData();
    form.append('file', file);

    fetch('/products/import', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
        },
        body: form
    })
    .then(res => res.json())
    .then(data => {
        importId = data.import_id;
        pollProgress();
    });
}

function pollProgress() {
    const interval = setInterval(() => {
        fetch(`/products/import/${importId}/progress`)
            .then(res => res.json())
            .then(data => {
                const percent = data.total
                    ? Math.round((data.processed / data.total) * 100)
                    : 0;

                const bar = document.getElementById('progressBar');
                bar.style.width = percent + '%';
                bar.innerText = percent + '%';

                document.getElementById('summary').innerText = JSON.stringify(data, null, 2);

                if (data.status === 'completed') {
                    bar.style.width = '100%';
                    bar.innerText = '100% Completed';
                    clearInterval(interval);
                }
            })
            .catch(err => {
                console.error(err);
                clearInterval(interval);
            });
    }, 1000);
}
</script>
</body>
</html>
