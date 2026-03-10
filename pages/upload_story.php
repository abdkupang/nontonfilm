<?php
/**
 * NontonFilm — Upload Story Page
 * Separate from post upload — simpler UI for story content
 */
requireLogin();

$pageTitle = 'Create Story — NontonFilm';
$extraCSS = ['upload.css'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="upload-page">
        <h2 class="upload-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            Create story
        </h2>
        
        <div class="upload-area" id="storyUploadArea">
            <!-- Step 1: Choose file -->
            <div class="upload-dropzone" id="storyDropzone">
                <div class="dropzone-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="64" height="64">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                </div>
                <p class="dropzone-text">Add photo or video to your story</p>
                <p class="dropzone-hint">Disappears after 24 hours • MP4, JPG, PNG</p>
                <label class="btn-primary dropzone-btn">
                    <span>Select from computer</span>
                    <input type="file" accept="video/*,image/*" id="storyFileInput" hidden>
                </label>
            </div>
            
            <!-- Step 2: Preview & Options -->
            <div class="upload-form hidden" id="storyForm">
                <div class="upload-preview-section">
                    <div class="upload-preview story-preview-box" id="storyPreview">
                        <video id="storyPreviewVideo" playsinline muted loop></video>
                        <img id="storyPreviewImage" alt="">
                    </div>
                </div>
                
                <div class="upload-details">
                    <div class="detail-group">
                        <input type="text" id="storyText" placeholder="Add text overlay (optional)" class="story-text-input" maxlength="200">
                    </div>
                    
                    <div class="detail-group">
                        <label class="text-muted text-small" style="margin-bottom:6px;display:block;">Background color</label>
                        <div class="story-color-picker" id="storyColors">
                            <button type="button" class="color-option active" data-color="#000000" style="background:#000"></button>
                            <button type="button" class="color-option" data-color="#667eea" style="background:#667eea"></button>
                            <button type="button" class="color-option" data-color="#e6683c" style="background:#e6683c"></button>
                            <button type="button" class="color-option" data-color="#00c853" style="background:#00c853"></button>
                            <button type="button" class="color-option" data-color="#ff3040" style="background:#ff3040"></button>
                            <button type="button" class="color-option" data-color="#764ba2" style="background:#764ba2"></button>
                        </div>
                    </div>
                    
                    <div class="upload-actions">
                        <button class="btn-secondary" onclick="resetStory()">Cancel</button>
                        <button class="btn-primary" id="storyPublishBtn" onclick="publishStory()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                            Share Story
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Upload Progress -->
            <div class="upload-progress hidden" id="storyProgress">
                <div class="progress-circle">
                    <svg viewBox="0 0 120 120">
                        <circle cx="60" cy="60" r="54" fill="none" stroke="var(--bg-input)" stroke-width="8"/>
                        <circle cx="60" cy="60" r="54" fill="none" stroke="url(#storyGrad)" stroke-width="8" 
                                stroke-linecap="round" stroke-dasharray="339.292" stroke-dashoffset="339.292" id="storyProgressRing"/>
                        <defs>
                            <linearGradient id="storyGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="var(--accent-start)"/>
                                <stop offset="100%" stop-color="var(--accent-end)"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <span class="progress-text" id="storyProgressText">0%</span>
                </div>
                <p class="progress-label">Sharing your story...</p>
            </div>
        </div>
    </div>
</div>

<script>
let storyFile = null;
let selectedBgColor = '#000000';

document.addEventListener('DOMContentLoaded', () => {
    const dropzone = document.getElementById('storyDropzone');
    const fileInput = document.getElementById('storyFileInput');

    ['dragenter', 'dragover'].forEach(evt => {
        dropzone.addEventListener(evt, e => { e.preventDefault(); dropzone.classList.add('dragover'); });
    });
    ['dragleave', 'drop'].forEach(evt => {
        dropzone.addEventListener(evt, e => { e.preventDefault(); dropzone.classList.remove('dragover'); });
    });
    dropzone.addEventListener('drop', e => {
        if (e.dataTransfer.files.length) handleStoryFile(e.dataTransfer.files[0]);
    });
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) handleStoryFile(fileInput.files[0]);
    });

    // Color picker
    document.querySelectorAll('.color-option').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.color-option').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedBgColor = btn.dataset.color;
        });
    });
});

function handleStoryFile(file) {
    if (file.size > 50 * 1024 * 1024) { showToast('Max 50MB for stories', 'error'); return; }
    storyFile = file;
    const isVideo = file.type.startsWith('video/');
    const vid = document.getElementById('storyPreviewVideo');
    const img = document.getElementById('storyPreviewImage');

    document.getElementById('storyDropzone').classList.add('hidden');
    document.getElementById('storyForm').classList.remove('hidden');

    const url = URL.createObjectURL(file);
    if (isVideo) { vid.src = url; vid.style.display='block'; img.style.display='none'; vid.play(); }
    else { img.src = url; img.style.display='block'; vid.style.display='none'; }
}

function resetStory() {
    storyFile = null;
    document.getElementById('storyDropzone').classList.remove('hidden');
    document.getElementById('storyForm').classList.add('hidden');
    document.getElementById('storyProgress').classList.add('hidden');
    document.getElementById('storyFileInput').value = '';
    document.getElementById('storyText').value = '';
    document.getElementById('storyPreviewVideo').src = '';
    document.getElementById('storyPreviewImage').src = '';
}

async function publishStory() {
    if (!storyFile) { showToast('Please select a file', 'error'); return; }
    const text = document.getElementById('storyText').value;

    const formData = new FormData();
    formData.append('file', storyFile);
    if (text) formData.append('text', text);
    formData.append('bg_color', selectedBgColor);

    document.getElementById('storyForm').classList.add('hidden');
    document.getElementById('storyProgress').classList.remove('hidden');
    document.getElementById('storyPublishBtn').disabled = true;

    try {
        const xhr = new XMLHttpRequest();
        xhr.upload.addEventListener('progress', e => {
            if (e.lengthComputable) {
                const pct = Math.round((e.loaded / e.total) * 100);
                const ring = document.getElementById('storyProgressRing');
                const circumference = 2 * Math.PI * 54;
                ring.style.strokeDashoffset = circumference - (pct / 100) * circumference;
                document.getElementById('storyProgressText').textContent = pct + '%';
            }
        });
        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                const result = JSON.parse(xhr.responseText);
                if (result.success) {
                    showToast('Story shared! 📸');
                    setTimeout(() => { window.location.href = BASE_URL + '/'; }, 1000);
                } else {
                    showToast(result.error || 'Upload failed', 'error');
                    resetStory();
                }
            } else { showToast('Upload failed', 'error'); resetStory(); }
        });
        xhr.addEventListener('error', () => { showToast('Upload failed', 'error'); resetStory(); });
        xhr.open('POST', BASE_URL + '/api/story');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.send(formData);
    } catch (e) { showToast('Error: ' + e.message, 'error'); resetStory(); }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
