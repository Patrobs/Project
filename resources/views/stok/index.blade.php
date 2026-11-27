@extends('layouts.app')
@section('title', 'Stok & FIFO')
@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div><h1 class="display-6 fw-bold mb-1" style="color:#003d82"><i class="fas fa-boxes-stacked me-2"></i>Stok & FIFO</h1><p class="text-muted mb-0">Keluar-masuk bahan dengan FIFO dan kontrol expiry date.</p></div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><strong>Periksa input:</strong><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted fw-semibold">BARANG HABIS PAKAI</small><h2 class="fw-bold mb-0">{{ $barangs->count() }}</h2></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted fw-semibold">STOK MINIMUM</small><h2 class="fw-bold mb-0 text-danger">{{ $lowStock->count() }}</h2><a href="{{ route('barang.index', ['stok'=>'minimum']) }}" class="small">Lihat filter stok minimum</a></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted fw-semibold">EXPIRY ≤ 30 HARI</small><h2 class="fw-bold mb-0 text-warning">{{ $expiring->count() }}</h2></div></div></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold text-success"><i class="fas fa-arrow-down me-2"></i>Stok Masuk / Batch Baru</h5></div><div class="card-body">
                <form action="{{ route('stok.masuk') }}" method="POST" class="row g-3">@csrf
                    <div class="col-md-8"><label class="form-label">Barang</label><select name="barang_id" class="form-select" required><option value="">Pilih barang</option>@foreach($barangs as $b)<option value="{{ $b->id_barang }}" @selected(old('barang_id')==$b->id_barang)>{{ $b->nama_barang }} (stok {{ number_format((float)($b->total_stok ?? 0),2) }} {{ $b->satuan }})</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Jumlah</label><input type="number" step="0.01" min="0.01" name="qty" value="{{ old('qty') }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Tanggal Masuk</label><input type="date" name="tanggal_transaksi" value="{{ old('tanggal_transaksi', today()->toDateString()) }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Kode Batch/Lot</label><input type="text" name="kode_batch" value="{{ old('kode_batch') }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Tanggal Expired</label><input type="date" name="tanggal_expired" value="{{ old('tanggal_expired') }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Harga Satuan</label><input type="number" step="0.01" min="0" name="harga_satuan" value="{{ old('harga_satuan', 0) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Referensi</label><input type="text" name="referensi" value="{{ old('referensi') }}" class="form-control" placeholder="PO / Faktur / Dokumen"></div>
                    <div class="col-12"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan') }}</textarea></div>
                    <div class="col-12"><button class="btn btn-success"><i class="fas fa-save me-2"></i>Simpan Stok Masuk</button></div>
                </form>
            </div></div>
        </div>
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold text-primary"><i class="fas fa-arrow-up me-2"></i>Stok Keluar (FIFO)</h5></div><div class="card-body">
                <div class="alert alert-light border small">Batch dengan <strong>tanggal masuk paling lama</strong> dipakai lebih dahulu. Batch yang sudah expired otomatis tidak boleh dikeluarkan.</div>
                <form action="{{ route('stok.keluar') }}" method="POST" class="row g-3">@csrf
                    <div class="col-md-8"><label class="form-label">Barang</label><select name="barang_id" class="form-select" required><option value="">Pilih barang</option>@foreach($barangs as $b)<option value="{{ $b->id_barang }}">{{ $b->nama_barang }} — stok {{ number_format((float)($b->total_stok ?? 0),2) }} {{ $b->satuan }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Jumlah Keluar</label><input type="number" step="0.01" min="0.01" name="qty" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Divisi / Unit Pemakai</label><select name="unit_id" class="form-select" required><option value="">Pilih unit</option>@foreach($units as $u)<option value="{{ $u->unit_id }}">{{ $u->nama_unit }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Tanggal Keluar</label><input type="date" name="tanggal_transaksi" value="{{ today()->toDateString() }}" class="form-control" required></div>
                    <div class="col-12"><label class="form-label">Referensi</label><input type="text" name="referensi" class="form-control" placeholder="Permintaan barang / nomor dokumen"></div>
                    <div class="col-12"><label class="form-label">Keterangan Penggunaan</label><textarea name="keterangan" class="form-control" rows="2"></textarea></div>
                    <div class="col-12"><button class="btn btn-primary"><i class="fas fa-check me-2"></i>Proses Stok Keluar FIFO</button></div>
                </form>
            </div></div>
        </div>
    </div>

    @if($expiring->isNotEmpty())
    <div class="card border-warning shadow-sm mb-4"><div class="card-header bg-warning-subtle fw-bold"><i class="fas fa-triangle-exclamation me-2"></i>Batch Expired / Mendekati Expired</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Barang</th><th>Batch</th><th>Sisa</th><th>Expired</th><th>Status</th></tr></thead><tbody>@foreach($expiring as $batch)<tr><td>{{ $batch->barang?->nama_barang }}</td><td>{{ $batch->kode_batch ?: '-' }}</td><td>{{ number_format((float)$batch->qty_sisa,2) }} {{ $batch->barang?->satuan }}</td><td>{{ $batch->tanggal_expired?->format('d-m-Y') }}</td><td>@if($batch->tanggal_expired?->isPast())<span class="badge bg-danger">Expired</span>@else<span class="badge bg-warning text-dark">{{ today()->diffInDays($batch->tanggal_expired) }} hari</span>@endif</td></tr>@endforeach</tbody></table></div></div>
    @endif

    <div class="card border-0 shadow-sm"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold">Riwayat Transaksi Terbaru</h5></div><div class="table-responsive"><table id="stokTable" class="table table-hover mb-0"><thead><tr><th>Tanggal</th><th>Barang</th><th>Tipe</th><th>Jumlah</th><th>Divisi</th><th>Nilai</th><th>Referensi</th></tr></thead><tbody>@foreach($transactions as $trx)<tr><td>{{ $trx->tanggal_transaksi?->format('d-m-Y') }}</td><td>{{ $trx->barang?->nama_barang }}</td><td><span class="badge {{ $trx->tipe==='MASUK'?'bg-success':'bg-primary' }}">{{ $trx->tipe }}</span></td><td>{{ number_format((float)$trx->qty,2) }} {{ $trx->barang?->satuan }}</td><td>{{ $trx->unit?->nama_unit ?: '-' }}</td><td>Rp {{ number_format((float)$trx->nilai_total,0,',','.') }}</td><td>{{ $trx->referensi ?: '-' }}</td></tr>@endforeach</tbody></table></div></div>
</div>
@endsection
@section('scripts')<script>$(function(){ $('#stokTable').DataTable({pageLength:10,ordering:false,language:{search:'Cari:',zeroRecords:'Tidak ada data'}}); });</script>@endsection
