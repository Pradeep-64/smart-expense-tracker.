<?php
/**
 * Reusable AI insight panel — render after chart/report sections.
 * @param array $insights from generateSectionInsights()
 * @param string $title Panel heading
 */
function renderInsightPanel(array $insights, string $title = 'Smart Insights', string $listId = ''): void
{
    if (empty($insights)) {
        return;
    }
    ?>
    <div class="insight-panel mt-3" data-animate="fade">
        <div class="insight-panel-header">
            <i class="bi bi-stars"></i>
            <span><?= sanitize($title) ?></span>
            <span class="badge bg-primary-subtle text-primary">AI Recommendations</span>
        </div>
        <div class="insight-list"<?= $listId ? ' id="' . sanitize($listId) . '"' : '' ?>>
            <?php foreach ($insights as $ins):
                $type = $ins['type'] ?? 'info';
                $icon = $ins['icon'] ?? 'bi-lightbulb';
            ?>
            <div class="insight-item insight-<?= sanitize($type) ?>">
                <i class="bi <?= sanitize($icon) ?>"></i>
                <span><?= sanitize($ins['message'] ?? '') ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}
