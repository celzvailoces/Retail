(() => {
    const themeToggle = document.getElementById('themeToggle');
    const applyTheme = (darkMode) => {
        document.documentElement.classList.toggle('dark-mode', darkMode);
        if (!themeToggle) return;
        const icon = themeToggle.querySelector('i');
        icon.className = darkMode ? 'fi fi-rr-sun' : 'fi fi-rr-moon';
        const label = darkMode ? 'Enable light mode' : 'Enable dark mode';
        themeToggle.setAttribute('aria-label', label);
        themeToggle.title = label;
    };
    applyTheme(localStorage.getItem('smartbiz-theme') === 'dark');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const darkMode = !document.documentElement.classList.contains('dark-mode');
            localStorage.setItem('smartbiz-theme', darkMode ? 'dark' : 'light');
            applyTheme(darkMode);
        });
    }

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const sidebarToggle = document.getElementById('sidebarToggle');

    const closeSidebar = () => {
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
    };
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    });
    if (overlay) overlay.addEventListener('click', closeSidebar);

    const userMenuWrap = document.getElementById('userMenuWrap');
    const userMenuTrigger = document.getElementById('userMenuTrigger');
    if (userMenuWrap && userMenuTrigger) {
        userMenuTrigger.addEventListener('click', (event) => {
            event.preventDefault();
            userMenuWrap.classList.toggle('open');
        });
        document.addEventListener('click', (event) => {
            if (!userMenuWrap.contains(event.target)) {
                userMenuWrap.classList.remove('open');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                userMenuWrap.classList.remove('open');
            }
        });
    }

    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const dialog = document.getElementById(button.dataset.modalOpen);
            if (dialog) dialog.showModal();
        });
    });
    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => button.closest('dialog')?.close());
    });
    document.querySelectorAll('dialog.modal').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    });

    const productModal = document.getElementById('productModal');
    document.querySelectorAll('.edit-product').forEach((button) => {
        button.addEventListener('click', () => {
            const product = JSON.parse(button.dataset.product);
            document.getElementById('productModalTitle').textContent = 'Edit product';
            document.getElementById('productId').value = product.id;
            document.getElementById('productName').value = product.name;
            document.getElementById('productBrand').value = product.brand_name || '';
            document.getElementById('productSku').value = product.sku;
            document.getElementById('productCategory').value = product.category;
            document.getElementById('productSupplier').value = product.supplier_id || '';
            document.getElementById('productCost').value = product.cost_price;
            document.getElementById('productPrice').value = product.selling_price;
            document.getElementById('productStock').value = product.stock_quantity;
            document.getElementById('productReorder').value = product.reorder_level;
            document.getElementById('productExpiry').value = product.expiry_date || '';
            productModal.showModal();
        });
    });
    const resetPasswordModal = document.getElementById('resetPasswordModal');
    document.querySelectorAll('.reset-user').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('resetUserId').value = button.dataset.userId;
            document.getElementById('resetUserName').textContent = button.dataset.userName;
            resetPasswordModal.showModal();
        });
    });

    document.querySelectorAll('.manage-customer-account').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelector('#customerAccountModal form').reset();
            document.getElementById('portalCustomerId').value = button.dataset.customerId;
            document.getElementById('portalCustomerName').textContent = button.dataset.customerName;
            document.getElementById('portalCustomerEmail').value = button.dataset.customerEmail;
        });
    });

    const supplierDetailsModal = document.getElementById('supplierDetailsModal');
    document.querySelectorAll('.view-supplier').forEach((button) => {
        button.addEventListener('click', () => {
            const supplier = JSON.parse(button.dataset.supplier);
            document.getElementById('viewSupplierName').textContent = supplier.name;
            document.getElementById('viewSupplierContact').textContent = supplier.contact_person || '—';
            document.getElementById('viewSupplierPhone').textContent = supplier.phone || '—';
            document.getElementById('viewSupplierEmail').textContent = supplier.email || '—';
            document.getElementById('viewSupplierAddress').textContent = supplier.address || '—';
            document.getElementById('supplierAddressId').value = supplier.id;
            document.getElementById('supplierAddress').value = supplier.address || '';
            const logoWrap = document.getElementById('viewSupplierLogoWrap');
            if (logoWrap) {
                if (supplier.logo) {
                    logoWrap.innerHTML = `<img src="${supplier.logo}" alt="${supplier.name}" class="supplier-detail-logo">`;
                } else {
                    logoWrap.innerHTML = `<div class="supplier-detail-placeholder"><i class="fi fi-rr-truck-side"></i></div>`;
                }
            }
            const productsList = document.getElementById('viewSupplierProductsList');
            const countEl = document.getElementById('viewSupplierProductCount');
            if (productsList) {
                productsList.innerHTML = '';
                const prods = supplier.products || [];
                if (countEl) countEl.textContent = prods.length;
                if (!prods.length) {
                    productsList.innerHTML = '<tr><td colspan="5" class="empty-cell" style="padding:16px!important">No products supplied by this partner yet.</td></tr>';
                } else {
                    prods.forEach((p) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `<td><strong>${p.name}</strong></td><td>${p.sku}</td><td><span class="category-pill">${p.category}</span></td><td>${p.stock_quantity} in stock</td><td class="align-right">₱${Number(p.selling_price).toFixed(2)}</td>`;
                        productsList.appendChild(tr);
                    });
                }
            }
            if (supplierDetailsModal) supplierDetailsModal.showModal();
        });
    });

    if (productModal) productModal.addEventListener('close', () => {
        productModal.querySelector('form').reset();
        document.getElementById('productId').value = '';
        document.getElementById('productModalTitle').textContent = 'Add product';
        document.getElementById('productCategory').value = 'General';
        document.getElementById('productReorder').value = 5;
        const fileInput = document.getElementById('productImage');
        if (fileInput) fileInput.value = '';
    });

    document.querySelectorAll('.toast-close').forEach((button) => {
        button.addEventListener('click', () => button.closest('.toast').remove());
    });
    const toast = document.querySelector('.toast');
    if (toast) window.setTimeout(() => toast.remove(), 6000);

    const chart = document.getElementById('salesChart');
    const chartData = document.getElementById('chartData');
    if (chart && chartData) {
        const data = JSON.parse(chartData.textContent);
        const ctx = chart.getContext('2d');
        const drawChart = () => {
            const rect = chart.getBoundingClientRect();
            const scale = window.devicePixelRatio || 1;
            chart.width = rect.width * scale;
            chart.height = rect.height * scale;
            ctx.setTransform(scale, 0, 0, scale, 0, 0);
            const width = rect.width;
            const height = rect.height;
            const pad = { top: 12, right: 12, bottom: 12, left: 44 };
            const plotW = width - pad.left - pad.right;
            const plotH = height - pad.top - pad.bottom;
            const values = data.values.map(Number);
            const max = Math.max(...values, 100);
            const step = max / 4;
            ctx.clearRect(0, 0, width, height);
            ctx.font = '9px DM Sans, sans-serif';
            ctx.textAlign = 'right';
            for (let i = 0; i <= 4; i++) {
                const y = pad.top + (plotH * i / 4);
                const value = max - step * i;
                ctx.strokeStyle = '#edf1f4';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(pad.left, y);
                ctx.lineTo(width - pad.right, y);
                ctx.stroke();
                ctx.fillStyle = '#9aa6b2';
                ctx.fillText(value >= 1000 ? `₱${(value / 1000).toFixed(value % 1000 ? 1 : 0)}k` : `₱${Math.round(value)}`, pad.left - 8, y + 3);
            }
            const points = values.map((value, index) => ({
                x: pad.left + (values.length < 2 ? plotW / 2 : plotW * index / (values.length - 1)),
                y: pad.top + plotH - (value / max) * plotH,
            }));
            const gradient = ctx.createLinearGradient(0, pad.top, 0, height);
            gradient.addColorStop(0, 'rgba(36, 166, 112, .20)');
            gradient.addColorStop(1, 'rgba(36, 166, 112, 0)');
            ctx.beginPath();
            points.forEach((point, index) => index ? ctx.lineTo(point.x, point.y) : ctx.moveTo(point.x, point.y));
            ctx.lineTo(points[points.length - 1].x, height - pad.bottom);
            ctx.lineTo(points[0].x, height - pad.bottom);
            ctx.closePath();
            ctx.fillStyle = gradient;
            ctx.fill();
            ctx.beginPath();
            points.forEach((point, index) => index ? ctx.lineTo(point.x, point.y) : ctx.moveTo(point.x, point.y));
            ctx.strokeStyle = '#22a36c';
            ctx.lineWidth = 2.5;
            ctx.lineJoin = 'round';
            ctx.stroke();
            points.forEach((point) => {
                ctx.beginPath();
                ctx.arc(point.x, point.y, 3.2, 0, Math.PI * 2);
                ctx.fillStyle = '#fff';
                ctx.fill();
                ctx.strokeStyle = '#1e9b65';
                ctx.lineWidth = 2;
                ctx.stroke();
            });
        };
        drawChart();
        window.addEventListener('resize', drawChart);
        window.updateSmartbizChart = (nextData) => {
            data.labels = nextData.labels;
            data.values = nextData.values;
            document.querySelectorAll('.chart-labels span').forEach((label, index) => {
                label.textContent = data.labels[index] || '';
            });
            drawChart();
        };
    }

    const liveStatus = document.getElementById('liveStatus');
    const liveDot = document.getElementById('liveDot');
    const sidebarStockNotice = document.getElementById('sidebarStockNotice');
    const stockNotices = [sidebarStockNotice, document.getElementById('outOfStockNotice')].filter(Boolean);
    const updateStockNotices = (count) => {
        if (!Number.isInteger(count) || count < 0) return;
        stockNotices.forEach((notice) => {
            const countText = notice.querySelector('[data-live="out_of_stock_count"]');
            if (countText.textContent !== String(count)) countText.textContent = String(count);
            notice.hidden = count === 0;
        });
    };

    if (sidebarStockNotice && !(liveStatus && liveDot)) {
        let checkingStock = false;
        const refreshStockNotice = async () => {
            if (document.hidden || checkingStock) return;
            checkingStock = true;
            try {
                const response = await fetch('dashboard-data.php?stock_alert=1');
                if (response.ok) {
                    const data = await response.json();
                    updateStockNotices(data.out_of_stock_count);
                }
            } catch {
                // Keep the last known count and retry on the next refresh.
            } finally {
                checkingStock = false;
            }
        };
        window.setInterval(refreshStockNotice, 30000);
        document.addEventListener('visibilitychange', refreshStockNotice);
    }

    if (liveStatus && liveDot) {
        let refreshing = false;
        const currency = new Intl.NumberFormat('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
        const setStatus = (message, isError = false) => {
            liveStatus.textContent = message;
            liveDot.classList.toggle('offline', isError);
        };
        const setText = (selector, value) => {
            const element = document.querySelector(selector);
            if (element) element.textContent = value;
        };
        const formatMoney = (value) => `₱${currency.format(Number(value) || 0)}`;
        const createElement = (tag, className, text) => {
            const element = document.createElement(tag);
            if (className) element.className = className;
            element.textContent = text;
            return element;
        };
        const showEmpty = (container, icon, heading, detail) => {
            const empty = createElement('div', 'empty-inline', '');
            const iconWrap = createElement('span', '', '');
            const iconElement = createElement('i', icon, '');
            iconElement.setAttribute('aria-hidden', 'true');
            iconWrap.append(iconElement);
            empty.append(iconWrap);
            const copy = document.createElement('div');
            copy.append(createElement('strong', '', heading));
            copy.append(createElement('small', '', detail));
            empty.append(copy);
            container.append(empty);
        };
        const renderStock = (products) => {
            const container = document.getElementById('dashboardLowStock');
            if (!container) return;
            container.replaceChildren();
            if (!products.length) {
                showEmpty(container, 'fi fi-rr-check-circle', 'Stock looks healthy', 'No products need restocking.');
                return;
            }
            products.forEach((product) => {
                const row = createElement('div', 'alert-row', '');
                row.append(createElement('span', 'product-dot', product.name.slice(0, 1).toUpperCase()));
                const copy = createElement('span', 'alert-copy', '');
                copy.append(createElement('strong', '', product.name));
                copy.append(createElement('small', '', product.sku));
                row.append(copy);
                const stock = createElement('span', 'stock-badge', `${product.stock_quantity} left`);
                if (Number(product.stock_quantity) <= Number(product.reorder_level)) {
                    stock.classList.add('stock-low');
                }
                row.append(stock);
                container.append(row);
            });
        };
        const renderExpiry = (products) => {
            const container = document.getElementById('dashboardExpiring');
            if (!container) return;
            container.replaceChildren();
            setText('#expiringCount', `${products.length} products`);
            if (!products.length) {
                showEmpty(container, 'fi fi-rr-check-circle', 'Nothing expiring soon', 'No products expire within 30 days.');
                return;
            }
            products.forEach((product) => {
                const row = createElement('div', 'alert-row', '');
                const warning = createElement('span', 'product-dot expiry-dot', '');
                warning.append(createElement('i', 'fi fi-rr-exclamation', ''));
                row.append(warning);
                const copy = createElement('span', 'alert-copy', '');
                copy.append(createElement('strong', '', product.name));
                copy.append(createElement('small', '', `${product.stock_quantity} units on hand`));
                row.append(copy);
                row.append(createElement('span', 'expiry-date', product.expiry_label));
                container.append(row);
            });
        };
        const renderSales = (sales) => {
            const body = document.getElementById('dashboardRecentSales');
            if (!body) return;
            body.replaceChildren();
            if (!sales.length) {
                const row = document.createElement('tr');
                const cell = createElement('td', 'empty-cell', 'No sales recorded yet.');
                cell.colSpan = 4;
                row.append(cell);
                body.append(row);
                return;
            }
            sales.forEach((sale) => {
                const row = document.createElement('tr');
                const receipt = document.createElement('td');
                receipt.append(createElement('strong', 'receipt', sale.receipt_number));
                row.append(receipt);
                row.append(createElement('td', '', sale.customer_name));
                row.append(createElement('td', '', sale.date_label));
                const total = createElement('td', 'align-right', formatMoney(sale.total));
                row.append(total);
                body.append(row);
            });
        };
        const refreshDashboard = async () => {
            if (refreshing || document.hidden) return;
            refreshing = true;
            try {
                const response = await fetch('dashboard-data.php', {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    if (response.status === 401) {
                        throw new Error('Session expired. Sign in again to resume live updates.');
                    }
                    throw new Error('Live data is temporarily unavailable. Retrying shortly.');
                }
                const data = await response.json();
                setText('[data-live="revenue"]', formatMoney(data.metrics.revenue));
                const profit = document.querySelector('[data-live="profit"]');
                if (profit) {
                    profit.textContent = formatMoney(data.metrics.profit);
                    profit.classList.toggle('negative', Number(data.metrics.profit) < 0);
                }
                setText('[data-live="expenses"]', formatMoney(data.metrics.expenses));
                setText('[data-live="inventory"]', Number(data.metrics.inventory).toLocaleString('en-PH'));
                setText('[data-live="sales_count"]', Number(data.metrics.sales_count).toLocaleString('en-PH'));
                setText('[data-live="low_stock_count"]', Number(data.metrics.low_stock_count).toLocaleString('en-PH'));
                updateStockNotices(data.metrics.out_of_stock_count);
                renderStock(data.low_stock);
                renderExpiry(data.expiring);
                renderSales(data.latest_sales);
                const greetingSpan = document.getElementById('greetingTime');
                if (greetingSpan) {
                    const hour = new Date().getHours();
                    greetingSpan.textContent = hour < 12 ? 'morning' : (hour < 18 ? 'afternoon' : 'evening');
                }
                if (window.updateSmartbizChart) window.updateSmartbizChart(data.chart);
                const updatedTime = data.generated_at || (new Date()).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true }).toLowerCase();
                setStatus(`Live · updated ${updatedTime}`);
            } catch (error) {
                setStatus(error.message || 'Live data is temporarily unavailable. Retrying shortly.', true);
            } finally {
                refreshing = false;
            }
        };
        const updateGreeting = () => {
            const greetingSpan = document.getElementById('greetingTime');
            if (greetingSpan) {
                const hour = new Date().getHours();
                greetingSpan.textContent = hour < 12 ? 'morning' : (hour < 18 ? 'afternoon' : 'evening');
            }
        };
        updateGreeting();
        const refreshButton = document.getElementById('refreshDashboard');
        if (refreshButton) refreshButton.addEventListener('click', refreshDashboard);
        refreshDashboard();
        window.setInterval(refreshDashboard, 30000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshDashboard();
        });
    }
})();
