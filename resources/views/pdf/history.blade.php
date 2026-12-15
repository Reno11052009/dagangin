<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $history->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            background-color: #ffffff;
            padding: 20px;
            color: #000000;
            font-size: 12px;
        }
        
        .nota-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 1px solid #000000;
            padding: 20px;
        }
        
        .nota-header {
            text-align: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .nota-header h1 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .nota-header p {
            font-size: 11px;
            margin-top: 5px;
        }
        
        .nota-info {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #000000;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }
        
        .info-label {
            font-weight: bold;
        }
        
        .info-value {
            text-align: right;
        }
        
        .nota-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .nota-table thead {
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
        }
        
        .nota-table th {
            padding: 8px 5px;
            text-align: left;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .nota-table th:nth-child(2),
        .nota-table th:nth-child(3),
        .nota-table th:nth-child(4),
        .nota-table th:nth-child(5) {
            text-align: right;
        }
        
        .nota-table td {
            padding: 6px 5px;
            font-size: 11px;
            border-bottom: 1px dotted #cccccc;
        }
        
        .nota-table td:nth-child(2),
        .nota-table td:nth-child(3),
        .nota-table td:nth-child(4),
        .nota-table td:nth-child(5) {
            text-align: right;
        }
        
        .nota-table tbody tr:last-child td {
            border-bottom: 1px solid #000000;
        }
        
        .total-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .total-table tr {
            border-bottom: 1px solid #000000;
        }
        
        .total-table td {
            padding: 8px 5px;
            font-size: 11px;
        }
        
        .total-table td:first-child {
            text-align: left;
            font-weight: bold;
        }
        
        .total-table td:last-child {
            text-align: right;
            font-weight: bold;
        }
        
        .total-table tr:last-child td {
            font-size: 14px;
            font-weight: bold;
            padding-top: 10px;
            padding-bottom: 10px;
        }
        
        .nota-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #000000;
            text-align: center;
            font-size: 10px;
        }
        
        .footer-text {
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .footer-copyright {
            font-size: 9px;
        }
        
        .divider {
            border-top: 1px dashed #000000;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="nota-container">
        <!-- Header -->
        <div class="nota-header">
            <h1>NOTA PEMBELIAN</h1>
            <p>Terima kasih atas pembelian Anda</p>
        </div>
        
        <!-- Info -->
        <div class="nota-info">
            <div class="info-row">
                <span class="info-label">No. Invoice:</span>
                <span class="info-value">{{ $history->invoice_number }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Tanggal:</span>
                <span class="info-value">{{ $history->created_at->format('d F Y H:i') }}</span>
            </div>
            @if(!empty($history->customer_name) || !empty($history->customer_email))
                <div class="info-row">
                    <span class="info-label">Pelanggan:</span>
                    <span class="info-value">{{ $history->customer_name ?? '-' }}@if(!empty($history->customer_email)) &lt;{{ $history->customer_email }}&gt;@endif</span>
                </div>
            @endif
        </div>
        
        <!-- Table Produk -->
        <table class="nota-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach($history->items as $item)
                    <tr>
                        <td>{{ $no++ }}</td>
                        <td>{{ $item['nama_produk'] }}</td>
                        <td>{{ $item['jumlah'] ?? 1 }}</td>
                        <td>Rp {{ number_format($item['harga'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item['subtotal'] ?? ($item['harga'] * ($item['jumlah'] ?? 1)), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        
        <!-- Total -->
        <table class="total-table">
            <tr>
                <td>Subtotal</td>
                <td>Rp {{ number_format($history->subtotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>TOTAL</td>
                <td>Rp {{ number_format($history->total, 0, ',', '.') }}</td>
            </tr>
        </table>
        
        <!-- Footer -->
        <div class="nota-footer">
            <div class="footer-text">Terima kasih atas pembelian Anda!</div>
            <div class="footer-copyright">Toko - {{ date('Y') }} | Semua hak dilindungi</div>
        </div>
    </div>
</body>
</html>
