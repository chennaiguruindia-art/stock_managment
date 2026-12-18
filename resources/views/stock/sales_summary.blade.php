@extends('layouts.app')

@section('page-title', 'Sales Summary')
@section('page-subtitle', 'Overall performance and month-by-month sales breakdown at a glance.')

@section('content')
    <style>
        .sh-switch {
            display: inline-flex;
            background: #eef2f7;
            padding: 4px;
            border-radius: 10px;
            border: 1px solid #dfe4ee;
            gap: 4px;
        }
        .sh-switch a {
            text-decoration: none;
            font-size: .84rem;
            font-weight: 600;
            padding: .45rem 1rem;
            border-radius: 7px;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            transition: all .15s ease;
        }
        .sh-switch a:hover { color: #0e1726; }
        .sh-switch a.active {
            background: #1554d1;
            color: #fff;
            box-shadow: 0 2px 6px rgba(21, 84, 209, .28);
        }

        .gst-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: .75rem;
            padding: .3rem .7rem;
            border-radius: 8px;
            background: #eef2ff;
            color: #3730a3;
            font-weight: 600;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        .section-eyebrow {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .12em;
            font-weight: 700;
            color: #1554d1;
            margin-bottom: .2rem;
        }
        .section-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: #0e1726;
            margin: 0;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .section-sub {
            font-size: .8rem;
            color: #64748b;
            margin-top: .15rem;
        }

        /* Overall KPI Cards */
        .ov-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.1rem 1.2rem;
            position: relative;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
        }
        .ov-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: var(--tone, #1554d1);
        }
        .ov-card .ov-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: .5rem;
        }
        .ov-card .ov-label {
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
            color: #64748b;
        }
        .ov-card .ov-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--tone-soft, #e7eefe);
            color: var(--tone, #1554d1);
            font-size: .95rem;
        }
        .ov-card .ov-value {
            font-size: 1.65rem;
            font-weight: 800;
            color: #0e1726;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }
        .ov-card .ov-sub {
            font-size: .74rem;
            color: #64748b;
            margin-top: .35rem;
            font-variant-numeric: tabular-nums;
        }
        .ov-orders  { --tone: #1554d1; --tone-soft: #e7eefe; }
        .ov-revenue { --tone: #0f9d58; --tone-soft: #e4f7ec; }
        .ov-items   { --tone: #d97706; --tone-soft: #fdf1e2; }
        .ov-avg     { --tone: #7c3aed; --tone-soft: #f0eafe; }

        /* GST Strip */
        .gst-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .75rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: .9rem 1.1rem;
        }
        @media (max-width: 768px) {
            .gst-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .gst-strip-item .k {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: #64748b;
            font-weight: 700;
        }
        .gst-strip-item .v {
            font-size: 1.05rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            margin-top: .15rem;
        }

        /* Month-wise Cards */
        .m-card {
            background: #fff;
            border: 1px solid #dfe4ee;
            border-radius: 14px;
            padding: 1.2rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 6px rgba(15, 23, 42, .04);
            transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        }
        .m-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, .08);
            border-color: #bfd0f5;
        }
        .m-card-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: .5rem;
            margin-bottom: .75rem;
        }
        .m-card-month {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0e1726;
        }
        .m-share-badge {
            font-size: .7rem;
            font-weight: 700;
            padding: .22rem .55rem;
            border-radius: 999px;
            background: #e7eefe;
            color: #1554d1;
            white-space: nowrap;
        }
        .m-share-bar {
            height: 5px;
            background: #eef2f7;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 1rem;
        }
        .m-share-bar > span {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #1554d1, #3b82f6);
            border-radius: 999px;
        }
        .m-hero {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: .75rem .9rem;
            margin-bottom: .85rem;
        }
        .m-hero-label {
            font-size: .66rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
            color: #64748b;
        }
        .m-hero-val {
            font-size: 1.45rem;
            font-weight: 800;
            color: #0f9d58;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
            margin-top: .1rem;
        }
        .m-hero-sub {
            font-size: .72rem;
            color: #64748b;
            margin-top: .2rem;
            font-variant-numeric: tabular-nums;
        }
        .m-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .6rem;
            margin-bottom: .85rem;
        }
        .m-stat-box {
            background: #fff;
            border: 1px solid #eef2f7;
            border-radius: 8px;
            padding: .55rem .7rem;
        }
        .m-stat-box .k {
            font-size: .66rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #64748b;
            font-weight: 700;
        }
        .m-stat-box .v {
            font-size: .95rem;
            font-weight: 700;
            color: #0e1726;
            font-variant-numeric: tabular-nums;
            margin-top: .1rem;
        }
        .m-gst-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: .55rem .75rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .5rem;
            font-size: .76rem;
            font-variant-numeric: tabular-nums;
        }
        .m-card-foot {
            margin-top: auto;
            display: flex;
            gap: .5rem;
        }
    </style>

    @include('layouts.alerts')

    {{-- Top Navigation & Export Bar --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff; border: 1px solid #dfe4ee !important;">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="sh-switch">
                        <a href="{{ route('sales_summary', ['gst_rate' => $gstRate]) }}" class="active">
                            <i class="bi bi-bar-chart-line"></i> Sales Summary
                        </a>
                        <a href="{{ route('sales_history', ['gst_rate' => $gstRate]) }}">
                            <i class="bi bi-clock-history"></i> Order History
                        </a>
                    </div>

                    <span class="gst-pill">
                        <i class="bi bi-shield-check"></i> GST: {{ $gstRate }}% Inclusive
                    </span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('sales_history_export_gst', ['month' => 'all', 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1 shadow-sm px-3" style="font-weight: 600;">
                        <i class="bi bi-file-earmark-excel"></i> Export Overall GST (Excel)
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION 1: OVERALL SALES --}}
    <div class="panel mb-4">
        <div class="section-head">
            <div>
                <div class="section-eyebrow">Section 1 &middot; Overall Performance</div>
                <h2 class="section-title">
                    <i class="bi bi-trophy text-primary"></i> Overall Sales (All Months)
                </h2>
                <div class="section-sub">
                    Total combined sales across {{ count($monthlySummaries) }} {{ count($monthlySummaries) === 1 ? 'month' : 'months' }}
                </div>
            </div>
            <a href="{{ route('sales_history', ['month' => 'all', 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-outline-primary px-3" style="font-weight: 600;">
                View All {{ $overallOrders }} Orders <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-3 col-sm-6">
                <div class="ov-card ov-orders">
                    <div class="ov-top">
                        <span class="ov-label">Total Orders</span>
                        <span class="ov-icon"><i class="bi bi-receipt"></i></span>
                    </div>
                    <div class="ov-value">{{ $overallOrders }}</div>
                    <div class="ov-sub">Across {{ count($monthlySummaries) }} {{ count($monthlySummaries) === 1 ? 'month' : 'months' }}</div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="ov-card ov-revenue">
                    <div class="ov-top">
                        <span class="ov-label">Net Sales (Revenue)</span>
                        <span class="ov-icon"><i class="bi bi-currency-rupee"></i></span>
                    </div>
                    <div class="ov-value">₹{{ number_format($overallRevenue, 2) }}</div>
                    <div class="ov-sub">
                        Gross ₹{{ number_format($overallGross, 2) }}
                        @if ($overallReturned > 0)
                            &middot; <span class="text-danger fw-bold">− ₹{{ number_format($overallReturned, 2) }} ret.</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="ov-card ov-items">
                    <div class="ov-top">
                        <span class="ov-label">Items Sold</span>
                        <span class="ov-icon"><i class="bi bi-box-seam"></i></span>
                    </div>
                    <div class="ov-value">{{ $overallItems }}</div>
                    <div class="ov-sub">
                        @if ($overallReturnedItems > 0)
                            <span style="text-decoration:line-through;">{{ $overallItems + $overallReturnedItems }} gross</span>
                            &middot; <span class="text-danger fw-bold">{{ $overallReturnedItems }} returned</span>
                        @else
                            Net units delivered
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="ov-card ov-avg">
                    <div class="ov-top">
                        <span class="ov-label">Avg Order Value</span>
                        <span class="ov-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    </div>
                    <div class="ov-value">₹{{ number_format($overallAvgOrder, 2) }}</div>
                    <div class="ov-sub">Average net bill amount</div>
                </div>
            </div>
        </div>

        <div class="gst-strip">
            <div class="gst-strip-item">
                <div class="k">Overall Taxable Value</div>
                <div class="v text-primary">₹{{ number_format($overallTaxable, 2) }}</div>
            </div>
            <div class="gst-strip-item">
                <div class="k">CGST ({{ $gstRate / 2 }}%)</div>
                <div class="v text-dark">₹{{ number_format($overallCgst, 2) }}</div>
            </div>
            <div class="gst-strip-item">
                <div class="k">SGST ({{ $gstRate / 2 }}%)</div>
                <div class="v text-dark">₹{{ number_format($overallSgst, 2) }}</div>
            </div>
            <div class="gst-strip-item">
                <div class="k">Total GST ({{ $gstRate }}%)</div>
                <div class="v text-success">₹{{ number_format($overallGst, 2) }}</div>
            </div>
        </div>
    </div>

    {{-- SECTION 2: MONTH-WISE SALES BREAKDOWN --}}
    <div class="panel">
        <div class="section-head">
            <div>
                <div class="section-eyebrow" style="color:#0f9d58;">Section 2 &middot; Monthly Breakdown</div>
                <h2 class="section-title">
                    <i class="bi bi-calendar3 text-success"></i> Month-wise Sales
                </h2>
                <div class="section-sub">
                    Each month separated cleanly — see orders, units, net revenue &amp; GST at a glance.
                </div>
            </div>
        </div>

        @if (count($monthlySummaries) > 0)
            <div class="row g-3">
                @foreach ($monthlySummaries as $mKey => $ms)
                    @php
                        $sharePct = $overallRevenue > 0 ? round(($ms['net_total'] / $overallRevenue) * 100, 1) : 0;
                    @endphp
                    <div class="col-xl-4 col-md-6">
                        <div class="m-card">
                            <div class="m-card-head">
                                <div>
                                    <div class="m-card-month">{{ $ms['month_label'] }}</div>
                                    <div class="text-muted" style="font-size:.73rem;">{{ $sharePct }}% of overall sales</div>
                                </div>
                                <span class="m-share-badge">{{ $ms['orders_count'] }} {{ $ms['orders_count'] === 1 ? 'order' : 'orders' }}</span>
                            </div>

                            <div class="m-share-bar">
                                <span style="width: {{ min(100, max(0, $sharePct)) }}%;"></span>
                            </div>

                            <div class="m-hero">
                                <div class="m-hero-label">Net Sales</div>
                                <div class="m-hero-val">₹{{ number_format($ms['net_total'], 2) }}</div>
                                <div class="m-hero-sub">
                                    Gross: ₹{{ number_format($ms['gross_total'], 2) }}
                                    @if ($ms['returned_total'] > 0)
                                        &middot; <span class="text-danger fw-bold">− ₹{{ number_format($ms['returned_total'], 2) }} returned</span>
                                    @endif
                                </div>
                            </div>

                            <div class="m-grid">
                                <div class="m-stat-box">
                                    <div class="k">Units Sold</div>
                                    <div class="v">
                                        {{ $ms['items_sold'] }}
                                        @if ($ms['returned_items'] > 0)
                                            <span class="text-danger" style="font-size:.72rem;">(−{{ $ms['returned_items'] }})</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="m-stat-box">
                                    <div class="k">Avg Bill</div>
                                    <div class="v">₹{{ number_format($ms['avg_order'], 2) }}</div>
                                </div>
                                <div class="m-stat-box">
                                    <div class="k">Taxable Value</div>
                                    <div class="v text-primary">₹{{ number_format($ms['taxable_value'], 2) }}</div>
                                </div>
                                <div class="m-stat-box">
                                    <div class="k">CGST / SGST</div>
                                    <div class="v" style="font-size:.82rem;">₹{{ number_format($ms['cgst'], 2) }} / ₹{{ number_format($ms['sgst'], 2) }}</div>
                                </div>
                            </div>

                            <div class="m-gst-box">
                                <span class="fw-semibold text-success-emphasis">Total GST ({{ $gstRate }}%)</span>
                                <span class="fw-bold text-success">₹{{ number_format($ms['total_gst'], 2) }}</span>
                            </div>

                            <div class="m-card-foot">
                                <a href="{{ route('sales_history', ['month' => $mKey, 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-primary flex-grow-1" style="font-weight:600;">
                                    <i class="bi bi-clock-history me-1"></i> View Orders
                                </a>
                                <a href="{{ route('sales_history_export_gst', ['month' => $mKey, 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-outline-success" title="Download {{ $ms['month_label'] }} GST Excel">
                                    <i class="bi bi-file-earmark-excel"></i> Excel
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center text-muted py-5">
                <i class="bi bi-bar-chart" style="font-size:2rem; opacity:.4;"></i>
                <div class="mt-2">No monthly sales data found yet.</div>
            </div>
        @endif
    </div>
@endsection
