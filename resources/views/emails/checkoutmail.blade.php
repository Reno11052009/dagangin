<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #333;
            line-height: 1.6;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #000;
            font-size: 24px;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 14px;
        }
        .section {
            margin-bottom: 20px;
        }
        .section h2 {
            font-size: 16px;
            color: #000;
            border-bottom: 2px solid #ddd;
            padding-bottom: 10px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }
        .info-label {
            color: #666;
            font-weight: bold;
        }
        .info-value {
            color: #000;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        table th {
            background-color: #f8f9fa;
            padding: 10px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #ddd;
            font-size: 12px;
        }
        table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            font-size: 12px;
        }
        .total-section {
            text-align: right;
            margin: 20px 0;
        }
        .total-row {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .total-label {
            width: 120px;
            text-align: right;
            margin-right: 10px;
        }
        .total-value {
            width: 120px;
            text-align: right;
            font-weight: bold;
        }
        .total-final {
            border-top: 2px solid #000;
            padding-top: 10px;
            font-size: 16px;
            color: #000;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Pesanan Dikonfirmasi ✓</h1>
            <p>Terima kasih telah berbelanja bersama kami!</p>
        </div>

        <div class="section">
            <h2>Informasi Pesanan</h2>
            <div class="info-row">
                <span class="info-label">Nomor Invoice:</span>
                <span class="info-value">{{ $history->invoice_number }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Tanggal Pesanan:</span>
                <span class="info-value">{{ $history->created_at->format('d F Y H:i') }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Nama Customer:</span>
                <span class="info-value">{{ $history->customer_name }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Email Customer:</span>
                <span class="info-value">{{ $history->customer_email }}</span>
        </div>

        <div class="section">
            <h2>Produk yang Dipesan</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width: 40%;">Produk</th>
                        <th style="width: 20%;">Harga</th>
                        <th style="width: 15%;">Jumlah</th>
                        <th style="width: 25%; text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($history->items as $item)
                        <tr>
                            <td>{{ $item['nama_produk'] }}</td>
                            <td>Rp {{ number_format($item['harga'], 0, ',', '.') }}</td>
                            <td>{{ $item['jumlah'] ?? 1 }}</td>
                            <td style="text-align: right;">Rp {{ number_format($item['subtotal'] ?? ($item['harga'] * ($item['jumlah'] ?? 1)), 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="total-section">
            <div class="total-row">
                <span class="total-label">Subtotal:</span>
                <span class="total-value">Rp {{ number_format($history->subtotal, 0, ',', '.') }}</span>
            </div>
            <div class="total-row total-final">
                <span class="total-label">Total:</span>
                <span class="total-value">Rp {{ number_format($history->total, 0, ',', '.') }}</span>
            </div>
        </div>

        <div style="text-align: center; margin: 30px 0;">
            <p style="font-size: 14px; color: #666;">
                Jika ada pertanyaan, silakan hubungi kami melalui email atau customer service kami.
            </p>
        </div>

        <div class="footer">
            <p>Email ini dikirim ke {{ $history->customer_email ?? 'email Anda' }}</p>
            <p>© {{ date('Y') }} Toko Online. Semua hak dilindungi.</p>
        </div>
    </div>
</body>
</html>