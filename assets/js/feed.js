/**
 * NontonFilm — Feed JavaScript
 * Handles infinite scroll feed loading and post card rendering
 */

let feedPage = 1;
let feedLoading = false;
let feedHasMore = true;

document.addEventListener('DOMContentLoaded', () => {
    loadFeed();

    // Infinite scroll
    window.addEventListener('scroll', () => {
        if (feedLoading || !feedHasMore) return;

        const scrollBottom = document.documentElement.scrollHeight - window.scrollY - window.innerHeight;
        if (scrollBottom < 400) {
            loadFeed();
        }
    });
});

async function loadFeed() {
    if (feedLoading || !feedHasMore) return;
    feedLoading = true;

    const result = await api(`feed?type=feed&page=${feedPage}`, {}, 'GET');
    if (!result) {
        feedLoading = false;
        return;
    }

    const container = document.getElementById('feedContainer');
    const loading = document.getElementById('feedLoading');
    const empty = document.getElementById('feedEmpty');

    if (result.posts.length === 0 && feedPage === 1) {
        loading.classList.add('hidden');
        empty.classList.remove('hidden');
        feedLoading = false;
        return;
    }

    result.posts.forEach(post => {
        container.appendChild(createPostCard(post));
    });

    loading.classList.add('hidden');
    feedHasMore = result.has_more;
    feedPage++;
    feedLoading = false;
}

function createPostCard(post) {
    const card = document.createElement('div');
    card.className = 'post-card';
    card.dataset.postId = post.id;

    const isVideo = post.type === 'reel' || post.type === 'video';

    card.innerHTML = `
        <div class="post-header">
            <a href="${post.profile_url}" class="post-user">
                <img src="${post.avatar_url}" alt="" class="post-user-avatar">
                <div class="post-user-info">
                    <span class="post-username">
                        ${escapeHtml(post.username)}
                        ${post.is_verified ? '<svg class="verified-badge" viewBox="0 0 24 24" fill="var(--accent-start)" width="14" height="14"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>' : ''}
                    </span>
                    <span class="post-time">${post.time_ago}</span>
                </div>
            </a>
            <button class="btn-icon post-more-btn" onclick="event.stopPropagation()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="1"></circle>
                    <circle cx="19" cy="12" r="1"></circle>
                    <circle cx="5" cy="12" r="1"></circle>
                </svg>
            </button>
        </div>
        
        <div class="post-media" onclick="${isVideo ? `this.querySelector('video').paused ? this.querySelector('video').play() : this.querySelector('video').pause()` : `location.href='${post.watch_url}'`}">
            ${isVideo ? `
                <video src="${post.file_url}" loop playsinline muted preload="metadata"
                       poster="${post.thumb_url}"></video>
                <div class="post-play-overlay">
                    <svg viewBox="0 0 24 24" fill="white"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                </div>
            ` : `
                <img src="${post.file_url}" alt="">
            `}
        </div>
        
        <div class="post-actions">
            <div class="action-group">
                <button class="action-btn like-btn ${post.is_liked ? 'liked' : ''}" 
                        onclick="toggleLike(${post.id}, this)" data-post="${post.id}">
                    <svg viewBox="0 0 24 24" fill="${post.is_liked ? 'var(--color-like)' : 'none'}" stroke="currentColor" stroke-width="2" ${post.is_liked ? 'style="color:var(--color-like)"' : ''}>
                        <path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path>
                    </svg>
                    <span class="like-count">${formatCount(post.like_count)}</span>
                </button>
                
                <button class="action-btn" onclick="location.href='${post.watch_url}'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path>
                    </svg>
                    <span>${formatCount(post.comment_count)}</span>
                </button>
                
                <button class="action-btn repost-btn ${post.is_reposted ? 'reposted' : ''}" 
                        onclick="toggleRepost(${post.id}, this)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="17 1 21 5 17 9"></polyline>
                        <path d="M3 11V9a4 4 0 014-4h14"></path>
                        <polyline points="7 23 3 19 7 15"></polyline>
                        <path d="M21 13v2a4 4 0 01-4 4H3"></path>
                    </svg>
                    <span class="repost-count">${formatCount(post.repost_count)}</span>
                </button>
                
                <button class="action-btn" onclick="sharePost(${post.id})">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </div>
            
            <button class="action-btn save-btn ${post.is_saved ? 'saved' : ''}" 
                    onclick="toggleSave(${post.id}, this)">
                <svg viewBox="0 0 24 24" fill="${post.is_saved ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"></path>
                </svg>
            </button>
        </div>
        
        <div class="post-likes">${formatCount(post.like_count)} likes</div>
        
        ${post.caption ? `
            <div class="post-caption-area">
                <p class="post-caption">
                    <a href="${post.profile_url}" class="caption-username">${escapeHtml(post.username)}</a>
                    ${escapeHtml(post.caption).substring(0, 150)}${post.caption.length > 150 ? '<span class="post-caption-more" onclick="this.parentElement.innerHTML=`<a href=\'' + post.profile_url + '\' class=\'caption-username\'>' + escapeHtml(post.username) + '</a> ' + escapeHtml(post.caption) + '`">... more</span>' : ''}
                </p>
            </div>
        ` : ''}
        
        ${post.comment_count > 0 ? `
            <a href="${post.watch_url}" class="post-view-comments">
                View all ${formatCount(post.comment_count)} comments
            </a>
        ` : ''}
    `;

    // Auto-play video on scroll (IntersectionObserver)
    if (isVideo) {
        const video = card.querySelector('video');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    video.play().catch(() => { });
                } else {
                    video.pause();
                }
            });
        }, { threshold: 0.5 });

        setTimeout(() => observer.observe(card), 100);

        // Double-tap to like
        setupDoubleTap(card.querySelector('.post-media'), post.id);
    }

    return card;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
