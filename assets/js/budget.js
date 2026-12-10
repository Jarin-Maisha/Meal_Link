/**
 * MealLink Budget Analytics & Calculator
 * Fetches live monthly budget summary and renders a Canvas bar chart
 * plus interactive budget preview calculations.
 */

document.addEventListener('DOMContentLoaded', () => {
    const budgetRoot = document.getElementById('budgetDashboardApp');
    if (!budgetRoot) {
        return;
    }

    const basePath = document.body.getAttribute('data-base-path') || '../';
    const canvas = document.getElementById('budgetChartCanvas');
    const monthSelector = document.getElementById('budgetMonthInput');
    const limitInput = document.getElementById('monthlyLimitInput');
    const previewRemainingEl = document.getElementById('budgetPreviewRemaining');

    const loadBudgetSummary = async () => {
        const monthVal = monthSelector ? monthSelector.value : '';
        const query = monthVal ? `?month=${encodeURIComponent(monthVal)}` : '';

        try {
            const resp = await fetch(`${basePath}backend/budget/get_budget_summary.php${query}`);
            if (!resp.ok) {
                return;
            }
            const data = await resp.json();
            if (canvas) {
                drawBudgetChart(canvas, data);
            }
            if (limitInput && previewRemainingEl) {
                const updatePreview = () => {
                    const customLimit = parseFloat(limitInput.value) || 0;
                    const spent = parseFloat(data.total_spent) || 0;
                    const rem = customLimit - spent;
                    previewRemainingEl.textContent = rem >= 0
                        ? `Projected remaining after current spend: $${rem.toFixed(2)}`
                        : `Projected over-budget amount: $${Math.abs(rem).toFixed(2)}`;
                };
                limitInput.addEventListener('input', updatePreview);
                updatePreview();
            }
        } catch (_err) {
            // Silent fallback; server-rendered KPI cards remain visible
        }
    };

    loadBudgetSummary();
});

function drawBudgetChart(canvas, data) {
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    const dpr = window.devicePixelRatio || 1;
    const width = canvas.clientWidth || 520;
    const height = 220;
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    ctx.scale(dpr, dpr);

    ctx.clearRect(0, 0, width, height);

    const bars = [
        { label: 'Monthly Limit', value: Number(data.monthly_limit) || 0, color: '#1b7a58' },
        { label: 'Meal Bookings', value: Number(data.bookings_spend) || 0, color: '#e07a32' },
        { label: 'Subscriptions', value: Number(data.subscriptions_spend) || 0, color: '#2563eb' },
        { label: 'Remaining', value: Math.max(0, Number(data.remaining) || 0), color: '#0d9488' },
    ];

    const maxVal = Math.max(10, ...bars.map((b) => b.value)) * 1.15;
    const chartLeft = 24;
    const chartBottom = height - 38;
    const chartHeight = height - 68;
    const slotWidth = (width - chartLeft * 2) / bars.length;
    const barWidth = Math.min(64, slotWidth * 0.56);

    ctx.strokeStyle = '#e2e8f0';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(chartLeft, chartBottom);
    ctx.lineTo(width - chartLeft, chartBottom);
    ctx.stroke();

    bars.forEach((bar, idx) => {
        const barHeight = (bar.value / maxVal) * chartHeight;
        const x = chartLeft + idx * slotWidth + (slotWidth - barWidth) / 2;
        const y = chartBottom - barHeight;

        ctx.fillStyle = bar.color;
        ctx.fillRect(x, y, barWidth, barHeight);

        ctx.fillStyle = '#1e293b';
        ctx.font = 'bold 12px Segoe UI, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(`$${bar.value.toFixed(0)}`, x + barWidth / 2, y - 8);

        ctx.fillStyle = '#64748b';
        ctx.font = '12px Segoe UI, sans-serif';
        ctx.fillText(bar.label, x + barWidth / 2, chartBottom + 20);
    });
}
