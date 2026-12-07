<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Stockify — Inventory Valuation Report</title>
        <style>
            @page {
                margin: 22px 24px 28px 24px;
            }
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 10px;
                color: #171a19;
                line-height: 1.4;
                margin: 0;
            }
            .header {
                border-bottom: 2px solid #185c4b;
                padding-bottom: 10px;
                margin-bottom: 14px;
            }
            .header-table {
                width: 100%;
                border-collapse: collapse;
            }
            .brand {
                font-size: 15px;
                font-weight: bold;
                color: #161b1a;
                letter-spacing: -0.2px;
            }
            .report-title {
                font-size: 13px;
                font-weight: bold;
                color: #185c4b;
                margin-top: 2px;
            }
            .meta {
                text-align: right;
                font-size: 9px;
                color: #525956;
            }
            .filters-box {
                background-color: #f9f9f6;
                border: 1px solid #e2e2dc;
                padding: 7px 10px;
                margin-bottom: 12px;
                font-size: 9px;
                color: #525956;
            }
            .summary-grid {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 14px;
            }
            .summary-grid td {
                width: 25%;
                border: 1px solid #e2e2dc;
                background-color: #f9f9f6;
                padding: 8px 10px;
                vertical-align: top;
            }
            .summary-label {
                font-size: 8px;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                color: #525956;
            }
            .summary-value {
                font-size: 13px;
                font-weight: bold;
                color: #171a19;
                margin-top: 3px;
            }
            .summary-value.accent {
                color: #185c4b;
            }
            .summary-sub {
                font-size: 8px;
                color: #707773;
                margin-top: 2px;
            }
            .methodology {
                border: 1px solid #e2e2dc;
                padding: 8px 10px;
                margin-bottom: 14px;
                font-size: 9px;
                color: #525956;
            }
            .section-title {
                font-size: 9px;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #525956;
                margin: 12px 0 6px 0;
            }
            table.data {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 12px;
            }
            table.data th {
                background-color: #f5f5f2;
                border: 1px solid #e2e2dc;
                padding: 6px 7px;
                font-size: 8px;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                color: #525956;
                text-align: left;
            }
            table.data td {
                border: 1px solid #e2e2dc;
                padding: 5px 7px;
                font-size: 9px;
                vertical-align: top;
            }
            .num {
                text-align: right;
            }
            .mono {
                font-family: DejaVu Sans Mono, monospace;
            }
            .bold {
                font-weight: bold;
            }
            .muted {
                color: #707773;
            }
            .footer {
                margin-top: 10px;
                font-size: 8px;
                color: #707773;
                border-top: 1px solid #e2e2dc;
                padding-top: 6px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <table class="header-table">
                <tr>
                    <td>
                        <div class="brand">Stockify Inventory Management</div>
                        <div class="report-title">Inventory Valuation Report</div>
                    </td>
                    <td class="meta">
                        <div>Generated: {{ $generatedAt->format('M j, Y g:i A') }} ({{ $timezone }})</div>
                        <div>Scope: {{ count($activeFilters) > 0 ? 'Filtered Catalog Subset' : 'Full Catalog' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        @if (count($activeFilters) > 0)
            <div class="filters-box">
                <strong>Active Filters:</strong> {{ implode(' | ', $activeFilters) }}
            </div>
        @endif

        <table class="summary-grid">
            <tr>
                <td>
                    <div class="summary-label">Total Inventory Purchase Value</div>
                    <div class="summary-value">{{ \App\Support\Currency::format($summary['total_purchase_value']) }}</div>
                    <div class="summary-sub">Estimated cost basis of stock on hand</div>
                </td>
                <td>
                    <div class="summary-label">Total Potential Selling Value</div>
                    <div class="summary-value accent">{{ \App\Support\Currency::format($summary['total_selling_value']) }}</div>
                    <div class="summary-sub">Estimated catalog value at selling price</div>
                </td>
                <td>
                    <div class="summary-label">Total Units Valued</div>
                    <div class="summary-value">{{ number_format($summary['total_units']) }}</div>
                    <div class="summary-sub">{{ number_format($summary['in_stock_skus']) }} stocked SKUs</div>
                </td>
                <td>
                    <div class="summary-label">Zero-Stock SKUs</div>
                    <div class="summary-value">{{ number_format($summary['zero_stock_skus']) }}</div>
                    <div class="summary-sub">Of {{ number_format($summary['total_skus']) }} matching SKUs</div>
                </td>
            </tr>
        </table>

        <div class="methodology">
            <strong>Calculation Methodology:</strong>
            Total Inventory Purchase Value = Sum of (Current Quantity &times; Purchase Price).
            Total Potential Selling Value = Sum of (Current Quantity &times; Selling Price).
            Zero-quantity SKUs contribute {{ \App\Support\Currency::format(0) }} to both totals. Figures reflect estimated current stock valuation, not realized sales revenue or profit.
        </div>

        @if ($categoryBreakdown->isNotEmpty())
            <div class="section-title">Valuation by Category</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="num">SKUs</th>
                        <th class="num">Units</th>
                        <th class="num">Purchase Value</th>
                        <th class="num">Potential Selling Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categoryBreakdown as $categoryRow)
                        <tr>
                            <td class="bold">{{ $categoryRow->name }}</td>
                            <td class="num mono">{{ number_format($categoryRow->sku_count) }}</td>
                            <td class="num mono">{{ number_format($categoryRow->total_units) }}</td>
                            <td class="num mono">{{ \App\Support\Currency::format($categoryRow->purchase_value) }}</td>
                            <td class="num mono bold">{{ \App\Support\Currency::format($categoryRow->selling_value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="section-title">Product-Level Valuation ({{ number_format($products->count()) }} SKUs)</div>

        @if ($products->isEmpty())
            <div class="filters-box">No catalog products matched the selected valuation filters.</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th class="num">Qty</th>
                        <th class="num">Purchase Price</th>
                        <th class="num">Selling Price</th>
                        <th class="num">Purchase Value</th>
                        <th class="num">Potential Selling Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        @php
                            $purchaseValue = (float) $product->quantity * (float) $product->purchase_price;
                            $sellingValue = (float) $product->quantity * (float) $product->selling_price;
                        @endphp
                        <tr>
                            <td class="bold">{{ $product->name }}</td>
                            <td class="mono muted">{{ $product->sku }}</td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td>{{ $product->supplier?->name ?? '—' }}</td>
                            <td class="num mono">{{ number_format($product->quantity) }}</td>
                            <td class="num mono">{{ \App\Support\Currency::format($product->purchase_price) }}</td>
                            <td class="num mono">{{ \App\Support\Currency::format($product->selling_price) }}</td>
                            <td class="num mono bold">{{ \App\Support\Currency::format($purchaseValue) }}</td>
                            <td class="num mono bold">{{ \App\Support\Currency::format($sellingValue) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="footer">
            Stockify Inventory Management &middot; Confidential Internal Operational Report
        </div>
    </body>
</html>
