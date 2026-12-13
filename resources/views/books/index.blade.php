@extends('layouts.app')

@section('title', 'Katalog & Stok Buku')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Katalog & Stok Buku</h1>
        <p class="text-muted mb-0">Pantau ketersediaan unit buku dan kelola stok koleksi perpustakaan.</p>
    </div>
    <a href="{{ route('books.create') }}" class="btn btn-primary">
        + Tambah Buku
    </a>
</div>

{{-- Filter & Pencarian --}}
<div class="card card-soft mb-4">
    <div class="card-body">
        <form action="{{ route('books.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label for="search" class="form-label">Cari Judul atau Penulis</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    class="form-control"
                    placeholder="Contoh: Pemrograman Web, Budi Santoso..."
                >
            </div>

            <div class="col-md-4">
                <label for="category_id" class="form-label">Kategori</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories ?? [] as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100">Filter</button>
                @if (request()->filled('search') || request()->filled('category_id'))
                    <a href="{{ route('books.index') }}" class="btn btn-outline-secondary" title="Reset">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- Tabel Daftar Buku & Stok --}}
<div class="card card-soft">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Judul & Penulis</th>
                        <th>Kategori</th>
                        <th>ISBN / Kode</th>
                        <th class="text-center">Stok Tersedia</th>
                        <th class="text-center">Total Stok</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books ?? [] as $book)
                        @php
                            $available = (int) data_get($book, 'stock_available', 0);
                            $total = (int) data_get($book, 'stock_total', 0);
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $book->title }}</div>
                                <div class="text-muted small">{{ $book->author }}</div>
                                @if (filled($book->digital_url))
                                    <span class="badge text-bg-info mt-1">Digital tersedia</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-light border">
                                    {{ data_get($book, 'category.name', 'Umum') }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $book->isbn ?: '-' }}</td>
                            <td class="text-center">
                                @if ($available > 0)
                                    <span class="badge text-bg-success">{{ $available }} tersedia</span>
                                @else
                                    <span class="badge text-bg-danger">Habis (0)</span>
                                @endif
                            </td>
                            <td class="text-center fw-medium">{{ $total }}</td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    @if (Route::has('loans.create'))
                                        @if ($available > 0 || filled($book->digital_url))
                                            <a href="{{ route('loans.create', [
                                                'book_id' => $book->id,
                                                'loan_type' => $available > 0 ? 'physical' : 'digital',
                                            ]) }}" class="btn btn-sm btn-outline-primary">
                                                Pinjam
                                            </a>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                                                Habis
                                            </button>
                                        @endif
                                    @endif

                                    <a href="{{ route('books.edit', data_get($book, 'id')) }}" class="btn btn-sm btn-warning">
                                        Edit
                                    </a>


                                    <form action="{{ route('books.destroy', data_get($book, 'id')) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus buku ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                Belum ada data buku yang ditampilkan. Klik <strong>+ Tambah Buku</strong> untuk menambahkan koleksi baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (method_exists($books ?? null, 'links') && $books->hasPages())
        <div class="card-footer bg-white">
            {{ $books->withQueryString()->links() }}
        </div>
    @endif
</div>
@endsection
