@php
    $qrPayload = route('barang.label', $barang);
    $barcodeValue = $barang->tag_number ?: 'SIMIK-' . $barang->id_barang;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Label {{ $barang->nama_barang }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f6f8;padding:24px}.label{max-width:760px;margin:auto;background:#fff;border:1px solid #ccc;border-radius:12px;padding:24px}.top{display:flex;justify-content:space-between;gap:24px;align-items:flex-start}.qr{width:150px;height:150px}.barcode{margin-top:18px}h2{margin:0 0 6px}.muted{color:#666}.grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:20px}.item{border-top:1px solid #eee;padding-top:8px}.actions{max-width:760px;margin:16px auto;text-align:right}.btn{padding:10px 16px;border:0;border-radius:7px;cursor:pointer}@media print{body{padding:0;background:white}.actions{display:none}.label{border:0;box-shadow:none}}
    </style>
</head>
<body>
    <div class="actions"><button class="btn" onclick="window.print()">Cetak Label</button></div>
    <div class="label">
        <div class="top">
            <div>
                <div class="muted">SIMIK SUCOFINDO — LABEL INVENTARIS</div>
                <h2>{{ $barang->nama_barang }}</h2>
                <div>{{ $barang->tag_number ?: 'ID-'.$barang->id_barang }}</div>
            </div>
            <div id="qrcode" class="qr"></div>
        </div>
        <div class="grid">
            <div class="item"><b>Jenis</b><br>{{ $barang->jenis_inventaris }}</div>
            <div class="item"><b>Kategori</b><br>{{ $barang->kategori_barang ?: '-' }}</div>
            <div class="item"><b>Merk/Tipe</b><br>{{ $barang->merk_tipe ?: '-' }}</div>
            <div class="item"><b>Serial Number</b><br>{{ $barang->serial_number ?: '-' }}</div>
            <div class="item"><b>Lokasi</b><br>{{ $barang->lokasi ?: '-' }}</div>
            <div class="item"><b>Stok</b><br>{{ number_format((float)($barang->total_stok ?? 0),2) }} {{ $barang->satuan }}</div>
        </div>
        <div class="barcode"><svg id="barcode"></svg></div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
    <script>
        const payload = @json($qrPayload);
        const barcodeValue = @json($barcodeValue);
        new QRCode(document.getElementById('qrcode'), {text: payload, width: 150, height: 150});
        JsBarcode('#barcode', barcodeValue, {format: 'CODE128', displayValue: true, height: 54});
    </script>
</body>
</html>
