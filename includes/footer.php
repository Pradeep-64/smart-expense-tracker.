    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>const BASE_URL = '<?= BASE_URL ?>';</script>
    <script src="<?= BASE_URL ?>/assets/js/theme.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    <?php if (!empty($loadCharts)): ?>
    <script src="<?= BASE_URL ?>/assets/js/charts.js"></script>
    <?php endif; ?>
    <?php if (!empty($loadAdvancedAnalytics)): ?>
    <script src="<?= BASE_URL ?>/assets/js/advanced-charts.js"></script>
    <?php endif; ?>
</body>
</html>
