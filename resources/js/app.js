import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

document.addEventListener('alpine:init', () => {
    if (window.Alpine && typeof window.Alpine.plugin === 'function') {
        window.Alpine.plugin(collapse);
    }
});

if (!window.Livewire) {
    Alpine.plugin(collapse);
    window.Alpine = Alpine;
    Alpine.start();
}

window.toast = function (message, tone = 'success') {
    window.dispatchEvent(new CustomEvent('toast', {
        detail: { message, type: tone }
    }));
};

window.$copy = async function (text) {
    try {
        await navigator.clipboard.writeText(text);
        window.toast('Copied to clipboard', 'success');
    } catch {
        window.toast('Unable to copy to clipboard', 'danger');
    }
};

window.portalApi = async function (url, method = 'POST', body = null) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const response = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: body ? JSON.stringify(body) : null,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        window.toast(data.message || 'Request failed', 'danger');
        throw new Error(data.message || 'Request failed');
    }

    return data;
};
