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
<script>
(function () {
    const root = document.documentElement;
    const canvas = document.getElementById('xmb-wave-bg');
    if (!canvas || !canvas.getContext) return;

    const ctx = canvas.getContext('2d');
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let width = 0;
    let height = 0;
    let dpr = 1;
    let phase = 0;

    const ribbons = [
        { yRatio: 0.28, amp: 46, freq: 0.0024, speed: 0.011, phaseOffset: 0.0, fillAlphaLight: 0.10, fillAlphaDark: 0.13, strokeAlphaLight: 0.42, strokeAlphaDark: 0.48, lineWidth: 2.0, color: 'teal' },
        { yRatio: 0.42, amp: 58, freq: 0.0019, speed: 0.0085, phaseOffset: 1.8, fillAlphaLight: 0.085, fillAlphaDark: 0.11, strokeAlphaLight: 0.36, strokeAlphaDark: 0.42, lineWidth: 1.75, color: 'pine' },
        { yRatio: 0.58, amp: 42, freq: 0.0028, speed: 0.013, phaseOffset: 3.4, fillAlphaLight: 0.08, fillAlphaDark: 0.11, strokeAlphaLight: 0.40, strokeAlphaDark: 0.46, lineWidth: 1.9, color: 'teal' },
        { yRatio: 0.72, amp: 52, freq: 0.0021, speed: 0.0095, phaseOffset: 5.1, fillAlphaLight: 0.07, fillAlphaDark: 0.095, strokeAlphaLight: 0.32, strokeAlphaDark: 0.38, lineWidth: 1.6, color: 'pine' }
    ];

    const strings = [
        { yRatio: 0.26, amp: 38, freq: 0.0031, speed: 0.014, phaseOffset: 0.9, strokeAlphaLight: 0.34, strokeAlphaDark: 0.40, lineWidth: 1.25, color: 'pine' },
        { yRatio: 0.48, amp: 48, freq: 0.0026, speed: 0.012, phaseOffset: 2.7, strokeAlphaLight: 0.36, strokeAlphaDark: 0.44, lineWidth: 1.35, color: 'teal' },
        { yRatio: 0.66, amp: 34, freq: 0.0034, speed: 0.015, phaseOffset: 4.3, strokeAlphaLight: 0.30, strokeAlphaDark: 0.38, lineWidth: 1.2, color: 'teal' }
    ];

    function isDarkMode() {
        return root.getAttribute('data-bs-theme') === 'dark';
    }

    function resizeCanvas() {
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function waveY(x, baseY, amp, freq, t, offset) {
        return (
            baseY +
            Math.sin(x * freq + t + offset) * amp +
            Math.sin(x * freq * 1.65 - t * 0.65 + offset * 1.3) * (amp * 0.42) +
            Math.cos(x * freq * 0.55 + t * 0.4) * (amp * 0.22)
        );
    }

    function getRgb(colorName, isDark) {
        if (colorName === 'teal') {
            return isDark ? '107, 216, 203' : '13, 148, 136';
        }
        return isDark ? '150, 213, 163' : '20, 83, 45';
    }

    function drawFrame(t) {
        const isDark = isDarkMode();
        ctx.clearRect(0, 0, width, height);
        const step = width > 768 ? 14 : 10;

        for (let i = 0; i < ribbons.length; i++) {
            const w = ribbons[i];
            const baseY = height * w.yRatio;
            const rgb = getRgb(w.color, isDark);
            const fillAlpha = isDark ? w.fillAlphaDark : w.fillAlphaLight;
            const strokeAlpha = isDark ? w.strokeAlphaDark : w.strokeAlphaLight;
            const localT = t * (w.speed / 0.011);

            ctx.beginPath();
            for (let x = 0; x <= width + step; x += step) {
                const y = waveY(x, baseY, w.amp, w.freq, localT, w.phaseOffset);
                if (x === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }

            ctx.strokeStyle = 'rgba(' + rgb + ', ' + strokeAlpha + ')';
            ctx.lineWidth = w.lineWidth;
            ctx.stroke();

            ctx.lineTo(width + step, height);
            ctx.lineTo(0, height);
            ctx.closePath();

            const grad = ctx.createLinearGradient(0, baseY - w.amp, 0, Math.min(height, baseY + w.amp + 220));
            grad.addColorStop(0, 'rgba(' + rgb + ', ' + fillAlpha + ')');
            grad.addColorStop(1, 'rgba(' + rgb + ', 0)');
            ctx.fillStyle = grad;
            ctx.fill();
        }

        for (let j = 0; j < strings.length; j++) {
            const s = strings[j];
            const baseY = height * s.yRatio;
            const rgb = getRgb(s.color, isDark);
            const strokeAlpha = isDark ? s.strokeAlphaDark : s.strokeAlphaLight;
            const localT = t * (s.speed / 0.011);

            ctx.beginPath();
            for (let x = 0; x <= width + step; x += step) {
                const y = waveY(x, baseY, s.amp, s.freq, localT, s.phaseOffset);
                if (x === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = 'rgba(' + rgb + ', ' + strokeAlpha + ')';
            ctx.lineWidth = s.lineWidth;
            ctx.stroke();
        }
    }

    function tick() {
        phase += 0.012;
        drawFrame(phase);
        window.requestAnimationFrame(tick);
    }

    resizeCanvas();
    window.addEventListener('resize', function () {
        resizeCanvas();
        if (prefersReducedMotion) drawFrame(phase);
    });

    if (prefersReducedMotion) {
        drawFrame(1.2);
    } else {
        tick();
    }
})();
</script>
</body>
</html>