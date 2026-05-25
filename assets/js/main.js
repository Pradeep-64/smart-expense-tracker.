function animateKpiCards() {
    document.querySelectorAll('[data-count]').forEach(el => {
        const target = parseFloat(el.dataset.count) || 0;
        const prefix = el.dataset.prefix || '';
        const suffix = el.dataset.suffix || '';
        const duration = 800;
        const start = performance.now();
        function step(now) {
            const p = Math.min((now - start) / duration, 1);
            const val = target * p;
            el.textContent = prefix + (el.dataset.decimal === '1'
                ? val.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : Math.floor(val).toLocaleString('en-IN')) + suffix;
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    });
}
window.animateKpiCards = animateKpiCards;

document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('show'));
    }

    animateKpiCards();

    // Auto-dismiss alerts
    setTimeout(() => {
        document.querySelectorAll('.alert-dismissible').forEach(a => {
            bootstrap.Alert.getOrCreateInstance(a)?.close();
        });
    }, 5000);
});
