/**
 * NontonFilm — Reels JavaScript
 * Vertical swipe reels player with full-screen video
 */

let reelPage = 1;
let reelLoading = false;
let reelHasMore = true;
let currentReelIndex = 0;

document.addEventListener('DOMContentLoaded', () => {
    loadReels();

    const wrapper = document.getElementById('reelsWrapper');

    // Scroll snap detection
    wrapper.addEventListener('scrollend', () => {
        updateCurrentReel();
    });

    // Fallback for browsers without scrollend
    let scrollTimer;
    wrapper.addEventListener('scroll', () => {
        clearTimeout(scrollTimer);
        scrollTimer = setTimeout(() => {
            updateCurrentReel();

            // Load more when near end
            const scrollBottom = wrapper.scrollHeight - wrapper.scrollTop - wrapper.clientHeight;
            if (scrollBottom < wrapper.clientHeight && !reelLoading && reelHasMore) {
                loadReels();
            }
        }, 150);
    });

    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'j') {
            e.preventDefault();
            navigateReel('next');
        } else if (e.key === 'ArrowUp' || e.key === 'k') {
            e.preventDefault();
            navigateReel('prev');
        } else if (e.key === ' ') {
            e.preventDefault();
            toggleCurrentReelPlayback();
        }
    });

    // Nav buttons
    document.getElementById('reelNavUp')?.addEventListener('click', () => navigateReel('prev'));
    document.getElementById('reelNavDown')?.addEventListener('click', () => navigateReel('next'));
});

async function loadReels() {
    if (reelLoading || !reelHasMore) return;
    reelLoading = true;

    let url = `feed?type=reels&page=${reelPage}`;
    if (typeof REEL_START_ID !== 'undefined' && REEL_START_ID && reelPage === 1) {
        url += `&start_id=${REEL_START_ID}`;
    }

    const result = await api(url, {}, 'GET');
    if (!result) {
        reelLoading = false;
        return;
    }

    const wrapper = document.getElementById('reelsWrapper');

    result.posts.forEach(post => {
        wrapper.appendChild(createReelItem(post));
    });

    reelHasMore = result.has_more;
    reelPage++;
    reelLoading = false;

    // Auto-play first reel
    if (reelPage === 2) {
        updateCurrentReel();
    }
}

function createReelItem(post) {
    const reel = document.createElement('div');
    reel.className = 'reel-item';
    reel.dataset.postId = post.id;

    reel.innerHTML = `
        <div class="reel-video-container">
            <video 
                src="${post.file_url}" 
                loop 
                playsinline 
                preload="metadata"
                poster="${post.thumb_url}"
                onclick="toggleReelPlayback(this)"
            ></video>
            
            <!-- Progress -->
            <div class="reel-progress">
                <div class="reel-progress-bar" data-reel-progress></div>
            </div>
            
            <!-- Play/Pause Indicator -->
            <div class="reel-play-indicator" data-play-indicator>
                <svg viewBox="0 0 24 24" fill="white"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
            </div>
            
            <!-- Info overlay -->
            <div class="reel-info">
                <a href="${post.profile_url}" class="reel-user">
                    <img src="${post.avatar_url}" alt="">
                    <span class="reel-username">${escapeHtmlReel(post.username)}</span>
                    ${!post.is_following && post.user_id !== getCurrentUserId() ? `
                        <button class="reel-follow-btn" onclick="event.preventDefault();event.stopPropagation();toggleFollow(${post.user_id}, this)">Follow</button>
                    ` : ''}
                </a>
                ${post.caption ? `<p class="reel-caption" onclick="this.classList.toggle('expanded')">${escapeHtmlReel(post.caption)}</p>` : ''}
            </div>
            
            <!-- Action buttons (right side) -->
            <div class="reel-actions">
                <button class="reel-action-btn like-btn ${post.is_liked ? 'liked' : ''}" 
                        onclick="toggleLike(${post.id}, this)" data-post="${post.id}">
                    <svg viewBox="0 0 24 24" fill="${post.is_liked ? 'var(--color-like)' : 'none'}" stroke="currentColor" stroke-width="2" ${post.is_liked ? 'style="color:var(--color-like)"' : ''}>
                        <path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path>
                    </svg>
                    <span class="like-count">${formatCount(post.like_count)}</span>
                </button>
                
                <button class="reel-action-btn" onclick="location.href='${post.watch_url}'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                        <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path>
                    </svg>
                    <span>${formatCount(post.comment_count)}</span>
                </button>
                
                <button class="reel-action-btn" onclick="sharePost(${post.id})">
                    <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                    <span>Share</span>
                </button>
                
                <button class="reel-action-btn save-btn ${post.is_saved ? 'saved' : ''}" 
                        onclick="toggleSave(${post.id}, this)">
                    <svg viewBox="0 0 24 24" fill="${post.is_saved ? 'white' : 'none'}" stroke="white" stroke-width="2">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"></path>
                    </svg>
                    <span>Save</span>
                </button>
            </div>
        </div>
    `;

    // Setup video progress
    const video = reel.querySelector('video');
    const progressBar = reel.querySelector('[data-reel-progress]');

    video.addEventListener('timeupdate', () => {
        if (video.duration) {
            const pct = (video.currentTime / video.duration) * 100;
            progressBar.style.width = pct + '%';
        }
    });

    // Double-tap to like
    let lastTap = 0;
    reel.querySelector('.reel-video-container').addEventListener('touchend', (e) => {
        const now = Date.now();
        if (now - lastTap < 300) {
            e.preventDefault();
            // Show heart
            const heart = document.createElement('div');
            heart.innerHTML = '<svg viewBox="0 0 24 24" fill="var(--color-like)" width="80" height="80"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path></svg>';
            heart.style.cssText = 'position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;animation:heartBeat 0.8s ease forwards;z-index:10;filter:drop-shadow(0 0 20px rgba(255,48,64,0.5));';
            reel.querySelector('.reel-video-container').appendChild(heart);
            setTimeout(() => heart.remove(), 800);

            const likeBtn = reel.querySelector('.like-btn');
            if (likeBtn && !likeBtn.classList.contains('liked')) {
                toggleLike(parseInt(reel.dataset.postId), likeBtn);
            }
        }
        lastTap = now;
    });

    return reel;
}

function updateCurrentReel() {
    const wrapper = document.getElementById('reelsWrapper');
    const reels = wrapper.querySelectorAll('.reel-item');
    const scrollTop = wrapper.scrollTop;
    const height = wrapper.clientHeight;

    let newIndex = Math.round(scrollTop / height);
    if (newIndex === currentReelIndex) return;
    currentReelIndex = newIndex;

    reels.forEach((reel, i) => {
        const video = reel.querySelector('video');
        if (i === currentReelIndex) {
            video.play().catch(() => { });
            video.muted = false;
        } else {
            video.pause();
            video.currentTime = 0;
        }
    });

    // Show/hide nav buttons
    const upBtn = document.getElementById('reelNavUp');
    const downBtn = document.getElementById('reelNavDown');
    if (upBtn) upBtn.style.display = currentReelIndex > 0 ? '' : 'none';
    if (downBtn) downBtn.style.display = currentReelIndex < reels.length - 1 ? '' : 'none';

    // Track view
    const currentReel = reels[currentReelIndex];
    if (currentReel) {
        api('feed?action=view&post_id=' + currentReel.dataset.postId, {}, 'GET');
    }
}

function navigateReel(direction) {
    const wrapper = document.getElementById('reelsWrapper');
    const height = wrapper.clientHeight;

    if (direction === 'next') {
        wrapper.scrollBy({ top: height, behavior: 'smooth' });
    } else {
        wrapper.scrollBy({ top: -height, behavior: 'smooth' });
    }
}

function toggleReelPlayback(video) {
    const indicator = video.parentElement.querySelector('[data-play-indicator]');

    if (video.paused) {
        video.play();
        indicator.querySelector('svg').innerHTML = '<polygon points="5 3 19 12 5 21 5 3"></polygon>';
    } else {
        video.pause();
        indicator.querySelector('svg').innerHTML = '<rect x="6" y="4" width="4" height="16" fill="white"></rect><rect x="14" y="4" width="4" height="16" fill="white"></rect>';
    }

    indicator.classList.add('show');
    setTimeout(() => indicator.classList.remove('show'), 500);
}

function toggleCurrentReelPlayback() {
    const wrapper = document.getElementById('reelsWrapper');
    const reels = wrapper.querySelectorAll('.reel-item');
    const video = reels[currentReelIndex]?.querySelector('video');
    if (video) toggleReelPlayback(video);
}

function getCurrentUserId() {
    // This is set if needed
    return window.__currentUserId || 0;
}

function escapeHtmlReel(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
