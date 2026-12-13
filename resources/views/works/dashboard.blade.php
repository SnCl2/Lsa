@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="mx-auto max-w-7xl">
    <!-- Page Header -->
    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Analytics Dashboard</h2>
            <p class="mt-1 text-sm text-slate-500">Overview of operational workflow and financial metrics.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Hub
        </a>
    </div>

    <!-- Top KPI Row -->
    <div class="mb-5 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <!-- Work Volume -->
        <div class="premium-card border-primary-left">
            <div class="flex items-center justify-between">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Work Volume</h6>
                <div class="icon-circle bg-primary-soft text-primary">
                    <i class="fas fa-briefcase"></i>
                </div>
            </div>
            <h3 class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($thisMonthCount) }}</h3>
            <p class="mt-1 text-sm {{ $volumeTrend >= 0 ? 'text-success' : 'text-danger' }}">
                <i class="fas {{ $volumeTrend >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }} mr-1"></i>
                <strong>{{ abs($volumeTrend) }}%</strong> from last month
            </p>
        </div>

        <!-- Financial Overview -->
        <div class="premium-card border-success-left">
            <div class="flex items-center justify-between">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Invoiced (This Mth)</h6>
                <div class="icon-circle bg-success-soft text-success">
                    <i class="fas fa-rupee-sign"></i>
                </div>
            </div>
            <h3 class="mt-3 text-3xl font-bold text-slate-900">₹{{ number_format($invoicedThisMonth, 2) }}</h3>
            <p class="mt-1 text-sm font-semibold text-warning">
                <i class="fas fa-exclamation-circle mr-1"></i> {{ $pendingPaymentCount }} works pending payment
            </p>
        </div>

        <!-- Operational Efficiency -->
        <div class="premium-card border-info-left">
            <div class="flex items-center justify-between">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Avg Turnaround</h6>
                <div class="icon-circle bg-info-soft text-info">
                    <i class="fas fa-stopwatch"></i>
                </div>
            </div>
            <h3 class="mt-3 text-3xl font-bold text-slate-900">{{ $avgTurnaroundHours }} <span class="text-base font-medium text-slate-500">hrs</span></h3>
            <p class="mt-1 text-sm text-slate-500">Avg time reporting & checking</p>
        </div>

        <!-- Pending Deliverables -->
        <div class="premium-card border-danger-left">
            <div class="flex items-center justify-between">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pending Deliveries</h6>
                <div class="icon-circle bg-danger-soft text-danger">
                    <i class="fas fa-truck-loading"></i>
                </div>
            </div>
            <h3 class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($pendingDeliverables) }}</h3>
            <p class="mt-1 text-sm text-slate-500">Requires final delivery/printing</p>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="premium-card lg:col-span-2">
            <div class="border-b border-slate-100 pb-2">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Work Inflow Trend (Last 6 Months)</h6>
            </div>
            <div class="p-4">
                <canvas id="inflowChart" height="100"></canvas>
            </div>
        </div>
        <div class="premium-card">
            <div class="border-b border-slate-100 pb-2">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Pipeline Status</h6>
            </div>
            <div class="flex items-center justify-center p-4">
                <canvas id="statusChart" height="220"></canvas>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="premium-card">
            <div class="border-b border-slate-100 pb-2">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Top 5 Bank Branches Requesting Work</h6>
            </div>
            <div class="p-4">
                <canvas id="branchesChart" height="140"></canvas>
            </div>
        </div>
        <div class="premium-card">
            <div class="border-b border-slate-100 pb-2">
                <h6 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Properties Evaluated by Type</h6>
            </div>
            <div class="flex items-center justify-center p-4">
                <canvas id="propertyChart" height="160"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // SaaS palette (deep blue primary · emerald accent)
    const BLUE = '#1e40af', GREEN = '#10b981';

    function renderEmptyChartState(canvasEl, iconClass, message) {
        if (!canvasEl || !canvasEl.parentElement) return;
        canvasEl.style.display = 'none';
        const empty = document.createElement('div');
        empty.className = 'flex flex-col items-center justify-center py-8 text-center text-slate-400';
        empty.innerHTML = `<i class="fas ${iconClass} mb-2 text-2xl opacity-50"></i><p class="text-sm font-medium text-slate-500 mb-0">${message}</p>`;
        canvasEl.parentElement.appendChild(empty);
    }

    // 1. Inflow Line Chart
    const inflowCtx = document.getElementById('inflowChart').getContext('2d');
    let gradient = inflowCtx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(37, 99, 235, 0.35)');
    gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

    new Chart(inflowCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($months) !!},
            datasets: [{
                label: 'Works Assigned',
                data: {!! json_encode($inflowData) !!},
                borderColor: BLUE,
                backgroundColor: gradient,
                borderWidth: 3,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: BLUE,
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#e2e8f0' } },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Status Doughnut Chart
    const statusCanvas = document.getElementById('statusChart');
    const statusDataRaw = {!! json_encode($statusDistribution) !!};
    if (!statusDataRaw || Object.keys(statusDataRaw).length === 0) {
        renderEmptyChartState(statusCanvas, 'fa-chart-pie', 'No pipeline status data available yet.');
    } else {
        const statusCtx = statusCanvas.getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusDataRaw),
                datasets: [{
                    data: Object.values(statusDataRaw),
                    backgroundColor: [
                        '#1e40af', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#6366f1', '#f97316'
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                cutout: '75%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } }
                }
            }
        });
    }

    // 3. Top Branches Bar Chart
    const branchCanvas = document.getElementById('branchesChart');
    const branchDataRaw = {!! json_encode($topBranches) !!};
    if (!branchDataRaw || Object.keys(branchDataRaw).length === 0) {
        renderEmptyChartState(branchCanvas, 'fa-university', 'No bank branch requests recorded yet.');
    } else {
        const branchCtx = branchCanvas.getContext('2d');
        new Chart(branchCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(branchDataRaw),
                datasets: [{
                    label: 'Works Requested',
                    data: Object.values(branchDataRaw),
                    backgroundColor: GREEN,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#e2e8f0' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 4. Property Types Pie Chart
    const propertyCanvas = document.getElementById('propertyChart');
    const propertyDataRaw = {!! json_encode($propertyTypes) !!};
    if (!propertyDataRaw || Object.keys(propertyDataRaw).length === 0) {
        renderEmptyChartState(propertyCanvas, 'fa-building', 'No property evaluations recorded yet.');
    } else {
        const propertyCtx = propertyCanvas.getContext('2d');
        new Chart(propertyCtx, {
            type: 'pie',
            data: {
                labels: Object.keys(propertyDataRaw),
                datasets: [{
                    data: Object.values(propertyDataRaw),
                    backgroundColor: [
                        '#10b981', '#f59e0b', '#1e40af', '#6366f1', '#06b6d4'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, usePointStyle: true } }
                }
            }
        });
    }
});
</script>
@endsection
