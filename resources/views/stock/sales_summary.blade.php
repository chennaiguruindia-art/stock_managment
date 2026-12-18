@extends('layouts.app')

@section('page-title', 'Sales Summary')
@section('page-subtitle', 'Overall performance and month-by-month sales & GST breakdown.')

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
            padding: .42rem .95rem;
            border-radius: 7px;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            transition: all .15s ease;
        }
        .sh-switch a:hover {
            color: #0e1726;
        }
        .sh-switch a.active {
            background: #1554d1;
            color: #fff;
            box-shadow: 0 2px 6px rgba(21, 84, 209, .28);
        }

        .sh-stat {
            --tone: var(--accent, #1554d1);
            --tone-soft: var(--accent-soft, #e7eefe);
            background: #fff;
            border: 1px solid var(--border, #dfe4ee);
            border-radius: var(--radius, 10px);
            padding: 1rem 1.1rem;
            color: var(--text, #0e1726);
            position: relative;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .05);
            height: 100%;
        }
        .sh-stat::before {
            content: "";
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 3px;
            background: var(--tone);
        }
        .sh-stat .icon {
            position: absolute;
            right: 14px;
            top: 14px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .95rem;
            border-radius: 8px;
            background: var(--tone-soft);
            color: var(--tone);
        }
        .sh-stat .label {
            font-size: .66rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            font-weight: 700;
            color: var(--muted, #66748b);
        }
        .sh-stat .value {
            font-size: 1.55rem;
            font-weight: 800;
            line-height: 1.2;
            color: var(--text, #0e1726);
            margin-top: .25rem;
            font-variant-numeric: tabular-nums;
        }
        .sh-stat .sub {
            font-size: .72rem;
            color: var(--muted, #66748b);
            margin-top: .35rem;
            line-height: 1.35;
            font-variant-numeric: tabular-nums;
        }
        .sh-stat .sub .neg { color: #c62828; font-weight: 700; }
        .sh-stat .sub .strike { text-decoration: line-through; opacity: .75; }
        .sh-orders { --tone: #1554d1; --tone-soft: #e7eefe; }
        .sh-revenue{ --tone: #0f9d58; --tone-soft: #e4f7ec; }
        .sh-avg    { --tone: #7c3aed; --tone-soft: #f0eafe; }
        .sh-items  { --tone: #d97706; --tone-soft: #fdf1e2; }

        .gst-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .75rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: .85rem 1rem;
        }
        @media (max-width: 768px) {
            .gst-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .gst-strip-item .k {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #64748b;
            font-weight: 700;
        }
        .gst-strip-item .v {
            font-size: 1.05rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            margin-top: .1rem;
        }

        .gst-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: .74rem;
            padding: .25rem .6rem;
            border-radius: 6px;
            background: #eef2ff;
            color: #3730a3;
            font-weight: 600;
        }

        .month-table th {
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #475569;
            font-weight: 700;
            white-space: nowrap;
        }
        .month-table td {
            font-variant-numeric: tabular-nums;
            vertical-align: middle;
        }
        .share-bar {
            height: 5px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            margin-top: 5px;
            max-width: 140px;
        }
        .share-bar > span {
            display: block;
            height: 100%;
            background: #1554d1;
            border-radius: 999px;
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

    {{-- Section 1: Overall Sales --}}
    <div class="panel mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <div class="panel-title mb-0">
                    <i class="bi bi-trophy text-primary"></i> Overall Sales (All Time)
                </div>
                <div class="text-muted mt-1" style="font-size:.8rem;">
                    Combined net sales across {{ count($monthlySummaries) }} {{ count($monthlySummaries) === 1 ? 'month' : 'months' }}
                </div>
            </div>
            <a href="{{ route('sales_history', ['month' => 'all', 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-outline-primary" style="font-weight: 600; font-size: .78rem;">
                <i class="bi bi-list-ul"></i> View All {{ $overallOrders }} Orders
            </a>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-3 col-sm-6">
                <div class="sh-stat sh-orders">
                    <i class="bi bi-receipt icon"></i>
                    <div class="label">Overall Orders</div>
                    <div class="value">{{ $overallOrders }}</div>
                    <div class="sub">Across {{ count($monthlySummaries) }} {{ count($monthlySummaries) === 1 ? 'month' : 'months' }}</div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="sh-stat sh-revenue">
                    <i class="bi bi-currency-rupee icon"></i>
                    <div class="label">Overall Net Sales</div>
                    <div class="value">₹{{ number_format($overallRevenue, 2) }}</div>
                    <div class="sub">
                        Gross ₹{{ number_format($overallGross, 2) }}
                        @if ($overallReturned > 0)
                            &middot; <span class="neg">− ₹{{ number_format($overallReturned, 2) }} ret.</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="sh-stat sh-items">
                    <i class="bi bi-box-seam icon"></i>
                    <div class="label">Overall Items Sold</div>
                    <div class="value">{{ $overallItems }}</div>
                    <div class="sub">
                        @if ($overallReturnedItems > 0)
                            <span class="strike">{{ $overallItems + $overallReturnedItems }} gross</span>
                            &middot; <span class="neg">{{ $overallReturnedItems }} returned</span>
                        @else
                            Net units delivered
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="sh-stat sh-avg">
                    <i class="bi bi-graph-up-arrow icon"></i>
                    <div class="label">Avg Order Value</div>
                    <div class="value">₹{{ number_format($overallAvgOrder, 2) }}</div>
                    <div class="sub">Per bill average (net)</div>
                </div>
            </div>
        </div>

        {{-- Overall GST Breakdown Strip --}}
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

    {{-- Section 2: Month-wise Sales Breakdown --}}
    <div class="panel">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <div class="panel-title mb-0">
                    <i class="bi bi-calendar3 text-success"></i> Month-wise Sales Breakdown
                </div>
                <div class="text-muted mt-1" style="font-size:.8rem;">
                    Each month's orders, units sold, net sales, and {{ $gstRate }}% GST breakup. Click <strong>Orders</strong> to inspect bills for that month.
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 month-table">
                <thead class="table-light">
                    <tr>
                        <th>Month</th>
                        <th class="text-center">Orders &amp; Units</th>
                        <th class="text-end">Gross / Returns</th>
                        <th class="text-end">Net Sales</th>
                        <th class="text-end">Taxable Value</th>
                        <th class="text-end">GST ({{ $gstRate }}%)</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($monthlySummaries as $mKey => $ms)
                        @php
                            $sharePct = $overallRevenue > 0 ? round(($ms['net_total'] / $overallRevenue) * 100, 1) : 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $ms['month_label'] }}</div>
                                <div class="text-muted" style="font-size:.72rem;">{{ $sharePct }}% of overall sales</div>
                                <div class="share-bar"><span style="width: {{ min(100, max(0, $sharePct)) }}%;"></span></div>
                            </td>
                            <td class="text-center">
                                <div class="fw-bold">{{ $ms['orders_count'] }} {{ $ms['orders_count'] === 1 ? 'order' : 'orders' }}</div>
                                <div class="text-muted" style="font-size:.75rem;">
                                    {{ $ms['items_sold'] }} units
                                    @if ($ms['returned_items'] > 0)
                                        <span class="text-danger">(−{{ $ms['returned_items'] }} ret)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-end">
                                <div>₹{{ number_format($ms['gross_total'], 2) }}</div>
                                @if ($ms['returned_total'] > 0)
                                    <div class="text-danger fw-semibold" style="font-size:.74rem;">
                                        − ₹{{ number_format($ms['returned_total'], 2) }} ret.
                                    </div>
                                @else
                                    <div class="text-muted" style="font-size:.72rem;">No returns</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="fw-bold text-dark" style="font-size:1rem;">₹{{ number_format($ms['net_total'], 2) }}</div>
                                <div class="text-muted" style="font-size:.72rem;">Avg ₹{{ number_format($ms['avg_order'], 2) }}</div>
                            </td>
                            <td class="text-end text-primary fw-bold">
                                ₹{{ number_format($ms['taxable_value'], 2) }}
                            </td>
                            <td class="text-end">
                                <div class="text-success fw-bold">₹{{ number_format($ms['total_gst'], 2) }}</div>
                                <div class="text-muted" style="font-size:.7rem;">
                                    C: ₹{{ number_format($ms['cgst'], 2) }} &middot; S: ₹{{ number_format($ms['sgst'], 2) }}
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('sales_history', ['month' => $mKey, 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-outline-primary" style="font-size:.75rem; font-weight:600;" title="View orders in {{ $ms['month_label'] }}">
                                        <i class="bi bi-clock-history"></i> Orders
                                    </a>
                                    <a href="{{ route('sales_history_export_gst', ['month' => $mKey, 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-outline-success" style="font-size:.75rem;" title="Download Excel for {{ $ms['month_label'] }}">
                                        <i class="bi bi-file-earmark-excel"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No monthly sales data found yet.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($monthlySummaries) > 0)
                    <tfoot style="background:#f8fafc; font-weight:700; border-top: 2px solid #cbd5e1;">
                        <tr>
                            <td>OVERALL TOTAL</td>
                            <td class="text-center">
                                {{ $overallOrders }} orders &middot; {{ $overallItems }} units
                            </td>
                            <td class="text-end">
                                <div>₹{{ number_format($overallGross, 2) }}</div>
                                @if ($overallReturned > 0)
                                    <div class="text-danger" style="font-size:.74rem;">− ₹{{ number_format($overallReturned, 2) }} ret.</div>
                                @endif
                            </td>
                            <td class="text-end text-dark">₹{{ number_format($overallRevenue, 2) }}</td>
                            <td class="text-end text-primary">₹{{ number_format($overallTaxable, 2) }}</td>
                            <td class="text-end text-success">
                                <div>₹{{ number_format($overallGst, 2) }}</div>
                                <div class="text-muted fw-normal" style="font-size:.7rem;">
                                    C: ₹{{ number_format($overallCgst, 2) }} &middot; S: ₹{{ number_format($overallSgst, 2) }}
                                </div>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('sales_history_export_gst', ['month' => 'all', 'gst_rate' => $gstRate]) }}" class="btn btn-sm btn-success" style="font-size:.74rem;">
                                    <i class="bi bi-download"></i> All Excel
                                </a>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
