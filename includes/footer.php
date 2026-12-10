</main>

<!-- Global Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="cngToastContainer" style="z-index: 1080;"></div>

<footer class="py-4 mt-auto" style="border-top: 1px solid var(--cng-outline-variant);">
    <div class="cng-container d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--cng-text-muted);">
        <span><strong>ShareCNG</strong> &copy; <?= date('Y') ?> — Metropolitan University Campus Commute Pool</span>
        <span class="font-mono">5 seats max &bull; Sylhet</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.showCngToast = function (message, isError = false) {
    const container = document.getElementById('cngToastContainer');
    if (!container || typeof bootstrap === 'undefined') {
        alert(message);
        return;
    }

    const toastEl = document.createElement('div');
    toastEl.className = 'toast border-0 shadow-sm';
    toastEl.style.borderRadius = '12px';
    toastEl.style.backgroundColor = isError ? 'var(--cng-error-container)' : 'var(--cng-primary)';
    toastEl.style.color = isError ? 'var(--cng-on-error-container)' : 'var(--cng-on-primary)';
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');
    toastEl.innerHTML = `
        <div class="d-flex align-items-center px-3 py-2 gap-2">
            <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">${isError ? 'error' : 'check_circle'}</span>
            <div class="toast-body p-0 fw-semibold small flex-grow-1"></div>
            <button type="button" class="btn-close ${isError ? '' : 'btn-close-white'} ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    toastEl.querySelector('.toast-body').textContent = message;
    container.appendChild(toastEl);

    const toast = new bootstrap.Toast(toastEl, { delay: 3200 });
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    toast.show();
};
</script>
</body>
</html>