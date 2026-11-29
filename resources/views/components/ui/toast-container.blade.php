<div class="toast-container position-fixed bottom-0 end-0 p-3" id="saasToastContainer" style="z-index: 1090;">
    @foreach (['success' => 'text-bg-success', 'error' => 'text-bg-danger', 'warning' => 'text-bg-warning', 'info' => 'text-bg-primary'] as $key => $bgClass)
        @if (session($key))
            <div class="toast align-items-center {{ $bgClass }} border-0 show mb-2" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" data-bs-delay="5000">
                <div class="d-flex">
                    <div class="toast-body">{{ session($key) }}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        @endif
    @endforeach
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('#saasToastContainer .toast').forEach((el) => {
        if (window.bootstrap) {
            new window.bootstrap.Toast(el).show();
        }
    });
});

window.addEventListener('toast', (event) => {
    const container = document.getElementById('saasToastContainer');
    if (!container || !window.bootstrap) return;

    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    const type = detail?.type || 'info';
    const message = detail?.message || '';
    const map = {
        success: 'text-bg-success',
        danger: 'text-bg-danger',
        error: 'text-bg-danger',
        warning: 'text-bg-warning',
        info: 'text-bg-primary'
    };

    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center ${map[type] || 'text-bg-primary'} border-0 mb-2`;
    toastEl.setAttribute('role', 'alert');
    toastEl.innerHTML = `<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
    toastEl.querySelector('.toast-body').textContent = message;
    container.appendChild(toastEl);
    new window.bootstrap.Toast(toastEl, { delay: 4500 }).show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
});
</script>
