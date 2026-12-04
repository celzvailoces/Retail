<?php
if (!isset($predictionDashboard, $isAdmin) || !$isAdmin) {
    http_response_code(404);
    exit;
}

$forecast = $predictionDashboard['forecast'];
$metrics = $predictionDashboard['metrics'];
$trend = $predictionDashboard['trend'];
$live = $predictionDashboard['live'];
$nextMonth = $today->modify('first day of next month');
$monthly = array_filter($forecast, static fn(array $day): bool => str_starts_with($day['date'], $nextMonth->format('Y-m')));
$bestSeller = $metrics[0] ?? null;
$expiryItems = array_values(array_filter($metrics, static fn(array $item): bool => $item['expiry'] !== null));
usort($expiryItems, static fn(array $a, array $b): int => $a['expiry'] <=> $b['expiry']);
$lowMargin = array_filter($metrics, static fn(array $item): bool => $item['margin'] !== null && $item['margin'] < 0.10);
usort($lowMargin, static fn(array $a, array $b): int => $a['margin'] <=> $b['margin']);
$recommendations = [];
if ($trend !== null && abs($trend) >= 0.01) {
    $recommendations[] = 'Sales are ' . ($trend > 0 ? 'up ' : 'down ') . number_format(abs($trend) * 100, 0)
        . '% compared with the previous 28 days.';
}
$previousMonth = $today->modify('first day of last month');
$lastMonth = array_filter($predictionDashboard['history'], static fn(array $day): bool =>
    $day['revenue'] !== null && str_starts_with($day['date'], $previousMonth->format('Y-m')));
if ($monthly && count($lastMonth) === (int)$previousMonth->format('t')) {
    $previousRevenue = array_sum(array_column($lastMonth, 'revenue'));
    $nextRevenue = array_sum(array_column($monthly, 'sales'));
    if ($previousRevenue > 0 && abs($nextRevenue / $previousRevenue - 1) >= 0.05) {
        $recommendations[] = 'Expected sales in ' . $nextMonth->format('M') . ' are '
            . ($nextRevenue > $previousRevenue ? 'higher' : 'lower') . ' than actual sales in ' . $previousMonth->format('M') . '.';
    }
}
if ($expiryItems) {
    $first = $expiryItems[0];
    $recommendations[] = count($expiryItems) . ' stocked products have expiry alerts. ' .
        ($first['expiry'] < $todayKey ? 'Remove expired stock from sale, starting with ' : 'Check the earliest expiry first: ') .
        $first['name'] . ' (' . $first['expiry'] . ').';
}
foreach (array_slice(array_values(array_filter($metrics, static fn(array $item): bool =>
    $item['restock'] > 0 && $item['expiry'] === null)), 0, 3) as $item) {
    $days = $item['days_left'];
    $risk = $days === 0 ? ' is out of stock.' : ($days !== null && $days <= 7
        ? ' could run out in ' . $days . ' days.' : ' is below its restock target.');
    $recommendations[] = $item['name'] . $risk . ' Consider adding ' . $item['restock'] . ' units.';
}
foreach ($metrics as $item) {
    if ($item['rising'] && $item['expiry'] === null) {
        $recommendations[] = $item['name'] . ' sold more in the last 14 days than in the preceding 14 days. Review its stock before your next order.';
        break;
    }
}
if ($lowMargin) {
    $recommendations[] = 'Review pricing or purchase costs for ' . $lowMargin[0]['name'] . '. Its recent gross margin is '
        . number_format($lowMargin[0]['margin'] * 100, 1) . '%.';
}
?>
<div id="livePredictionSummary" class="prediction-stack">
    <section class="panel" aria-labelledby="prediction-summary-heading">
        <h2 id="prediction-summary-heading">Live store data</h2>
        <p class="muted"><?= e($today->format('M j, Y')) ?> · Updates every 30 seconds while this page is open.</p>
        <dl class="prediction-totals">
            <div><dt>Sales today</dt><dd><?= money($live['revenue']) ?></dd><small><?= number_format($live['transactions']) ?> transactions</small></div>
            <div><dt>Expenses today</dt><dd><?= money($live['expenses']) ?></dd></div>
            <div><dt>Units in stock</dt><dd><?= number_format(array_sum(array_column($metrics, 'stock'))) ?></dd></div>
            <div><dt>Products with expiry alerts</dt><dd><?= count($expiryItems) ?></dd></div>
        </dl>
        <p><a class="button button-quiet" href="#prediction-charts">View charts</a></p>
    </section>

    <section class="panel" aria-labelledby="prediction-result-heading">
        <h2 id="prediction-result-heading" tabindex="-1">Prediction summary</h2>
        <?php if (!$forecast): ?>
            <p><strong>Forecasts are waiting for sales history.</strong> Record actual sales on at least three separate days. Forecasts need seven completed days of history.</p>
            <a class="button button-quiet" href="index.php?page=sales">Go to Sales</a>
        <?php else: ?>
            <dl class="prediction-totals">
                <div><dt>Expected sales per day</dt><dd><?= money($forecast[0]['sales']) ?></dd></div>
                <div><dt>Expected sales next 7 days</dt><dd><?= money(array_sum(array_column(array_slice($forecast, 0, 7), 'sales'))) ?></dd></div>
                <div><dt>Expected sales in <?= e($nextMonth->format('M Y')) ?></dt><dd><?= money(array_sum(array_column($monthly, 'sales'))) ?></dd></div>
                <div><dt>Gross profit in <?= e($nextMonth->format('M Y')) ?></dt><dd><?= money(array_sum(array_column($monthly, 'gross'))) ?></dd></div>
                <div><dt>Net profit in <?= e($nextMonth->format('M Y')) ?></dt><dd><?= $forecast[0]['profit'] === null ? 'Expense history needed' : money(array_sum(array_column($monthly, 'profit'))) ?></dd></div>
            </dl>
            <p class="muted">Gross profit subtracts the cost of goods. Net profit also subtracts recorded expenses. Sales use a moving average and profit uses recent financial trends.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>AI Business Recommendations</h2>
        <?php if ($recommendations): ?>
            <ul class="prediction-recommendations"><?php foreach ($recommendations as $recommendation): ?><li><?= e($recommendation) ?></li><?php endforeach; ?></ul>
        <?php else: ?>
            <p>No stock or expiry alerts. Sales trends will appear when more history is available.</p>
        <?php endif; ?>
    </section>

    <section class="panel table-panel">
        <div class="table-toolbar"><div><h2>Product demand and stock</h2>
            <p class="muted">Next 7 days. Restock targets include 7 days of typical sales plus your minimum stock.</p>
            <?php if (!empty($bestSeller['units'])): ?><p>Best seller by units in the past 28 days: <strong><?= e($bestSeller['name']) ?> (<?= (int)$bestSeller['units'] ?>)</strong></p><?php endif; ?>
        </div></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Product</th><th>Sold in 28 days</th><th>Movement</th><th>Expected to sell</th><th>In stock</th><th>Days left</th><th>Restock</th><th>Gross margin</th></tr></thead>
            <tbody>
            <?php if (!$metrics): ?><tr><td colspan="8" class="empty-cell">Add products to see stock levels and demand.</td></tr><?php endif; ?>
            <?php foreach ($metrics as $item): ?>
                <tr>
                    <td><strong><?= e($item['name']) ?></strong><small class="cell-sub"><?= e($item['sku']) ?></small></td>
                    <td><?= (int)$item['units'] ?></td><td><?= e($item['movement']) ?></td>
                    <td><?= $item['ranges'][7]['demand'] === null ? '—' : e(number_format($item['ranges'][7]['demand'], 1)) ?></td>
                    <td><?= (int)$item['stock'] ?><?= $item['stock'] === 0 ? ' · Out of stock' : ($item['stock'] <= $item['minimum'] ? ' · Low' : '') ?></td>
                    <td><?= $item['days_left'] ?? '—' ?></td>
                    <td><?= $item['expiry'] ? 'Check expiry first' : ($item['restock'] > 0 ? 'Add ' . $item['restock'] . ' units' : ($item['stock'] === 0 ? 'Review stock' : 'Enough stock')) ?></td>
                    <td><?= $item['margin'] === null ? '—' : e(number_format(100 * $item['margin'], 1) . '%' . ($item['margin'] < 0.10 ? ' · Low' : '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="panel table-panel">
        <div class="table-toolbar"><div><h2>Expiry alerts</h2><p class="muted">Expired stock and stock expiring in the next 30 days, sorted earliest first. Potential loss is based on the purchase cost of stock still on hand.</p></div></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Product</th><th>Expiry date</th><th>In stock</th><th>Cost at risk</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (!$expiryItems): ?><tr><td colspan="5" class="empty-cell">No expiry alerts.</td></tr><?php endif; ?>
            <?php foreach ($expiryItems as $item): ?>
                <tr><td><?= e($item['name']) ?></td><td><?= e($item['expiry']) ?></td><td><?= (int)$item['stock'] ?></td>
                    <td><?= money($item['expiry_loss']) ?></td><td><?= $item['expiry'] < $todayKey ? 'Remove from sale' : 'Check and prioritize this stock' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>
<script type="application/json" id="predictionChartData"><?= json_encode([
    'today' => $todayKey, 'history' => $predictionDashboard['history'], 'forecast' => $forecast,
    'products' => $metrics, 'preview' => $predictionDashboard['preview'],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>

<?php if (!$liveForecast): ?>
<div id="prediction-charts" class="prediction-charts">
<?php
$charts = [
    'sales' => ['Sales prediction', ['daily' => 'Daily · 14 days', 'weekly' => 'Weekly · 8 weeks', 'monthly' => 'Monthly · 6 months'], 'weekly'],
    'profit' => ['Revenue and profit forecast', ['3' => '3 months', '6' => '6 months'], '3'],
    'demand' => ['Product demand prediction', ['7' => '7-day comparison', '14' => '14-day comparison', '30' => '30-day comparison'], '7'],
    'inventory' => ['Inventory prediction', ['7' => 'Next 7 days', '14' => 'Next 14 days', '30' => 'Next 30 days'], '7'],
    'performance' => ['Business performance', ['3' => '3 months', '6' => '6 months'], '6'],
];
foreach ($charts as $key => [$title, $ranges, $selected]):
?>
    <section class="panel prediction-chart" data-prediction-chart="<?= e($key) ?>">
        <div class="panel-heading"><h2><?= e($title) ?></h2>
            <label>Date range <select aria-label="<?= e($title . ' date range') ?>">
                <?php foreach ($ranges as $value => $label): ?><option value="<?= e($value) ?>" <?= (string)$value === $selected ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></label>
        </div>
        <p class="muted" data-chart-message hidden></p>
        <div class="prediction-canvas"><canvas role="img" aria-label="<?= e($title) ?>"></canvas></div>
    </section>
<?php endforeach; ?>
</div>
<?php endif; ?>
