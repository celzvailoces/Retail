<?php
declare(strict_types=1);

function prediction_trend_rate(array $values): float
{
    $recent = array_slice($values, -28);
    $average = array_sum($recent) / count($recent);
    if (count($values) < 56) {
        return $average;
    }
    $previous = array_sum(array_slice($values, -56, 28)) / 28;
    return $average + max(-$average, min($average, ($average - $previous) / 2));
}

function planning_forecasts(PDO $pdo, array $products, DateTimeImmutable $today): array
{
    $month = $today->modify('first day of this month');
    $start = $month->modify('-6 months')->format('Y-m-d');
    $todayKey = $today->format('Y-m-d');
    $recentStart = $today->modify('-28 days')->format('Y-m-d');
    $sample = '^SB-[0-9]{4}-[0-9]{3}$';
    $query = $pdo->prepare('SELECT DATE(created_at) day_key, COUNT(*) transactions, SUM(total) revenue, SUM(cost_total) costs
        FROM sales WHERE created_at >= ? AND created_at < ? AND receipt_number NOT REGEXP ? GROUP BY DATE(created_at)');
    $query->execute([$start, $todayKey, $sample]);
    $sales = array_column($query->fetchAll(), null, 'day_key');

    $query = $pdo->prepare('SELECT expense_date, SUM(amount) amount FROM expenses
        WHERE expense_date >= ? AND expense_date < ? AND (notes IS NULL OR notes <> ?) GROUP BY expense_date');
    $query->execute([$start, $todayKey, 'Sample report data; not an actual business expense.']);
    $expenses = $query->fetchAll(PDO::FETCH_KEY_PAIR);
    $query = $pdo->prepare('SELECT COUNT(*) transactions, COALESCE(SUM(total), 0) revenue, COALESCE(SUM(cost_total), 0) costs
        FROM sales WHERE created_at >= ? AND created_at < ? AND receipt_number NOT REGEXP ?');
    $query->execute([$todayKey, $today->modify('+1 day')->format('Y-m-d'), $sample]);
    $currentSales = $query->fetch();
    $query = $pdo->prepare('SELECT COUNT(*) records, COALESCE(SUM(amount), 0) total
        FROM expenses WHERE expense_date = ? AND (notes IS NULL OR notes <> ?)');
    $query->execute([$todayKey, 'Sample report data; not an actual business expense.']);
    $currentExpenses = $query->fetch();
    $live = [
        'transactions' => (int)$currentSales['transactions'],
        'expense_records' => (int)$currentExpenses['records'],
        'revenue' => (float)$currentSales['revenue'],
        'expenses' => (float)$currentExpenses['total'],
        'profit' => (float)$currentSales['revenue'] - (float)$currentSales['costs'] - (float)$currentExpenses['total'],
    ];
    $firstSale = $sales ? min(array_keys($sales)) : $todayKey;
    $firstRecord = $expenses ? min($firstSale, min(array_keys($expenses))) : $firstSale;

    $history = [];
    $salesHistory = [];
    $transactions = 0;
    for ($date = new DateTimeImmutable($firstRecord); $date < $today; $date = $date->modify('+1 day')) {
        $day = $date->format('Y-m-d');
        $revenue = (float)($sales[$day]['revenue'] ?? 0);
        $cost = (float)($sales[$day]['costs'] ?? 0);
        $expense = (float)($expenses[$day] ?? 0);
        $history[] = ['date' => $day, 'revenue' => $day >= $firstSale ? $revenue : null,
            'expenses' => $expense, 'profit' => $day >= $firstSale ? $revenue - $cost - $expense : null];
        if ($day >= $firstSale) {
            $salesHistory[] = ['revenue' => $revenue, 'costs' => $cost];
        }
        $transactions += (int)($sales[$day]['transactions'] ?? 0);
    }

    $forecast = [];
    $trend = null;
    $revenues = array_column($salesHistory, 'revenue');
    $recent = array_slice($revenues, -28);
    $activeDays = count(array_filter($sales, static fn(array $row): bool => $row['day_key'] >= $recentStart));
    if (count($revenues) >= 7 && $activeDays >= 3) {
        $salesRate = array_sum($recent) / count($recent);
        $trendRevenue = prediction_trend_rate($revenues);
        $costRate = prediction_trend_rate(array_column($salesHistory, 'costs'));
        $expenseRate = $expenses ? prediction_trend_rate(array_column($history, 'expenses')) : null;
        $gross = $trendRevenue - $costRate;
        $profit = $expenseRate === null ? null : $gross - $expenseRate;
        $end = $month->modify('+4 months');
        for ($date = $today; $date < $end; $date = $date->modify('+1 day')) {
            $forecast[] = [
                'date' => $date->format('Y-m-d'), 'sales' => $salesRate, 'revenue' => $trendRevenue,
                'expenses' => $expenseRate, 'gross' => $gross, 'profit' => $profit,
            ];
        }
        if (count($revenues) >= 56) {
            $previous = array_sum(array_slice($revenues, -56, 28));
            $trend = $previous > 0 ? (array_sum($recent) - $previous) / $previous : null;
        }
    }

    $query = $pdo->prepare('SELECT si.product_id, DATE(s.created_at) day_key, SUM(si.quantity) units,
            SUM(si.line_total) revenue, SUM(si.quantity * si.unit_cost) costs
        FROM sales s JOIN sale_items si ON si.sale_id = s.id
        WHERE s.created_at >= ? AND s.created_at < ? AND s.receipt_number NOT REGEXP ?
        GROUP BY si.product_id, DATE(s.created_at)');
    $query->execute([$today->modify('-30 days')->format('Y-m-d'), $today->modify('+1 day')->format('Y-m-d'), $sample]);
    $productSales = [];
    foreach ($query as $row) {
        $productSales[$row['product_id']][$row['day_key']] = $row;
    }

    $metrics = [];
    $expiryCutoff = $today->modify('+30 days')->format('Y-m-d');
    $recentHalfStart = $today->modify('-14 days')->format('Y-m-d');
    foreach ($products as $product) {
        $recordedDays = $productSales[$product['id']] ?? [];
        $days = array_filter($recordedDays, static fn(array $row): bool =>
            $row['day_key'] >= $recentStart && $row['day_key'] < $todayKey);
        $stock = (int)$product['stock_quantity'];
        $minimum = (int)$product['reorder_level'];
        $units = array_sum(array_column($days, 'units'));
        $revenue = array_sum(array_column($days, 'revenue'));
        $windowStart = max($recentStart, $firstSale, substr($product['created_at'], 0, 10));
        $window = (int)(new DateTimeImmutable($windowStart))->diff($today)->format('%r%a');
        $eligibleDays = array_filter($days, static fn(array $row): bool => $row['day_key'] >= $windowStart);
        $daily = $window >= 7 && $activeDays >= 3 ? array_sum(array_column($eligibleDays, 'units')) / $window : null;
        $weighted = 0;
        $weights = 0;
        for ($i = 0; $i < $window; $i++) {
            $day = $today->modify('-' . ($window - $i) . ' days')->format('Y-m-d');
            $weighted += ($days[$day]['units'] ?? 0) * ($i + 1);
            $weights += $i + 1;
        }
        $demand = $daily === null ? null : $weighted / $weights;
        $recentUnits = array_sum(array_column(array_filter($days, static fn(array $row): bool =>
            $row['day_key'] >= $recentHalfStart), 'units'));
        $priorUnits = $units - $recentUnits;
        $ranges = [];
        foreach ([7, 14, 30] as $horizon) {
            $cutoff = $today->modify('-' . ($horizon - 1) . ' days')->format('Y-m-d');
            $actual = array_filter($recordedDays, static fn(array $row): bool => $row['day_key'] >= $cutoff);
            $ranges[$horizon] = [
                'sold' => (int)array_sum(array_column($actual, 'units')),
                'demand' => $demand === null ? null : round($demand * $horizon, 1),
                'required' => $daily === null ? null : $minimum + (int)ceil($daily * $horizon),
            ];
        }
        $required = $ranges[7]['required'] ?? $minimum;
        $expiry = $product['expiry_date'];
        $expiring = $stock > 0 && $expiry && $expiry <= $expiryCutoff;
        $metrics[] = [
            'name' => $product['name'], 'sku' => $product['sku'], 'stock' => $stock, 'minimum' => $minimum,
            'units' => $units, 'ranges' => $ranges, 'restock' => max(0, $required - $stock),
            'movement' => $daily === null ? 'Limited history' : ($daily == 0 ? 'No recent sales' :
                ($daily >= 1 ? 'Fast-moving' : ($daily < 0.25 ? 'Slow-moving' : 'Steady'))),
            'rising' => $window === 28 && $recentUnits > $priorUnits,
            'days_left' => $stock === 0 ? 0 : ($daily > 0 ? (int)ceil($stock / $daily) : null),
            'margin' => $revenue > 0 ? ($revenue - array_sum(array_column($days, 'costs'))) / $revenue : null,
            'expiry' => $expiring ? $expiry : null, 'expiry_loss' => $expiring ? $stock * (float)$product['cost_price'] : 0,
        ];
    }

    usort($metrics, static fn(array $a, array $b): int => $b['units'] <=> $a['units']);
    if ($live['transactions'] > 0 || $live['expense_records'] > 0) {
        $history[] = ['date' => $todayKey, 'revenue' => $live['revenue'], 'expenses' => $live['expenses'], 'profit' => $live['profit']];
    }

    $preview = [];
    if (!$history) {
        $end = $today->modify('+1 day')->format('Y-m-d');
        $query = $pdo->prepare('SELECT DATE(created_at) day_key, SUM(total) revenue, SUM(cost_total) costs
            FROM sales WHERE created_at >= ? AND created_at < ? AND receipt_number REGEXP ? GROUP BY DATE(created_at)');
        $query->execute([$start, $end, $sample]);
        $sampleSales = array_column($query->fetchAll(), null, 'day_key');
        if ($sampleSales) {
            $query = $pdo->prepare('SELECT expense_date, SUM(amount) FROM expenses
                WHERE expense_date >= ? AND expense_date < ? AND notes = ? GROUP BY expense_date');
            $query->execute([$start, $end, 'Sample report data; not an actual business expense.']);
            $sampleExpenses = $query->fetchAll(PDO::FETCH_KEY_PAIR);
            for ($date = new DateTimeImmutable(min(array_keys($sampleSales))); $date <= $today; $date = $date->modify('+1 day')) {
                $day = $date->format('Y-m-d');
                $revenue = (float)($sampleSales[$day]['revenue'] ?? 0);
                $expense = (float)($sampleExpenses[$day] ?? 0);
                $preview[] = ['date' => $day, 'revenue' => $revenue, 'expenses' => $expense,
                    'profit' => $revenue - (float)($sampleSales[$day]['costs'] ?? 0) - $expense];
            }
        }
    }
    return compact('history', 'forecast', 'transactions', 'trend', 'metrics', 'live', 'preview');
}
