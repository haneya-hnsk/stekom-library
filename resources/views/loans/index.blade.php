@extends('layouts.app')

@section('title', 'Peminjaman Buku')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Peminjaman Buku</h1>
        <p class="text-muted mb-0">Pantau stok, peminjaman aktif, dan tanggal pengembalian.</p>
    </div>
    <a href="{{ route('loans.create') }}" class="btn btn-primary">+ Pinjam Buku</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Total stok fisik</div>
            <div class="fs-4 fw-semibold">{{ $totalCopies }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Stok tersedia</div>
            <div class="fs-4 fw-semibold">{{ $availableCopies }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Fisik dipinjam</div>
            <div class="fs-4 fw-semibold">{{ $activePhysicalLoans }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Digital dipinjam</div>
            <div class="fs-4 fw-semibold">{{ $activeDigitalLoans }}</div>
        </div></div>
    </div>
</div>

<div class="card card-soft mb-4">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Stok Semua Buku</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Buku</th>
                    <th class="text-center">Tersedia</th>
                    <th class="text-center">Sedang dipinjam</th>
                    <th class="text-center">Total stok</th>
                    <th class="text-end pe-3">Format</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($books as $book)
                    <tr>
                        <td class="ps-3">
                            <div class="fw-semibold">{{ $book->title }}</div>
                            <div class="text-muted small">{{ $book->author }}</div>
                        </td>
                        <td class="text-center">{{ $book->stock_available }}</td>
                        <td class="text-center">{{ $book->active_physical_loans_count }}</td>
                        <td class="text-center">{{ $book->stock_total }}</td>
                        <td class="text-end pe-3">
                            @if ($book->stock_total > 0)
                                <span class="badge text-bg-primary">Fisik</span>
                            @endif
                            @if (filled($book->digital_url))
                                <span class="badge text-bg-info">Digital</span>
                            @endif
                            @if ((int) $book->stock_total === 0 && blank($book->digital_url))
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada buku.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($books->hasPages())
        <div class="card-footer bg-white">{{ $books->withQueryString()->links() }}</div>
    @endif
</div>

<div class="card card-soft">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Daftar Peminjaman</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Peminjam</th>
                    <th>Buku</th>
                    <th>Jenis</th>
                    <th>Tanggal pinjam</th>
                    <th>Batas kembali</th>
                    <th>Status</th>
                    <th class="text-end pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loans as $loan)
                    <tr>
                        <td class="ps-3">
                            <div class="fw-semibold">{{ $loan->borrower_name }}</div>
                            <div class="text-muted small">{{ $loan->borrower_identifier }}</div>
                        </td>
                        <td>{{ $loan->book->title }}</td>
                        <td>{{ $loan->loan_type === \App\Models\Loan::TYPE_DIGITAL ? 'Digital' : 'Fisik' }}</td>
                        <td>{{ $loan->borrowed_at->format('d M Y') }}</td>
                        <td>{{ $loan->due_at->format('d M Y') }}</td>
                        <td>
                            @if ($loan->status === \App\Models\Loan::STATUS_RETURNED)
                                <span class="badge text-bg-secondary">Dikembalikan</span>
                            @elseif ($loan->due_at->isPast())
                                <span class="badge text-bg-danger">Terlambat</span>
                            @else
                                <span class="badge text-bg-success">Aktif</span>
                            @endif

                            @if (
                                $loan->loan_type === \App\Models\Loan::TYPE_DIGITAL
                                && $loan->status === \App\Models\Loan::STATUS_ACTIVE
                                && $loan->due_at->isFuture()
                                && filled($loan->book->digital_url)
                            )
                                <div><a href="{{ $loan->book->digital_url }}" target="_blank" rel="noopener noreferrer" class="small">Buka buku digital</a></div>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @if ($loan->status === \App\Models\Loan::STATUS_ACTIVE)
                                <form action="{{ route('loans.return', $loan) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success">Kembalikan</button>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($loans->hasPages())
        <div class="card-footer bg-white">{{ $loans->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
