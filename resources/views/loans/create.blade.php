@extends('layouts.app')

@section('title', 'Pinjam Buku')

@section('content')
@php
    $loanType = old('loan_type', $selectedLoanType);
    $bookId = old('book_id', $selectedBookId);
@endphp

<div class="mb-4">
    <a href="{{ route('loans.index') }}" class="text-decoration-none small">&larr; Kembali ke Peminjaman</a>
    <h1 class="h3 mt-1 mb-0">Pinjam Buku</h1>
</div>

<div class="card card-soft">
    <div class="card-body">
        <form action="{{ route('loans.store') }}" method="POST" data-loan-form>
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="borrower_name" class="form-label">Nama Peminjam <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="borrower_name"
                        name="borrower_name"
                        value="{{ old('borrower_name') }}"
                        class="form-control @error('borrower_name') is-invalid @enderror"
                        required
                    >
                    @error('borrower_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="borrower_identifier" class="form-label">NIM / ID Peminjam <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="borrower_identifier"
                        name="borrower_identifier"
                        value="{{ old('borrower_identifier') }}"
                        class="form-control @error('borrower_identifier') is-invalid @enderror"
                        maxlength="64"
                        required
                    >
                    @error('borrower_identifier')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="loan_type" class="form-label">Jenis Peminjaman <span class="text-danger">*</span></label>
                    <select id="loan_type" name="loan_type" class="form-select" data-loan-type required>
                        <option value="physical" @selected($loanType === 'physical')>Buku fisik</option>
                        <option value="digital" @selected($loanType === 'digital')>Buku digital</option>
                    </select>
                </div>

                <div class="col-12" data-loan-physical @if ($loanType !== 'physical') hidden @endif>
                    <label for="physical_book_id" class="form-label">Pilih buku fisik</label>
                    <select
                        id="physical_book_id"
                        name="book_id"
                        class="form-select @error('book_id') is-invalid @enderror"
                        data-loan-physical-book
                        @disabled($loanType !== 'physical')
                        @required($loanType === 'physical' && !old('book_code'))
                    >
                        <option value="">Pilih buku atau pindai barcode</option>
                        @foreach ($physicalBooks as $book)
                            <option value="{{ $book->id }}" @selected((string) $bookId === (string) $book->id)>
                                {{ $book->title }} — {{ $book->stock_available }} dari {{ $book->stock_total }} tersedia
                            </option>
                        @endforeach
                    </select>

                    <label for="book_code" class="form-label mt-3">Barcode buku (opsional jika memilih dari daftar)</label>
                    <div class="input-group">
                        <input
                            type="text"
                            id="book_code"
                            name="book_code"
                            value="{{ old('book_code') }}"
                            class="form-control @error('book_code') is-invalid @enderror"
                            placeholder="Pindai kode yang terdaftar pada buku"
                            data-loan-physical-code
                            @disabled($loanType !== 'physical')
                            @required($loanType === 'physical' && !$bookId)
                        >
                        <x-barcode-scanner target="book_code" label="Pindai Barcode" />
                    </div>
                    @error('book_code')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @error('book_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Peminjaman fisik mengurangi stok tersedia satu unit. Barcode dapat dipindai atau buku dipilih dari daftar.</div>
                </div>

                <div class="col-12" data-loan-digital @if ($loanType !== 'digital') hidden @endif>
                    <label for="digital_book_id" class="form-label">Pilih buku digital <span class="text-danger">*</span></label>
                    <select
                        id="digital_book_id"
                        name="book_id"
                        class="form-select @error('book_id') is-invalid @enderror"
                        data-loan-digital-book
                        @disabled($loanType !== 'digital')
                        @required($loanType === 'digital')
                    >
                        <option value="">Pilih buku digital</option>
                        @foreach ($digitalBooks as $book)
                            <option value="{{ $book->id }}" @selected((string) $bookId === (string) $book->id)>
                                {{ $book->title }} — {{ $book->author }}
                            </option>
                        @endforeach
                    </select>
                    @error('book_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Tautan akses buku digital ditampilkan pada peminjaman aktif.</div>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-0">
                Masa peminjaman ditetapkan otomatis selama maksimal 14 hari. Tanggal kembali tidak dapat diubah pada formulir ini.
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Peminjaman</button>
            </div>
        </form>
    </div>
</div>
@endsection
