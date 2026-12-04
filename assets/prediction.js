(() => {
    const status = document.getElementById('forecastStatus');
    const source = document.getElementById('predictionChartData');
    if (!status || !source) return;

    let data = JSON.parse(source.textContent);
    const currency = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
    const number = new Intl.NumberFormat('en-PH', { maximumFractionDigits: 1 });
    const dayLabel = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', timeZone: 'UTC' });
    const monthLabel = new Intl.DateTimeFormat('en-PH', { month: 'short', year: 'numeric', timeZone: 'UTC' });
    const colors = { blue: '#3689eb', green: '#24976b', red: '#d76b57', purple: '#8b65c5', grey: '#8296ac' };
    const views = Array.from(document.querySelectorAll('[data-prediction-chart]'), panel => ({
        panel, key: panel.dataset.predictionChart, filter: panel.querySelector('select'), chart: null,
    }));

    const asDate = date => new Date(date + 'T00:00:00Z');
    const keyFor = (date, period) => {
        if (period === 'monthly') return date.slice(0, 7) + '-01';
        if (period === 'daily') return date;
        const monday = asDate(date);
        monday.setUTCDate(monday.getUTCDate() - (monday.getUTCDay() + 6) % 7);
        return monday.toISOString().slice(0, 10);
    };
    const groups = (rows, period) => {
        const buckets = new Map();
        for (const row of rows) {
            const key = keyFor(row.date, period);
            if (!buckets.has(key)) buckets.set(key, { key, amounts: {} });
            const amounts = buckets.get(key).amounts;
            for (const [field, value] of Object.entries(row)) {
                if (field !== 'date' && value !== null) amounts[field] = (amounts[field] ?? 0) + value;
            }
        }
        return Array.from(buckets.values());
    };
    const series = (label, values, color, type = 'line', forecast = false) => ({
        label, data: values, type, borderColor: color, backgroundColor: color,
        borderDash: forecast ? [7, 5] : [], borderWidth: type === 'line' ? 2 : 0,
        pointRadius: type === 'line' ? 2 : 0, pointHoverRadius: 5,
    });

    const timeChart = (kind, range) => {
        const period = kind === 'sales' ? range : 'monthly';
        const [pastCount, futureCount] = kind === 'sales'
            ? { daily: [14, 14], weekly: [8, 5], monthly: [6, 4] }[period]
            : [Number(range), 4];
        const preview = !data.history.length && data.preview?.length > 0 && kind !== 'performance';
        const actual = groups(preview ? data.preview : data.history, period).slice(-pastCount);
        const hasToday = data.history.at(-1)?.date === data.today;
        const projectedRows = hasToday && period !== 'daily'
            ? data.forecast.filter(row => row.date > data.today) : data.forecast;
        const projected = groups(projectedRows, period).slice(0, futureCount);
        const formatDate = period === 'monthly' ? monthLabel : dayLabel;
        const format = ({ key }) => formatDate.format(asDate(key));
        const splitPeriod = actual.length && projected.length && actual.at(-1).key === projected[0].key;
        const labels = [
            ...actual.map((value, index) => format(value) + (splitPeriod && index === actual.length - 1 ? ' to date' : '')),
            ...projected.map((value, index) => format(value) + (splitPeriod && index === 0 ? (period === 'daily' ? ' forecast' : ' remaining') : '')),
        ];
        const past = field => [...actual.map(bucket => bucket.amounts[field] ?? null), ...projected.map(() => null)];
        const future = field => [...actual.map(() => null), ...projected.map(bucket => bucket.amounts[field] ?? null)];
        let datasets;
        if (kind === 'sales') {
            datasets = [
                series(preview ? 'Sample sales' : 'Historical sales', past('revenue'), colors.blue),
                series('Predicted sales', future('sales'), colors.green, 'line', true),
            ];
        } else if (kind === 'profit') {
            datasets = [
                series(preview ? 'Sample revenue' : 'Actual revenue', past('revenue'), colors.blue),
                series(preview ? 'Sample expenses' : 'Actual expenses', past('expenses'), colors.red),
                preview ? series('Sample net profit', past('profit'), colors.purple)
                    : series('Predicted net profit', future('profit'), colors.green, 'line', true),
            ];
        } else {
            datasets = [
                series('Actual revenue', past('revenue'), colors.blue, 'bar'),
                series('Actual expenses', past('expenses'), colors.red, 'bar'),
                series('Actual profit', past('profit'), colors.purple),
                series('Forecast revenue', future('revenue'), '#56b5da', 'bar'),
                series('Forecast expenses', future('expenses'), '#bb8a50', 'bar'),
                series('Forecast net profit', future('profit'), colors.green, 'line', true),
            ];
        }
        const message = preview ? 'Sample preview. Switches to your store data as soon as you record a sale or expense.'
            : !actual.length && !projected.length
            ? (kind === 'sales' ? 'New sales will appear here as they are recorded.' : 'Recorded sales and expenses will appear here.')
            : kind !== 'sales' && projected.length && data.forecast[0].profit === null ? 'Record expenses to see predicted net profit.' : '';
        return { labels, datasets, formatter: currency, message, axis: 'y' };
    };

    const productChart = (kind, range) => {
        const demand = kind === 'demand';
        const products = [...data.products].sort((a, b) => demand
            ? (b.ranges[range].demand ?? -1) - (a.ranges[range].demand ?? -1) || b.ranges[range].sold - a.ranges[range].sold
            : ((b.ranges[range].required ?? b.minimum) - b.stock) - ((a.ranges[range].required ?? a.minimum) - a.stock)
        ).slice(0, 10);
        const expected = products.map(product => product.ranges[range].demand);
        const requirements = products.map(product => product.ranges[range].required);
        const datasets = demand
            ? [
                series('Units sold through today', products.map(product => product.ranges[range].sold), colors.blue, 'bar'),
                series('Expected units sold', expected, expected.map((value, index) => value > 0 && index < 3 ? colors.green : colors.grey), 'bar'),
            ]
            : [
                series('Current stock', products.map(product => product.stock), colors.blue, 'bar'),
                series('Stock target', products.map((product, index) => requirements[index] ?? product.minimum),
                    products.map((product, index) => (requirements[index] ?? product.minimum) > product.stock ? colors.red : colors.grey), 'bar'),
            ];
        const hasForecast = (demand ? expected : requirements).some(value => value !== null);
        const message = demand
            ? (hasForecast ? 'Green bars highlight the highest expected demand.' : 'Shows units sold in the selected period, including today.')
            : (hasForecast ? 'Red bars flag stock below target.' : 'Stock targets use your saved minimums until sales history is available.');
        return { labels: products.map(product => product.name + ' · ' + product.sku), datasets, formatter: number, message, axis: 'x' };
    };

    const render = view => {
        const { panel, key, filter } = view;
        const note = panel.querySelector('[data-chart-message]');
        if (!window.Chart) {
            note.hidden = false;
            note.textContent = 'Charts could not load. The dashboard tables are still available.';
            return;
        }
        const model = ['demand', 'inventory'].includes(key) ? productChart(key, filter.value) : timeChart(key, filter.value);
        const chartArea = panel.querySelector('.prediction-canvas');
        const hasValues = model.datasets.some(dataset => dataset.data.some(value => value !== null));
        chartArea.hidden = !hasValues && !['sales', 'profit'].includes(key);
        note.hidden = !model.message;
        note.textContent = model.message;
        if (view.chart) {
            // Preserve legend choices made by the user while the data updates.
            const visibility = view.chart.data.datasets.map((_, index) => view.chart.isDatasetVisible(index));
            view.chart.data = { labels: model.labels, datasets: model.datasets };
            visibility.forEach((visible, index) => view.chart.setDatasetVisibility(index, visible));
            view.chart.update('none');
            return;
        }
        const isDark = document.documentElement.classList.contains('dark-mode');
        view.chart = new window.Chart(panel.querySelector('canvas'), {
            type: model.axis === 'x' ? 'bar' : 'line',
            data: { labels: model.labels, datasets: model.datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: isDark ? '#cbd9e7' : '#4b5e72',
                indexAxis: model.axis === 'x' ? 'y' : 'x',
                interaction: { mode: 'index', axis: model.axis === 'x' ? 'y' : 'x', intersect: false },
                plugins: {
                    legend: { display: true, position: 'bottom' },
                    tooltip: { callbacks: { label: item =>
                        item.dataset.label + ': ' + model.formatter.format(item.parsed[model.axis]) } },
                },
                scales: {
                    [model.axis]: { beginAtZero: true,
                        title: { display: true, text: model.axis === 'x' ? 'Units' : 'Philippine peso (₱)' },
                        ticks: { callback: value => model.formatter.format(value) } },
                    [model.axis === 'x' ? 'y' : 'x']: {
                        title: { display: true, text: model.axis === 'x' ? 'Product' : 'Period' },
                        ticks: { maxRotation: 30 },
                    },
                },
            },
        });
    };

    views.forEach(view => {
        view.filter.addEventListener('change', () => render(view));
        render(view);
    });
    document.getElementById('themeToggle')?.addEventListener('click', () => {
        for (const view of views) {
            view.chart?.destroy();
            view.chart = null;
            render(view);
        }
    });

    const runButton = document.getElementById('runPrediction');
    let pending = null;
    let expired = false;
    const loadPrediction = async () => {
        try {
            const response = await fetch('index.php?page=planning&live=1', {
                cache: 'no-store', credentials: 'same-origin', signal: AbortSignal.timeout(15000),
            });
            if (response.status === 401 || response.status === 403) {
                expired = true;
                status.textContent = 'Sign in as an administrator to resume updates.';
                return false;
            }
            if (!response.ok) throw new Error('Forecast unavailable');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const summary = html.getElementById('livePredictionSummary');
            const nextSource = html.getElementById('predictionChartData');
            if (!summary || !nextSource) throw new Error('Forecast response incomplete');
            if (nextSource.textContent !== source.textContent) {
                data = JSON.parse(nextSource.textContent);
                source.textContent = nextSource.textContent;
                views.forEach(render);
            }
            const current = document.getElementById('livePredictionSummary');
            if (current.innerHTML !== summary.innerHTML) current.replaceWith(summary);
            status.textContent = 'Last checked at ' + new Date().toLocaleTimeString();
            return true;
        } catch {
            status.textContent = 'Forecast update unavailable. Retrying shortly.';
            return false;
        }
    };
    const refresh = () => {
        if (expired) return Promise.resolve(false);
        if (!pending) pending = loadPrediction().finally(() => { pending = null; });
        return pending;
    };
    runButton?.addEventListener('click', async () => {
        runButton.disabled = true;
        runButton.textContent = 'Running prediction…';
        status.textContent = 'Getting the latest store data…';
        try {
            if (await refresh()) {
                status.textContent = 'Prediction summary updated.';
                document.getElementById('prediction-result-heading')?.focus();
            }
        } finally {
            runButton.textContent = 'Run prediction';
            runButton.disabled = expired;
        }
    });
    const refreshWhenVisible = () => {
        if (!document.hidden) refresh();
    };
    window.setInterval(refreshWhenVisible, 30000);
    document.addEventListener('visibilitychange', refreshWhenVisible);
})();
