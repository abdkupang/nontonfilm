/**
 * NontonFilm — Stories JavaScript
 */

let currentUserIndex = 0;
let currentStoryIndex = 0;
let storyTimer = null;
const STORY_DURATION = 5000; // 5 seconds per story

document.addEventListener('DOMContentLoaded', () => {
    if (typeof STORIES_DATA === 'undefined' || !STORIES_DATA.length) return;

    renderStory();

    document.getElementById('storyPrev').addEventListener('click', prevStory);
    document.getElementById('storyNext').addEventListener('click', nextStory);

    // Keyboard
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') prevStory();
        else if (e.key === 'ArrowRight') nextStory();
        else if (e.key === 'Escape') location.href = BASE_URL + '/';
    });
});

function renderStory() {
    clearInterval(storyTimer);

    const userData = STORIES_DATA[currentUserIndex];
    if (!userData) return;

    const story = userData.stories[currentStoryIndex];
    const screen = document.getElementById('storyScreen');

    // Progress bars
    const progressHtml = userData.stories.map((_, i) => {
        let cls = i < currentStoryIndex ? 'completed' : '';
        return `<div class="story-progress ${cls}"><div class="story-progress-fill" ${i === currentStoryIndex ? 'id="activeProgress"' : ''}></div></div>`;
    }).join('');

    screen.innerHTML = `
        <div class="story-progress-container">${progressHtml}</div>
        <div class="story-user-info">
            <img src="${userData.user.avatar}" alt="">
            <span class="s-username">${userData.user.username}</span>
            <span class="s-time">${story.time_ago}</span>
        </div>
        <div class="story-content" ${story.bg_color ? `style="background:${story.bg_color}"` : ''}>
            ${story.type === 'video'
            ? `<video src="${story.file_url}" autoplay playsinline muted></video>`
            : `<img src="${story.file_url}" alt="">`
        }
            ${story.text_overlay ? `<div style="position:absolute;bottom:80px;left:20px;right:20px;color:#fff;font-size:18px;font-weight:600;text-align:center;text-shadow:0 2px 8px rgba(0,0,0,0.5);">${story.text_overlay}</div>` : ''}
        </div>
        <div class="story-touch-left" onclick="prevStory()"></div>
        <div class="story-touch-right" onclick="nextStory()"></div>
    `;

    // Track view
    api(`story?action=view&story_id=${story.id}`, {}, 'GET');

    // Animate progress
    const progressFill = document.getElementById('activeProgress');
    if (progressFill) {
        let startTime = Date.now();
        storyTimer = setInterval(() => {
            const elapsed = Date.now() - startTime;
            const pct = Math.min((elapsed / STORY_DURATION) * 100, 100);
            progressFill.style.width = pct + '%';

            if (pct >= 100) {
                nextStory();
            }
        }, 50);
    }
}

function nextStory() {
    const userData = STORIES_DATA[currentUserIndex];
    if (currentStoryIndex < userData.stories.length - 1) {
        currentStoryIndex++;
    } else if (currentUserIndex < STORIES_DATA.length - 1) {
        currentUserIndex++;
        currentStoryIndex = 0;
    } else {
        location.href = BASE_URL + '/';
        return;
    }
    renderStory();
}

function prevStory() {
    if (currentStoryIndex > 0) {
        currentStoryIndex--;
    } else if (currentUserIndex > 0) {
        currentUserIndex--;
        currentStoryIndex = STORIES_DATA[currentUserIndex].stories.length - 1;
    }
    renderStory();
}
