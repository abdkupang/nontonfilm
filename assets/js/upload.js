/**
 * NontonFilm — Upload JavaScript
 * Drag & drop, preview, and upload handling
 */

let selectedFile = null;

document.addEventListener('DOMContentLoaded', () => {
    const dropzone = document.getElementById('uploadDropzone');
    const fileInput = document.getElementById('fileInput');
    const captionInput = document.getElementById('captionInput');

    // Drag & Drop
    ['dragenter', 'dragover'].forEach(evt => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if (files.length) handleFile(files[0]);
    });

    // File input change
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) handleFile(fileInput.files[0]);
    });

    // Caption counter
    captionInput.addEventListener('input', () => {
        document.getElementById('captionCount').textContent = captionInput.value.length;
    });
});

function handleFile(file) {
    const maxSize = 100 * 1024 * 1024; // 100MB
    if (file.size > maxSize) {
        showToast('File too large. Maximum 100MB.', 'error');
        return;
    }

    selectedFile = file;
    const isVideo = file.type.startsWith('video/');
    const isImage = file.type.startsWith('image/');

    if (!isVideo && !isImage) {
        showToast('Unsupported file type', 'error');
        return;
    }

    // Show preview
    const dropzone = document.getElementById('uploadDropzone');
    const form = document.getElementById('uploadForm');
    const previewVideo = document.getElementById('previewVideo');
    const previewImage = document.getElementById('previewImage');

    dropzone.classList.add('hidden');
    form.classList.remove('hidden');

    const url = URL.createObjectURL(file);

    if (isVideo) {
        previewVideo.src = url;
        previewVideo.style.display = 'block';
        previewImage.style.display = 'none';
        previewVideo.play();

        // Auto-select type based on duration
        previewVideo.addEventListener('loadedmetadata', () => {
            if (previewVideo.duration <= 60) {
                document.querySelector('input[value="reel"]').checked = true;
            } else {
                document.querySelector('input[value="video"]').checked = true;
            }
        });
    } else {
        previewImage.src = url;
        previewImage.style.display = 'block';
        previewVideo.style.display = 'none';
        document.querySelector('input[value="image"]').checked = true;
    }
}

function resetUpload() {
    selectedFile = null;
    document.getElementById('uploadDropzone').classList.remove('hidden');
    document.getElementById('uploadForm').classList.add('hidden');
    document.getElementById('uploadProgress').classList.add('hidden');
    document.getElementById('fileInput').value = '';
    document.getElementById('captionInput').value = '';
    document.getElementById('captionCount').textContent = '0';
    document.getElementById('previewVideo').src = '';
    document.getElementById('previewImage').src = '';
    const mn = document.getElementById('musicName');
    const ma = document.getElementById('musicArtist');
    if (mn) mn.value = '';
    if (ma) ma.value = '';
}

async function publishPost() {
    if (!selectedFile) {
        showToast('Please select a file', 'error');
        return;
    }

    const caption = document.getElementById('captionInput').value;
    const type = document.querySelector('input[name="post_type"]:checked').value;

    const musicName = document.getElementById('musicName') ? document.getElementById('musicName').value : '';
    const musicArtist = document.getElementById('musicArtist') ? document.getElementById('musicArtist').value : '';

    const formData = new FormData();
    formData.append('file', selectedFile);
    formData.append('caption', caption);
    formData.append('type', type);
    if (musicName) formData.append('music_name', musicName);
    if (musicArtist) formData.append('music_artist', musicArtist);

    // Show progress
    document.getElementById('uploadForm').classList.add('hidden');
    document.getElementById('uploadProgress').classList.remove('hidden');

    const publishBtn = document.getElementById('publishBtn');
    publishBtn.disabled = true;

    try {
        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const pct = Math.round((e.loaded / e.total) * 100);
                updateProgress(pct);
            }
        });

        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                const result = JSON.parse(xhr.responseText);
                if (result.success) {
                    updateProgress(100);
                    showToast('Post shared successfully! 🎉');
                    setTimeout(() => {
                        window.location.href = result.redirect;
                    }, 1000);
                } else {
                    showToast(result.error || 'Upload failed', 'error');
                    resetUpload();
                }
            } else {
                showToast('Upload failed', 'error');
                resetUpload();
            }
        });

        xhr.addEventListener('error', () => {
            showToast('Upload failed. Please try again.', 'error');
            resetUpload();
        });

        xhr.open('POST', BASE_URL + '/api/upload');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.send(formData);

    } catch (error) {
        showToast('Upload failed: ' + error.message, 'error');
        resetUpload();
    }
}

function updateProgress(pct) {
    const ring = document.getElementById('progressRing');
    const text = document.getElementById('progressText');
    const circumference = 2 * Math.PI * 54; // r=54
    const offset = circumference - (pct / 100) * circumference;

    ring.style.strokeDashoffset = offset;
    text.textContent = pct + '%';
}
