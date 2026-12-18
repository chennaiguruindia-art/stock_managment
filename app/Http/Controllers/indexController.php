<?php

namespace App\Http\Controllers;

use App\Models\Addproduct;
use App\Models\Brand;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockReturn;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Picqer\Barcode\BarcodeGeneratorPNG;

class indexController extends Controller
{
    public function dashboard()
    {
        $products = Addproduct::orderBy('brand')->orderBy('product_name')->get();

        $totalProducts = $products->count();
        $totalStock = (int) $products->sum('stock');
        $lowStock = $products->filter(fn ($p) => $p->stock > 0 && $p->stock < 5)->count();
        $outOfStock = $products->filter(fn ($p) => $p->stock <= 0)->count();
        $healthyStock = $products->filter(fn ($p) => $p->stock >= 5)->count();

        return view('dashboard.index', compact(
            'products', 'totalProducts', 'totalStock', 'lowStock', 'outOfStock', 'healthyStock'
        ));
    }

    public function add_product()
    {
        $brands = Brand::orderBy('name')->get();

        return view('Product.add_product', compact('brands'));
    }

    /**
     * List all products (name + product id) with a link to open each product's barcode.
     */
    public function barcodes()
    {
        $products = Addproduct::orderBy('brand')->orderBy('product_name')->get();

        return view('Product.barcodes', compact('products'));
    }

    /**
     * Show the printable barcode page for a single product. The 1D barcode encodes
     * the product's barcode number (e.g. ZY19821005).
     */
    public function barcode_detail(Addproduct $product)
    {
        $barcodeDataUri = $this->barcodeDataUri($product->barcode);

        return view('Product.barcode_detail', compact('product', 'barcodeDataUri'));
    }

    /**
     * Build a base64 PNG data-URI 1D barcode (Code128) for the given value.
     */
    private function barcodeDataUri(string $value): string
    {
        try {
            $generator = new BarcodeGeneratorPNG;
            $image = $generator->getBarcode($value, $generator::TYPE_CODE_128, 2, 60);

            return 'data:image/png;base64,'.base64_encode($image);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function barcode_lookup()
    {
        return view('Product.barcode_lookup');
    }

    public function stock_management()
    {
        $products = Addproduct::orderBy('brand')->orderBy('product_name')->get();

        // Variant rows (one row per size/SKU) vs distinct product names.
        // A single product like "Zyra Kaar Megam" has several size rows, so
        // counting rows as "products" is misleading — show both separately.
        $totalProducts = $products->count();                          // size variant rows (SKUs)
        $productTypes = $products->pluck('product_name')->filter()->unique()->count(); // distinct products
        $brands = $products->pluck('brand')->filter()->unique()->count();
        $totalStock = (int) $products->sum('stock');                  // total pieces in stock
        $lowStock = $products->filter(fn ($p) => $p->stock > 0 && $p->stock < 5)->count();
        $outOfStock = $products->filter(fn ($p) => $p->stock <= 0)->count();
        $healthyStock = $products->filter(fn ($p) => $p->stock >= 5)->count();

        return view('stock.stock_maintanace', compact('products', 'totalProducts', 'productTypes', 'brands', 'totalStock', 'lowStock', 'outOfStock', 'healthyStock'));
    }

    public function export_stock_excel()
    {
        $products = Addproduct::orderBy('product_name')->orderBy('size')->get();
        $pivot = $this->buildStockPivot($products);

        return response()
            ->view('exports.stock_excel', $pivot + ['products' => $products])
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="stock-report-'.date('Ymd-His').'.xls"');
    }

    /**
     * Pivot the flat per-size product rows into one row per product with a
     * stock column per size (the "matrix" stock report used by the Excel and
     * PDF exports). Returns the view payload: groups, sizeColumns,
     * sizeTotals and grandTotal.
     */
    private function buildStockPivot($products)
    {
        $standardSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        $extraSizes = [];

        // Normalise size labels so "Xs"/"XS" and "2XL"/"XXL" collapse into the
        // standard columns. Blank size is treated as FREE (one-size products).
        $normalizeSize = function ($size) {
            $size = strtoupper(trim((string) $size));
            if ($size === '') {
                return 'FREE';
            }
            if (in_array($size, ['2XL', 'XXL', 'X-2XL'], true)) {
                return 'XXL';
            }
            if (in_array($size, ['XS', 'X-S', 'XSM'], true)) {
                return 'XS';
            }

            return $size;
        };

        $groups = $products->groupBy('product_name')->map(function ($rows) use ($normalizeSize, $standardSizes, &$extraSizes) {
            $bySize = [];
            foreach ($rows as $row) {
                $size = $normalizeSize($row->size);
                $bySize[$size] = ($bySize[$size] ?? 0) + (int) $row->stock;

                if (! in_array($size, $standardSizes, true) && ! in_array($size, $extraSizes, true)) {
                    $extraSizes[] = $size;
                }
            }

            return [
                'name' => $rows->first()->product_name,
                'bySize' => $bySize,
                'total' => (int) $rows->sum('stock'),
                'mrp' => $rows->firstWhere('mrp', '!=', null)?->mrp,
                'selling_price' => $rows->firstWhere('selling_price', '!=', null)?->selling_price,
            ];
        })->values();

        // Standard sizes first, then any other sizes found (e.g. FREE).
        $sizeColumns = array_merge($standardSizes, array_diff($extraSizes, $standardSizes));

        // Column-wise totals for the footer row.
        $sizeTotals = [];
        foreach ($groups as $g) {
            foreach ($g['bySize'] as $size => $qty) {
                $sizeTotals[$size] = ($sizeTotals[$size] ?? 0) + $qty;
            }
        }

        return [
            'groups' => $groups,
            'sizeColumns' => $sizeColumns,
            'sizeTotals' => $sizeTotals,
            'grandTotal' => (int) $products->sum('stock'),
        ];
    }

    public function export_stock_pdf()
    {
        $products = Addproduct::orderBy('product_name')->orderBy('size')->get();
        $pivot = $this->buildStockPivot($products);

        $totalStock = $pivot['grandTotal'];
        $lowStock = $products->filter(fn ($p) => $p->stock > 0 && $p->stock < 5)->count();
        $outOfStock = $products->filter(fn ($p) => $p->stock <= 0)->count();
        $company = config('invoice.company');

        $pdf = Pdf::loadView(
            'exports.stock_pdf',
            $pivot + compact('products', 'totalStock', 'lowStock', 'outOfStock', 'company')
        )->setPaper('a4', 'landscape');

        return $pdf->download('stock-report-'.date('Ymd-His').'.pdf');
    }

    public function return_product(Request $request)
    {
        $invoice = trim($request->input('invoice') ?? '');
        $notFound = false;
        $order = null;
        $items = collect();

        // Bill-first: only ever show the items of the bill that was asked for.
        if ($invoice !== '') {
            $order = $this->findOrderByInvoice($invoice);

            if ($order) {
                $order->load('items');
                $items = $order->items;
            } else {
                $notFound = true;
            }
        }

        $recentReturns = StockReturn::orderByDesc('id')->take(20)->get();
        $recentOrders = Order::withCount('items')->orderByDesc('id')->take(8)->get();

        return view('Product.return_product', compact(
            'order', 'items', 'recentOrders', 'recentReturns', 'invoice', 'notFound'
        ));
    }

    /**
     * Resolve a typed bill number (ORD-0001, 0001, 1, or a partial string) to one order.
     */
    private function findOrderByInvoice(string $invoice): ?Order
    {
        $needle = trim($invoice);

        if ($needle === '') {
            return null;
        }

        $exact = Order::where('order_id', $needle)->first();
        if ($exact) {
            return $exact;
        }

        $lower = Str::lower($needle);
        $digits = preg_replace('/\D/', '', $needle);

        $candidates = Order::query()
            ->where('order_id', 'like', '%'.$this->likeEscape($needle).'%')
            ->when($digits !== '' && (int) $digits > 0, fn ($q) => $q->orWhere('order_id', 'like', '%'.$digits.'%'))
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return $candidates->first(function (Order $o) use ($lower, $digits) {
            $orderLower = Str::lower($o->order_id);
            $orderDigits = preg_replace('/\D/', '', $o->order_id);

            if ($orderLower === $lower) {
                return true;
            }

            if (str_contains($orderLower, $lower) || str_contains($lower, $orderLower)) {
                return true;
            }

            return $digits !== '' && (int) $digits > 0 && (int) $orderDigits === (int) $digits;
        });
    }

    private function likeEscape(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }

    public function sell_pos()
    {
        $products = Addproduct::orderBy('brand')->orderBy('product_name')->get();

        $lastOrder = null;
        if (session('last_order_id')) {
            $lastOrder = Order::with('items')->find(session('last_order_id'));
        }

        $nextOrderId = Order::nextOrderId();

        return view('Selling.pos', compact('products', 'lastOrder', 'nextOrderId'));
    }

    public function invoices()
    {
        $products = Addproduct::orderBy('brand')->orderBy('product_name')->get();
        $recentInvoices = Order::with('items.product')->orderByDesc('id')->take(15)->get();

        return view('invoice.index', compact('products', 'recentInvoices'));
    }

    public function customer_invoices(Request $request)
    {
        $mobile = trim((string) $request->input('mobile', ''));
        $searched = $request->filled('mobile');
        $orders = collect();
        $customerName = null;
        $totalSpend = 0;
        $totalOrders = 0;

        if ($mobile !== '') {
            $digits = preg_replace('/\D/', '', $mobile);

            $orders = Order::with('items.product')
                ->where(function ($query) use ($mobile, $digits) {
                    $query->where('customer_mobile', 'like', "%{$mobile}%");
                    if ($digits !== '') {
                        $query->orWhere('customer_mobile', 'like', "%{$digits}%");
                    }
                })
                ->orderByDesc('id')
                ->get();

            $totalOrders = $orders->count();
            $totalSpend = (float) $orders->sum('total');
            $customerName = $orders->firstWhere('customer_name', '!=', null)?->customer_name;
        }

        return view('invoice.customer_invoices', compact(
            'mobile',
            'searched',
            'orders',
            'customerName',
            'totalSpend',
            'totalOrders'
        ));
    }

    public function invoice_detail(Request $request, Addproduct $product)
    {
        $nextInvoiceNo = Order::nextOrderId();

        $savedOrder = null;
        if ($request->has('order_id')) {
            $savedOrder = Order::with('items.product')->where('order_id', $request->order_id)->orWhere('id', $request->order_id)->first();
        } elseif (session('last_order_id')) {
            $savedOrder = Order::with('items.product')->find(session('last_order_id'));
        }

        return view('invoice.detail', compact('product', 'nextInvoiceNo', 'savedOrder'));
    }

    public function view_order_invoice($orderId)
    {
        $order = Order::with('items.product')->where('order_id', $orderId)->orWhere('id', $orderId)->firstOrFail();

        return view('invoice.bill_copy', compact('order'));
    }

    private function buildSalesData(Request $request): array
    {
        $allOrders = Order::with('items')->orderByDesc('id')->get();

        $gstRate = (float) $request->query('gst_rate', 5);
        if ($gstRate <= 0) {
            $gstRate = 5;
        }

        // Available months grouped
        $monthlySummaries = [];
        $availableMonths = [];

        foreach ($allOrders as $order) {
            if (! $order->created_at) {
                continue;
            }
            $mKey = $order->created_at->format('Y-m');
            $mLabel = $order->created_at->format('F Y');

            if (! isset($availableMonths[$mKey])) {
                $availableMonths[$mKey] = $mLabel;
            }

            if (! isset($monthlySummaries[$mKey])) {
                $monthlySummaries[$mKey] = [
                    'month_key'      => $mKey,
                    'month_label'    => $mLabel,
                    'orders_count'   => 0,
                    'gross_total'    => 0.0,
                    'returned_total' => 0.0,
                    'net_total'      => 0.0,
                    'taxable_value'  => 0.0,
                    'cgst'           => 0.0,
                    'sgst'           => 0.0,
                    'total_gst'      => 0.0,
                    'items_sold'     => 0,
                    'returned_items' => 0,
                ];
            }

            $monthlySummaries[$mKey]['orders_count']++;
            $monthlySummaries[$mKey]['gross_total'] += (float) $order->total;
            $monthlySummaries[$mKey]['returned_total'] += (float) $order->returnedTotal();
            $monthlySummaries[$mKey]['net_total'] += (float) $order->netTotal();
            $monthlySummaries[$mKey]['items_sold'] += (int) $order->netQty();
            $monthlySummaries[$mKey]['returned_items'] += (int) $order->returnedQty();
        }

        // Calculate GST breakup for each month
        foreach ($monthlySummaries as $mKey => &$summary) {
            $net = $summary['net_total'];
            $taxable = $net > 0 ? round($net / (1 + ($gstRate / 100)), 2) : 0;
            $gst = round($net - $taxable, 2);
            $cgst = round($gst / 2, 2);
            $sgst = round($gst - $cgst, 2);

            $summary['taxable_value'] = $taxable;
            $summary['cgst'] = $cgst;
            $summary['sgst'] = $sgst;
            $summary['total_gst'] = $gst;
            $summary['avg_order'] = $summary['orders_count'] > 0
                ? round($net / $summary['orders_count'], 2)
                : 0;
        }
        unset($summary);

        // Sort descending by month key
        krsort($monthlySummaries);
        krsort($availableMonths);

        // Selected month filter
        $selectedMonth = $request->query('month', 'all');
        if ($selectedMonth && $selectedMonth !== 'all' && isset($monthlySummaries[$selectedMonth])) {
            $orders = $allOrders->filter(fn ($o) => $o->created_at && $o->created_at->format('Y-m') === $selectedMonth);
        } else {
            $selectedMonth = 'all';
            $orders = $allOrders;
        }

        $totalOrders   = $orders->count();
        $totalGross    = (float) $orders->sum('total');
        $totalReturned = (float) $orders->sum(fn (Order $o) => $o->returnedTotal());
        $totalRevenue  = (float) $orders->sum(fn (Order $o) => $o->netTotal());
        $totalItems    = (int) $orders->sum(fn (Order $o) => $o->netQty());
        $returnedItems = (int) $orders->sum(fn (Order $o) => $o->returnedQty());
        $ordersWithReturns = (int) $orders->filter(fn (Order $o) => $o->returnedQty() > 0)->count();
        $avgOrder = $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0;

        $totalTaxable = $totalRevenue > 0 ? round($totalRevenue / (1 + ($gstRate / 100)), 2) : 0;
        $totalGst = round($totalRevenue - $totalTaxable, 2);
        $totalCgst = round($totalGst / 2, 2);
        $totalSgst = round($totalGst - $totalCgst, 2);

        // Overall (all-time) totals regardless of month filter
        $overallOrders   = $allOrders->count();
        $overallGross    = (float) $allOrders->sum('total');
        $overallReturned = (float) $allOrders->sum(fn (Order $o) => $o->returnedTotal());
        $overallRevenue  = (float) $allOrders->sum(fn (Order $o) => $o->netTotal());
        $overallItems    = (int) $allOrders->sum(fn (Order $o) => $o->netQty());
        $overallReturnedItems = (int) $allOrders->sum(fn (Order $o) => $o->returnedQty());
        $overallAvgOrder = $overallOrders > 0 ? round($overallRevenue / $overallOrders, 2) : 0;
        $overallTaxable  = $overallRevenue > 0 ? round($overallRevenue / (1 + ($gstRate / 100)), 2) : 0;
        $overallGst      = round($overallRevenue - $overallTaxable, 2);
        $overallCgst     = round($overallGst / 2, 2);
        $overallSgst     = round($overallGst - $overallCgst, 2);

        return compact(
            'orders', 'totalOrders', 'totalGross', 'totalRevenue', 'totalReturned',
            'totalItems', 'returnedItems', 'ordersWithReturns', 'avgOrder',
            'availableMonths', 'monthlySummaries', 'selectedMonth', 'gstRate',
            'totalTaxable', 'totalGst', 'totalCgst', 'totalSgst',
            'overallOrders', 'overallGross', 'overallReturned', 'overallRevenue',
            'overallItems', 'overallReturnedItems', 'overallAvgOrder',
            'overallTaxable', 'overallGst', 'overallCgst', 'overallSgst'
        );
    }

    public function sales_summary(Request $request)
    {
        return view('stock.sales_summary', $this->buildSalesData($request));
    }

    public function sales_history(Request $request)
    {
        return view('stock.sales_history', $this->buildSalesData($request));
    }

    public function export_gst(Request $request)
    {
        $allOrders = Order::with('items')->orderByDesc('id')->get();
        $gstRate = (float) $request->query('gst_rate', 5);
        if ($gstRate <= 0) {
            $gstRate = 5;
        }

        $selectedMonth = $request->query('month', 'all');

        if ($selectedMonth && $selectedMonth !== 'all') {
            $orders = $allOrders->filter(fn ($o) => $o->created_at && $o->created_at->format('Y-m') === $selectedMonth);
            $monthLabel = $orders->isNotEmpty() ? $orders->first()->created_at->format('F Y') : $selectedMonth;
        } else {
            $orders = $allOrders;
            $monthLabel = 'All Months';
        }

        // Build monthly consolidated summary
        $monthlySummaries = [];
        $grouped = $orders->groupBy(fn ($o) => $o->created_at ? $o->created_at->format('Y-m') : 'unknown');

        foreach ($grouped as $monthKey => $mOrders) {
            if ($monthKey === 'unknown') {
                continue;
            }
            $label = $mOrders->first()->created_at->format('F Y');
            $mCount = $mOrders->count();
            $mGross = (float) $mOrders->sum('total');
            $mReturned = (float) $mOrders->sum(fn (Order $o) => $o->returnedTotal());
            $mNet = (float) $mOrders->sum(fn (Order $o) => $o->netTotal());
            $mTaxable = $mNet > 0 ? round($mNet / (1 + ($gstRate / 100)), 2) : 0;
            $mGst = round($mNet - $mTaxable, 2);
            $mCgst = round($mGst / 2, 2);
            $mSgst = round($mGst - $mCgst, 2);
            $mItems = (int) $mOrders->sum(fn (Order $o) => $o->netQty());

            $monthlySummaries[$monthKey] = [
                'month_key'      => $monthKey,
                'month_label'    => $label,
                'orders_count'   => $mCount,
                'gross_total'    => $mGross,
                'returned_total' => $mReturned,
                'net_total'      => $mNet,
                'taxable_value'  => $mTaxable,
                'cgst'           => $mCgst,
                'sgst'           => $mSgst,
                'total_gst'      => $mGst,
                'items_sold'     => $mItems,
            ];
        }

        krsort($monthlySummaries);

        $company = config('invoice.company');
        $filename = 'GST-Sales-Report-' . Str::slug($monthLabel) . '-' . date('Ymd-His') . '.xls';

        return response()
            ->view('exports.gst_excel', compact(
                'orders', 'monthlySummaries', 'monthLabel', 'gstRate', 'company', 'selectedMonth'
            ))
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function report()
    {
        $products = Addproduct::all();
        $orders = Order::with('items')->get();

        $revenue = (float) $orders->sum('total');
        $ordersCount = $orders->count();
        $itemsSold = (int) $orders->sum(fn ($o) => $o->items->sum('qty'));
        $stockValue = (float) $products->sum(fn ($p) => ($p->stock ?? 0) * ($p->selling_price ?? 0));

        $healthyStock = $products->filter(fn ($p) => $p->stock >= 5)->count();
        $lowStock = $products->filter(fn ($p) => $p->stock > 0 && $p->stock < 5)->count();
        $outOfStock = $products->filter(fn ($p) => $p->stock <= 0)->count();
        $totalProducts = $products->count();
        $healthPct = $totalProducts ? round($healthyStock / $totalProducts * 100) : 0;

        // Top selling products (by quantity sold).
        $topProducts = OrderItem::selectRaw('product_name, SUM(qty) as total_qty, SUM(total) as total_rev')
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // Sales per day for the last 7 days.
        $salesByDay = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $total = (float) $orders->filter(fn ($o) => $o->created_at->toDateString() === $day)->sum('total');
            $salesByDay->push([
                'day' => now()->subDays($i)->format('D'),
                'total' => $total,
            ]);
        }
        $maxDay = max($salesByDay->max('total'), 1);

        return view('stock.report', compact(
            'revenue', 'ordersCount', 'itemsSold', 'stockValue',
            'healthyStock', 'lowStock', 'outOfStock', 'totalProducts', 'healthPct',
            'topProducts', 'salesByDay', 'maxDay'
        ));
    }

    public function logout()
    {
        return view('logout');
    }
}
