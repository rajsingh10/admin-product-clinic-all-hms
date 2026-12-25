@extends('layout.app')

@section('title', 'WhatsApp Analytics')

@section('content')
<style>
    .wa-analytics-wrapper {
        padding: 20px 24px 36px;
        background-color: #f8fafc;
        min-height: calc(100vh - 70px);
    }

    .wa-page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 22px;
    }

    .wa-page-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 22px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }

    .wa-page-title i {
        color: #3b82f6;
        font-size: 22px;
    }

    .wa-page-subtitle {
        font-size: 13.5px;
        color: #64748b;
        margin: 4px 0 0;
    }

    .wa-inbox-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border-radius: 8px;
        border: 1px solid #22c55e;
        background-color: #ffffff;
        color: #16a34a;
        font-size: 13.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .wa-inbox-btn:hover {
        background-color: #f0fdf4;
        color: #15803d;
    }

    /* Stat Cards */
    .wa-stat-card {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 20px 22px;
        border-radius: 12px;
        border: 1px solid rgba(15, 23, 42, 0.04);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        height: 100%;
    }

    .wa-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        flex-shrink: 0;
    }

    .wa-stat-value {
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }

    .wa-stat-label {
        font-size: 13px;
        color: #64748b;
        margin-top: 3px;
        font-weight: 500;
    }

    /* Card Color Variants */
    .wa-card-blue { background-color: #f3f7ff; }
    .wa-card-blue .wa-stat-icon { background-color: #e0ebff; color: #3b82f6; }

    .wa-card-green { background-color: #edfbf3; }
    .wa-card-green .wa-stat-icon { background-color: #d1fae5; color: #16a34a; }

    .wa-card-yellow { background-color: #fef9e7; }
    .wa-card-yellow .wa-stat-icon { background-color: #fef0c7; color: #eab308; }

    .wa-card-cyan { background-color: #ebf9fa; }
    .wa-card-cyan .wa-stat-icon { background-color: #cffafe; color: #06b6d4; }

    .wa-card-red { background-color: #fef0f0; }
    .wa-card-red .wa-stat-icon { background-color: #fee2e2; color: #ef4444; }

    /* Panel Cards */
    .wa-panel-card {
        background-color: #ffffff;
        border-radius: 12px;
        border: 1px solid #eef2f6;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        padding: 20px 22px;
        height: 100%;
    }

    .wa-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .wa-panel-title {
        font-size: 15.5px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }

    .wa-range-group {
        display: inline-flex;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        overflow: hidden;
        background-color: #ffffff;
    }

    .wa-range-btn {
        border: none;
        background: transparent;
        padding: 5px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .wa-range-btn + .wa-range-btn {
        border-left: 1px solid #e2e8f0;
    }

    .wa-range-btn.active {
        background-color: #4b5563;
        color: #ffffff;
    }

    .wa-chart-box {
        position: relative;
        height: 290px;
        width: 100%;
    }

    .wa-doughnut-box {
        position: relative;
        height: 270px;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Stage Progress */
    .wa-stage-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 13.5px;
        color: #334155;
        margin-bottom: 8px;
        margin-top: 14px;
    }

    .wa-stage-count {
        font-weight: 700;
        color: #0f172a;
    }

    .wa-progress-track {
        width: 100%;
        height: 7px;
        background-color: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }

    .wa-progress-fill {
        height: 100%;
        background-color: #2563eb;
        border-radius: 999px;
    }

    .wa-empty-state {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 72px;
        color: #64748b;
        font-size: 13.5px;
    }
</style>

<div class="wa-analytics-wrapper">
    <!-- Page Header -->
    <div class="wa-page-header">
        <div>
            <h4 class="wa-page-title">
                <i class="fas fa-chart-bar"></i>
                WhatsApp Analytics
            </h4>
            <p class="wa-page-subtitle">Overview of your WhatsApp CRM performance</p>
        </div>
        <a href="javascript:void(0);" class="wa-inbox-btn">
            <i class="fab fa-whatsapp"></i>
            Inbox
        </a>
    </div>

    <!-- KPI Cards Row 1 & 2 -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-blue">
                <div class="wa-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ number_format($stats['total_leads']) }}</div>
                    <div class="wa-stat-label">Total Leads</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-green">
                <div class="wa-stat-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ number_format($stats['new_leads_today']) }}</div>
                    <div class="wa-stat-label">New Today</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-yellow">
                <div class="wa-stat-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ number_format($stats['converted_leads']) }}</div>
                    <div class="wa-stat-label">Converted</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-cyan">
                <div class="wa-stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ $stats['conversion_rate'] }}%</div>
                    <div class="wa-stat-label">Conversion Rate</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-green">
                <div class="wa-stat-icon">
                    <i class="far fa-comment-dots"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ number_format($stats['open_conversations']) }}</div>
                    <div class="wa-stat-label">Open Chats</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-red">
                <div class="wa-stat-icon">
                    <i class="far fa-envelope"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ number_format($stats['unread_messages']) }}</div>
                    <div class="wa-stat-label">Unread</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="wa-stat-card wa-card-blue">
                <div class="wa-stat-icon">
                    <i class="far fa-comment-alt"></i>
                </div>
                <div>
                    <div class="wa-stat-value">{{ number_format($stats['messages_today']) }}</div>
                    <div class="wa-stat-label">Messages Today</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="wa-panel-card">
                <div class="wa-panel-header">
                    <h5 class="wa-panel-title" id="waActivityTitle">Message Activity (Last 7 Days)</h5>
                    <div class="wa-range-group">
                        <button type="button" class="wa-range-btn active" data-range="7d">7D</button>
                        <button type="button" class="wa-range-btn" data-range="30d">30D</button>
                        <button type="button" class="wa-range-btn" data-range="leads">Leads</button>
                    </div>
                </div>
                <div class="wa-chart-box">
                    <canvas id="waActivityChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="wa-panel-card">
                <div class="wa-panel-header">
                    <h5 class="wa-panel-title">Leads by Source</h5>
                </div>
                <div class="wa-doughnut-box">
                    <canvas id="waSourceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="wa-panel-card">
                <h5 class="wa-panel-title">Leads by Stage</h5>
                @php $maxStage = collect($leadsByStage)->max('total') ?: 1; @endphp
                @forelse($leadsByStage as $item)
                <div class="mb-2">
                    <div class="wa-stage-row">
                        <span>{{ $item['stage'] }}</span>
                        <span class="wa-stage-count">{{ number_format($item['total']) }}</span>
                    </div>
                    <div class="wa-progress-track">
                        <div class="wa-progress-fill" style="width: {{ ($item['total'] / $maxStage) * 100 }}%;"></div>
                    </div>
                </div>
                @empty
                <div class="wa-empty-state">
                    No stage data available
                </div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wa-panel-card">
                <h5 class="wa-panel-title">Top Agents by Conversations</h5>
                @php $maxAgent = collect($topAgents)->max('total') ?: 1; @endphp
                @forelse($topAgents as $agent)
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                        style="width:36px;height:36px;font-size:14px;flex-shrink:0;">
                        {{ strtoupper(substr($agent['agent'], 0, 1)) }}
                    </div>
                    <div class="flex-grow-1">
                        <div class="wa-stage-row">
                            <span>{{ $agent['agent'] }}</span>
                            <span class="wa-stage-count">{{ number_format($agent['total']) }}</span>
                        </div>
                        <div class="wa-progress-track">
                            <div class="wa-progress-fill" style="width: {{ ($agent['total'] / $maxAgent) * 100 }}%; background-color: #16a34a;"></div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="wa-empty-state">
                    No agent data available
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Message Activity Line Chart
    const activityCtx = document.getElementById('waActivityChart').getContext('2d');
    const activityChart = new Chart(activityCtx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [
                {
                    label: 'Incoming',
                    data: [0, 0, 0, 0, 0, 0, 0],
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.08)',
                    borderWidth: 2,
                    tension: 0.35,
                    pointRadius: 3
                },
                {
                    label: 'Outgoing',
                    data: [0, 0, 0, 0, 0, 0, 0],
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.08)',
                    borderWidth: 2,
                    tension: 0.35,
                    pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 28,
                        boxHeight: 10,
                        usePointStyle: false,
                        color: '#475569',
                        font: { size: 12 }
                    }
                }
            },
            scales: {
                y: {
                    min: 0,
                    max: 1,
                    ticks: {
                        stepSize: 1,
                        color: '#64748b'
                    },
                    grid: {
                        color: '#f1f5f9'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#64748b'
                    }
                }
            }
        }
    });

    // Range button toggle (dynamic AJAX)
    const rangeButtons = document.querySelectorAll('.wa-range-btn');
    const activityTitle = document.getElementById('waActivityTitle');

    function fetchChartData(type, period) {
        fetch(`{{ route('whatsapp.analytics.chart_data') }}?type=${encodeURIComponent(type)}&period=${encodeURIComponent(period)}`)
            .then(res => res.json())
            .then(res => {
                const rows = res.data || [];
                const labels = rows.map(r => r.date);

                if (type === 'leads') {
                    activityChart.data.labels = labels;
                    activityChart.data.datasets[0].label = 'Total Leads';
                    activityChart.data.datasets[0].data = rows.map(r => Number(r.total || 0));
                    activityChart.data.datasets[1].label = 'Converted';
                    activityChart.data.datasets[1].data = rows.map(r => Number(r.converted || 0));
                } else {
                    activityChart.data.labels = labels;
                    activityChart.data.datasets[0].label = 'Incoming';
                    activityChart.data.datasets[0].data = rows.map(r => Number(r.incoming || 0));
                    activityChart.data.datasets[1].label = 'Outgoing';
                    activityChart.data.datasets[1].data = rows.map(r => Number(r.outgoing || 0));
                }
                activityChart.update();
            })
            .catch(err => console.error('Failed to load chart data:', err));
    }

    rangeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            rangeButtons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            const range = btn.getAttribute('data-range');
            if (range === '7d') {
                activityTitle.textContent = 'Message Activity (Last 7 Days)';
                fetchChartData('messages', '7days');
            } else if (range === '30d') {
                activityTitle.textContent = 'Message Activity (Last 30 Days)';
                fetchChartData('messages', '30days');
            } else {
                activityTitle.textContent = 'Leads Activity (Last 7 Days)';
                fetchChartData('leads', '7days');
            }
        });
    });

    // Initial dynamic load
    fetchChartData('messages', '7days');

    // 2. Leads by Source Doughnut Chart
    const leadsBySourceData = @json($leadsBySource);
    const sourceLabels = leadsBySourceData.length ? leadsBySourceData.map(item => item.source) : ['No Data'];
    const sourceValues = leadsBySourceData.length ? leadsBySourceData.map(item => item.total) : [0];
    const sourceColors = ['#2563eb', '#16a34a', '#d97706', '#0284c7', '#dc2626', '#7c3aed', '#0d9488', '#db2777'];

    const sourceCtx = document.getElementById('waSourceChart').getContext('2d');
    new Chart(sourceCtx, {
        type: 'doughnut',
        data: {
            labels: sourceLabels,
            datasets: [{
                data: sourceValues,
                backgroundColor: sourceLabels.map((_, idx) => sourceColors[idx % sourceColors.length]),
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '52%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 24,
                        boxHeight: 10,
                        color: '#475569',
                        padding: 16,
                        font: { size: 12 }
                    }
                }
            }
        }
    });
});
</script>
@endsection
