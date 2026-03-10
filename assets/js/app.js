/**
 * NontonFilm — Core JavaScript
 */

const BASE_URL = '/nontonfilm';

// ═══════════════════════════════════════════
// API Helper
// ═══════════════════════════════════════════

async function api(endpoint, data = {}, method = 'POST') {
    try {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (method !== 'GET') {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(BASE_URL + '/api/' + endpoint, options);
        const result = await response.json();

        if (!response.ok) {
            if (response.status === 401) {
                window.location.href = BASE_URL + '/login';
                return null;
            }
            throw new Error(result.error || 'Something went wrong');
        }

        return result;
    } catch (error) {
        console.error('API Error:', error);
        showToast(error.message, 'error');
        return null;
    }
}


// ═══════════════════════════════════════════
// Toast Notifications
// ═══════════════════════════════════════════

function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => toast.remove(), 3000);
}


// ═══════════════════════════════════════════
// Like Toggle
// ═══════════════════════════════════════════

async function toggleLike(postId, btn) {
    const result = await api('like', { post_id: postId });
    if (!result) return;

    const icon = btn.querySelector('svg');
    const countEl = btn.closest('.post-actions')?.querySelector('.like-count')
        || btn.closest('.reel-actions')?.querySelector('.like-count');

    if (result.liked) {
        btn.classList.add('liked');
        icon.setAttribute('fill', 'var(--color-like)');
        icon.style.color = 'var(--color-like)';
        btn.classList.add('like-burst');
        setTimeout(() => btn.classList.remove('like-burst'), 800);
    } else {
        btn.classList.remove('liked');
        icon.setAttribute('fill', 'none');
        icon.style.color = '';
    }

    if (countEl) {
        countEl.textContent = result.count;
    }
}


// ═══════════════════════════════════════════
// Save Toggle
// ═══════════════════════════════════════════

async function toggleSave(postId, btn) {
    const result = await api('save', { post_id: postId });
    if (!result) return;

    if (result.saved) {
        btn.classList.add('saved');
        btn.querySelector('svg').setAttribute('fill', 'currentColor');
        showToast('Saved to collection');
    } else {
        btn.classList.remove('saved');
        btn.querySelector('svg').setAttribute('fill', 'none');
        showToast('Removed from saved');
    }
}


// ═══════════════════════════════════════════
// Repost Toggle
// ═══════════════════════════════════════════

async function toggleRepost(postId, btn) {
    const result = await api('repost', { post_id: postId });
    if (!result) return;

    const countEl = btn.closest('.post-actions')?.querySelector('.repost-count')
        || btn.closest('.reel-actions')?.querySelector('.repost-count');

    if (result.reposted) {
        btn.classList.add('reposted');
        showToast('Reposted!');
    } else {
        btn.classList.remove('reposted');
        showToast('Repost removed');
    }

    if (countEl) {
        countEl.textContent = result.count;
    }
}


// ═══════════════════════════════════════════
// Follow Toggle
// ═══════════════════════════════════════════

async function toggleFollow(userId, btn) {
    const result = await api('follow', { user_id: userId });
    if (!result) return;

    if (result.following) {
        btn.classList.add('following');
        btn.textContent = 'Following';
        showToast('Following!');
    } else {
        btn.classList.remove('following');
        btn.textContent = 'Follow';
    }
}


// ═══════════════════════════════════════════
// Share
// ═══════════════════════════════════════════

function sharePost(postId) {
    const url = window.location.origin + BASE_URL + '/watch/' + postId;

    if (navigator.share) {
        navigator.share({
            title: 'Check this out on NontonFilm',
            url: url
        }).catch(() => { });
    } else {
        navigator.clipboard.writeText(url).then(() => {
            showToast('Link copied to clipboard!');
        }).catch(() => {
            // Fallback
            const input = document.createElement('input');
            input.value = url;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            input.remove();
            showToast('Link copied!');
        });
    }
}


// ═══════════════════════════════════════════
// Double-tap to like (for video cards)
// ═══════════════════════════════════════════

function setupDoubleTap(element, postId) {
    let lastTap = 0;
    element.addEventListener('touchend', (e) => {
        const now = Date.now();
        if (now - lastTap < 300) {
            e.preventDefault();
            // Show heart animation
            const heart = document.createElement('div');
            heart.innerHTML = '<svg viewBox="0 0 24 24" fill="var(--color-like)" width="80" height="80"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path></svg>';
            heart.style.cssText = 'position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;animation:heartBeat 0.8s ease forwards;z-index:10;filter:drop-shadow(0 0 10px rgba(255,48,64,0.5));';
            element.style.position = 'relative';
            element.appendChild(heart);
            setTimeout(() => heart.remove(), 800);

            // Trigger like
            const likeBtn = element.closest('.post-card')?.querySelector('.like-btn')
                || document.querySelector(`.like-btn[data-post="${postId}"]`);
            if (likeBtn && !likeBtn.classList.contains('liked')) {
                toggleLike(postId, likeBtn);
            }
        }
        lastTap = now;
    });
}


// ═══════════════════════════════════════════
// Infinite Scroll Helper
// ═══════════════════════════════════════════

function setupInfiniteScroll(callback, threshold = 300) {
    let loading = false;
    let hasMore = true;

    window.addEventListener('scroll', async () => {
        if (loading || !hasMore) return;

        const scrollBottom = document.documentElement.scrollHeight - window.scrollY - window.innerHeight;
        if (scrollBottom < threshold) {
            loading = true;
            const more = await callback();
            hasMore = more !== false;
            loading = false;
        }
    });

    return {
        setHasMore: (val) => { hasMore = val; },
        reset: () => { loading = false; hasMore = true; }
    };
}


// ═══════════════════════════════════════════
// Format numbers
// ═══════════════════════════════════════════

function formatCount(num) {
    num = parseInt(num) || 0;
    if (num >= 1000000) return (num / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
    return num.toString();
}


// ═══════════════════════════════════════════
// Time ago
// ═══════════════════════════════════════════

function timeAgo(dateStr) {
    const now = new Date();
    const date = new Date(dateStr);
    const diff = Math.floor((now - date) / 1000);

    if (diff < 60) return 'now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd';
    if (diff < 2592000) return Math.floor(diff / 604800) + 'w';
    return Math.floor(diff / 2592000) + 'mo';
}


// ═══════════════════════════════════════════
// Init
// ═══════════════════════════════════════════

document.addEventListener('DOMContentLoaded', () => {
    // Lazy load images
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        observer.unobserve(img);
                    }
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(img => observer.observe(img));
    }

    // Init theme from localStorage
    initTheme();

    // Auto-link hashtags and mentions in captions
    linkifyContent();

    // Load suggested users widget on home page
    if (document.getElementById('suggestedUsers')) {
        loadSuggestedUsers();
    }

    // Update last seen
    if (document.body.dataset.userId) {
        fetch(BASE_URL + '/api/profile', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'heartbeat' })
        }).catch(() => { });
    }
});


// ═══════════════════════════════════════════
// Theme Toggle
// ═══════════════════════════════════════════

function initTheme() {
    const saved = localStorage.getItem('nf-theme') || 'dark';
    document.documentElement.setAttribute('data-theme', saved);
    updateThemeLabel(saved);
}

function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('nf-theme', next);
    updateThemeLabel(next);
    showToast(`Switched to ${next} mode`);
}

function updateThemeLabel(theme) {
    const label = document.getElementById('themeLabel');
    if (label) {
        label.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
    }
}


// ═══════════════════════════════════════════
// Post Actions Menu (three dots)
// ═══════════════════════════════════════════

function showPostMenu(postId, isOwner = false) {
    // Remove existing menu
    document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());

    const menu = document.createElement('div');
    menu.className = 'post-menu-popup';
    menu.innerHTML = `
        <div class="post-menu-overlay" onclick="this.parentElement.remove()"></div>
        <div class="post-menu-content">
            ${isOwner ? `
                <button onclick="editPost(${postId})" class="menu-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    Edit post
                </button>
                <button onclick="deletePost(${postId})" class="menu-item text-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"></path>
                    </svg>
                    Delete post
                </button>
            ` : `
                <button onclick="reportPost(${postId})" class="menu-item text-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                        <line x1="4" y1="22" x2="4" y2="15"></line>
                    </svg>
                    Report
                </button>
                <button onclick="blockUser(${postId})" class="menu-item text-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                    </svg>
                    Block user
                </button>
            `}
            <button onclick="sharePost(${postId})" class="menu-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
                Copy link
            </button>
            <button onclick="this.closest('.post-menu-popup').remove()" class="menu-item">Cancel</button>
        </div>
    `;
    document.body.appendChild(menu);
}

async function deletePost(postId) {
    document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());

    if (!confirm('Are you sure you want to delete this post? This cannot be undone.')) return;

    const result = await api('post-actions', { post_id: postId, action: 'delete' });
    if (result && result.success) {
        showToast('Post deleted');
        // Remove from DOM or redirect
        const card = document.querySelector(`[data-post-id="${postId}"]`);
        if (card) {
            card.style.transition = 'opacity 0.3s, transform 0.3s';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.9)';
            setTimeout(() => card.remove(), 300);
        } else {
            window.location.href = BASE_URL + '/';
        }
    }
}

function editPost(postId) {
    document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());

    const modal = document.createElement('div');
    modal.className = 'post-menu-popup';
    modal.innerHTML = `
        <div class="post-menu-overlay" onclick="this.parentElement.remove()"></div>
        <div class="edit-modal-content">
            <h3>Edit Post</h3>
            <textarea id="editCaption" rows="4" placeholder="Write a caption..."></textarea>
            <input type="text" id="editLocation" placeholder="Add location..." class="settings-input" style="margin-top:8px;">
            <div style="display:flex;gap:8px;margin-top:12px;">
                <button onclick="this.closest('.post-menu-popup').remove()" class="btn-secondary" style="flex:1;">Cancel</button>
                <button onclick="saveEdit(${postId})" class="btn-primary" style="flex:1;">Save</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    // Load current caption
    const captionEl = document.querySelector(`[data-post-id="${postId}"] .post-caption, .watch-caption p`);
    if (captionEl) {
        document.getElementById('editCaption').value = captionEl.textContent.trim();
    }
}

async function saveEdit(postId) {
    const caption = document.getElementById('editCaption').value;
    const location = document.getElementById('editLocation').value;

    const result = await api('post-actions', {
        post_id: postId,
        action: 'edit',
        caption: caption,
        location: location
    });

    if (result && result.success) {
        showToast('Post updated!');
        document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());
        location.reload ? window.location.reload() : null;
    }
}


// ═══════════════════════════════════════════
// Report Modal
// ═══════════════════════════════════════════

function reportPost(postId) {
    document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());

    const reasons = [
        { value: 'spam', label: "It's spam" },
        { value: 'inappropriate', label: 'Inappropriate content' },
        { value: 'harassment', label: 'Bullying or harassment' },
        { value: 'violence', label: 'Violence or dangerous' },
        { value: 'false_info', label: 'False information' },
        { value: 'other', label: 'Something else' },
    ];

    const modal = document.createElement('div');
    modal.className = 'post-menu-popup';
    modal.innerHTML = `
        <div class="post-menu-overlay" onclick="this.parentElement.remove()"></div>
        <div class="edit-modal-content">
            <h3>Report</h3>
            <p style="font-size:13px;color:var(--text-secondary);margin-bottom:12px;">Why are you reporting this?</p>
            <div class="report-reasons">
                ${reasons.map(r => `
                    <label class="report-reason">
                        <input type="radio" name="report_reason" value="${r.value}">
                        <span>${r.label}</span>
                    </label>
                `).join('')}
            </div>
            <div style="display:flex;gap:8px;margin-top:12px;">
                <button onclick="this.closest('.post-menu-popup').remove()" class="btn-secondary" style="flex:1;">Cancel</button>
                <button onclick="submitReport(${postId})" class="btn-primary" style="flex:1;">Submit</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

async function submitReport(postId) {
    const reason = document.querySelector('input[name="report_reason"]:checked')?.value;
    if (!reason) {
        showToast('Please select a reason', 'error');
        return;
    }

    const result = await api('report', { post_id: postId, reason: reason });
    if (result) {
        showToast('Report submitted. Thanks for letting us know.');
        document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());
    }
}

async function blockUser(postId) {
    document.querySelectorAll('.post-menu-popup').forEach(m => m.remove());

    if (!confirm('Block this user? They won\'t be able to see your profile or posts.')) return;

    // We'd need to get user_id from the post — simplified here
    const result = await api('block', { post_id: postId });
    if (result) {
        showToast(result.message);
    }
}


// ═══════════════════════════════════════════
// Caption Linkify (hashtags + mentions)
// ═══════════════════════════════════════════

function linkifyContent() {
    document.querySelectorAll('.post-caption, .watch-caption p, .search-caption').forEach(el => {
        if (el.dataset.linkified) return;
        el.dataset.linkified = 'true';

        el.innerHTML = el.innerHTML
            .replace(/#(\w+)/g, `<a href="${BASE_URL}/tag/$1" class="caption-link hashtag">#$1</a>`)
            .replace(/@(\w+)/g, `<a href="${BASE_URL}/@$1" class="caption-link mention">@$1</a>`);
    });
}


// ═══════════════════════════════════════════
// Suggested Users Widget
// ═══════════════════════════════════════════

async function loadSuggestedUsers() {
    const container = document.getElementById('suggestedUsers');
    if (!container) return;

    const result = await api('suggested?limit=5', {}, 'GET');
    if (!result || !result.users.length) {
        container.style.display = 'none';
        return;
    }

    container.innerHTML = `
        <div class="suggested-header">
            <span>Suggested for you</span>
            <a href="${BASE_URL}/explore">See All</a>
        </div>
        ${result.users.map(u => `
            <div class="suggested-item">
                <a href="${BASE_URL}/@${u.username}" class="suggested-user">
                    <img src="${u.avatar_url}" alt="" class="suggested-avatar">
                    <div class="suggested-info">
                        <span class="suggested-name">${u.username}${u.is_verified ? ' ✓' : ''}</span>
                        <span class="suggested-mutual">${u.mutual || 'Suggested for you'}</span>
                    </div>
                </a>
                <button class="btn-follow-sm" onclick="toggleFollow(${u.id}, this)">Follow</button>
            </div>
        `).join('')}
    `;
}

