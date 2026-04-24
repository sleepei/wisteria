// toast.js - global toast notification helper
// this must be loaded before other scripts that call showToast()

function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const icons = {
        success: '✓',
        error:   '✕',
        info:    '✦'
    };

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <span class="toast-icon">${icons[type] || '✦'}</span>
        <span class="toast-msg">${message}</span>
        <button class="toast-close" aria-label="close notification">✕</button>
    `;

    container.appendChild(toast);

    // close button
    toast.querySelector('.toast-close').addEventListener('click', () => removeToast(toast));

    // auto-remove after 3.5 seconds
    setTimeout(() => removeToast(toast), 3500);
}

function removeToast(toast) {
    if (!toast || toast.classList.contains('removing')) return;
    toast.classList.add('removing');
    setTimeout(() => toast.remove(), 250);
}
