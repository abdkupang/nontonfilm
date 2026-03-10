/**
 * NontonFilm — Chat JavaScript
 */

let chatPolling = null;

document.addEventListener('DOMContentLoaded', () => {
    const chatMessages = document.getElementById('chatMessages');
    if (!chatMessages) return;

    const partnerId = chatMessages.dataset.partner;
    if (partnerId) {
        loadMessages(partnerId);
        // Poll for new messages every 3 seconds
        chatPolling = setInterval(() => loadMessages(partnerId, true), 3000);
    }
});

async function loadMessages(partnerId, silent = false) {
    const result = await api(`chat?partner_id=${partnerId}`, {}, 'GET');
    if (!result) return;

    const container = document.getElementById('chatMessages');
    const wasAtBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 50;

    if (silent && container.children.length === result.messages.length) return;

    container.innerHTML = '';

    result.messages.forEach(msg => {
        const bubble = document.createElement('div');
        bubble.className = `message-bubble ${msg.is_own ? 'message-own' : 'message-other'}`;
        bubble.innerHTML = `
            <div>${escapeHtmlChat(msg.content)}</div>
            <span class="message-time">${msg.time_ago}</span>
        `;
        container.appendChild(bubble);
    });

    if (!silent || wasAtBottom) {
        container.scrollTop = container.scrollHeight;
    }
}

async function sendMessage(event) {
    event.preventDefault();

    const input = document.getElementById('messageInput');
    const content = input.value.trim();
    if (!content) return;

    const partnerId = document.getElementById('chatMessages').dataset.partner;

    // Optimistic add
    const container = document.getElementById('chatMessages');
    const bubble = document.createElement('div');
    bubble.className = 'message-bubble message-own';
    bubble.innerHTML = `
        <div>${escapeHtmlChat(content)}</div>
        <span class="message-time">now</span>
    `;
    container.appendChild(bubble);
    container.scrollTop = container.scrollHeight;

    input.value = '';

    const result = await api('chat', {
        receiver_id: parseInt(partnerId),
        content: content
    });

    if (!result) {
        bubble.style.opacity = '0.5';
    }
}

function escapeHtmlChat(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Cleanup on page leave
window.addEventListener('beforeunload', () => {
    if (chatPolling) clearInterval(chatPolling);
});
