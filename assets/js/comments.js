/**
 * NontonFilm — Comments JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    const section = document.getElementById('commentsSection');
    if (section) {
        loadComments(section.dataset.postId);
    }
});

async function loadComments(postId, page = 1) {
    const result = await api(`comment?post_id=${postId}&page=${page}`, {}, 'GET');
    if (!result) return;

    const list = document.getElementById('commentsList');

    result.comments.forEach(comment => {
        list.appendChild(createCommentElement(comment));
    });
}

function createCommentElement(comment) {
    const el = document.createElement('div');
    el.className = 'comment-item';
    el.dataset.commentId = comment.id;

    el.innerHTML = `
        <a href="${BASE_URL}/@${escapeHtmlComment(comment.username)}">
            <img src="${comment.avatar_url}" alt="" class="comment-avatar">
        </a>
        <div class="comment-body">
            <p class="comment-text">
                <a href="${BASE_URL}/@${escapeHtmlComment(comment.username)}" class="comment-username">${escapeHtmlComment(comment.username)}</a>
                ${escapeHtmlComment(comment.content)}
            </p>
            <div class="comment-meta">
                <span>${comment.time_ago || 'now'}</span>
                <button onclick="likeComment(${comment.id}, this)">${comment.like_count || 0} likes</button>
                <button onclick="replyToComment(${comment.id}, '${escapeHtmlComment(comment.username)}')">Reply</button>
            </div>
            ${comment.replies && comment.replies.length > 0 ? `
                <div class="comment-replies" style="margin-top:8px;padding-left:12px;">
                    ${comment.replies.map(r => `
                        <div class="comment-item" style="padding:6px 0;">
                            <a href="${BASE_URL}/@${escapeHtmlComment(r.username)}">
                                <img src="${r.avatar_url}" alt="" class="comment-avatar" style="width:28px;height:28px;">
                            </a>
                            <div class="comment-body">
                                <p class="comment-text">
                                    <a href="${BASE_URL}/@${escapeHtmlComment(r.username)}" class="comment-username">${escapeHtmlComment(r.username)}</a>
                                    ${escapeHtmlComment(r.content)}
                                </p>
                                <div class="comment-meta">
                                    <span>${r.time_ago || 'now'}</span>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            ` : ''}
        </div>
    `;

    return el;
}

async function submitComment(event, postId) {
    event.preventDefault();

    const input = document.getElementById('commentInput');
    const content = input.value.trim();
    if (!content) return;

    const parentId = input.dataset.replyTo || null;

    const result = await api('comment', {
        post_id: postId,
        content: content,
        parent_id: parentId
    });

    if (!result) return;

    // Add comment to list
    const list = document.getElementById('commentsList');
    const el = createCommentElement(result.comment);
    list.insertBefore(el, list.firstChild);

    // Clear input
    input.value = '';
    input.dataset.replyTo = '';
    input.placeholder = 'Add a comment...';

    // Update count
    const totalEl = document.querySelector('.comment-total');
    if (totalEl) {
        totalEl.textContent = result.total_count;
    }

    showToast('Comment posted!');
}

function replyToComment(commentId, username) {
    const input = document.getElementById('commentInput');
    input.dataset.replyTo = commentId;
    input.placeholder = `Reply to @${username}...`;
    input.focus();
}

async function likeComment(commentId, btn) {
    const result = await api('comment', {
        action: 'like',
        comment_id: commentId
    });

    if (result) {
        btn.textContent = result.count + ' likes';
    }
}

function escapeHtmlComment(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
