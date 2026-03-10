<?php
/**
 * NontonFilm — Upload Page
 */
requireLogin();

$pageTitle = 'Create — NontonFilm';
$extraCSS = ['upload.css'];
$extraJS = ['upload.js'];

$type = $_GET['type'] ?? 'post';

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="upload-page">
        <h2 class="upload-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            Create new post
        </h2>
        
        <div class="upload-area" id="uploadArea">
            <!-- Step 1: Choose file -->
            <div class="upload-dropzone" id="uploadDropzone">
                <div class="dropzone-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="64" height="64">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                </div>
                <p class="dropzone-text">Drag and drop video or image here</p>
                <p class="dropzone-hint">MP4, MOV, AVI, WEBM, JPG, PNG • Max 100MB</p>
                <label class="btn-primary dropzone-btn">
                    <span>Select from computer</span>
                    <input type="file" accept="video/*,image/*" id="fileInput" hidden>
                </label>
            </div>
            
            <!-- Step 2: Preview & Details -->
            <div class="upload-form hidden" id="uploadForm">
                <div class="upload-preview-section">
                    <div class="upload-preview" id="uploadPreview">
                        <video id="previewVideo" playsinline muted loop></video>
                        <img id="previewImage" alt="">
                    </div>
                    
                    <div class="upload-type-selector">
                        <label class="type-option">
                            <input type="radio" name="post_type" value="reel" checked>
                            <span class="type-label">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                                    <rect x="2" y="2" width="20" height="20" rx="5"></rect>
                                    <path d="M10 8l6 4-6 4V8z"></path>
                                </svg>
                                Reel
                            </span>
                        </label>
                        <label class="type-option">
                            <input type="radio" name="post_type" value="video">
                            <span class="type-label">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                                    <polygon points="23 7 16 12 23 17 23 7"></polygon>
                                    <rect x="1" y="5" width="15" height="14" rx="2"></rect>
                                </svg>
                                Video
                            </span>
                        </label>
                        <label class="type-option">
                            <input type="radio" name="post_type" value="image">
                            <span class="type-label">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                                    <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                Photo
                            </span>
                        </label>
                    </div>
                </div>
                
                <div class="upload-details">
                    <div class="detail-group">
                        <textarea id="captionInput" placeholder="Write a caption..." rows="4" maxlength="2200"></textarea>
                        <div class="caption-count"><span id="captionCount">0</span>/2,200</div>
                    </div>
                    
                    <div class="detail-group">
                        <div class="music-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                                <path d="M9 18V5l12-2v13"></path>
                                <circle cx="6" cy="18" r="3"></circle>
                                <circle cx="18" cy="16" r="3"></circle>
                            </svg>
                            <input type="text" id="musicName" placeholder="Song name (optional)">
                        </div>
                        <div class="music-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input type="text" id="musicArtist" placeholder="Artist name (optional)">
                        </div>
                    </div>
                    
                    <div class="upload-actions">
                        <button class="btn-secondary" onclick="resetUpload()">Cancel</button>
                        <button class="btn-primary" id="publishBtn" onclick="publishPost()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                            Share
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Upload Progress -->
            <div class="upload-progress hidden" id="uploadProgress">
                <div class="progress-circle" id="progressCircle">
                    <svg viewBox="0 0 120 120">
                        <circle cx="60" cy="60" r="54" fill="none" stroke="var(--bg-input)" stroke-width="8"/>
                        <circle cx="60" cy="60" r="54" fill="none" stroke="url(#progressGrad)" stroke-width="8" 
                                stroke-linecap="round" stroke-dasharray="339.292" stroke-dashoffset="339.292" id="progressRing"/>
                        <defs>
                            <linearGradient id="progressGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="var(--accent-start)"/>
                                <stop offset="100%" stop-color="var(--accent-end)"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <span class="progress-text" id="progressText">0%</span>
                </div>
                <p class="progress-label">Uploading your post...</p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
