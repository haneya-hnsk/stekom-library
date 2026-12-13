@php
    $isEdit = isset($book) && $book->exists;
@endphp

<div class="row g-3">
    <div class="col-md-8">
        <label for="title" class="form-label">Judul Buku <span class="text-danger">*</span></label>
        <input
            type="text"
            id="title"
            name="title"
            value="{{ old('title', $book->title ?? '') }}"
            class="form-control @error('title') is-invalid @enderror"
            required
        >
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="category_id" class="form-label">Kategori</label>
        <select
            id="category_id"
            name="category_id"
            class="form-select @error('category_id') is-invalid @enderror"
        >
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories ?? [] as $category)
                <option
                    value="{{ $category->id }}"
                    @selected((string) old('category_id', $book->category_id ?? '') === (string) $category->id)
                >
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="author" class="form-label">Penulis <span class="text-danger">*</span></label>
        <input
            type="text"
            id="author"
            name="author"
            value="{{ old('author', $book->author ?? '') }}"
            class="form-control @error('author') is-invalid @enderror"
            required
        >
        @error('author')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="isbn" class="form-label">ISBN / Kode Buku</label>
        <div class="input-group">
            <input
                type="text"
                id="isbn"
                name="isbn"
                value="{{ old('isbn', $book->isbn ?? '') }}"
                class="form-control @error('isbn') is-invalid @enderror"
                placeholder="Opsional, contoh: 978-602-..."
            >
            <x-barcode-scanner target="isbn" label="Pindai Barcode" />
        </div>
        @error('isbn')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="digital_url" class="form-label">Tautan Buku Digital (opsional)</label>
        <input
            type="url"
            id="digital_url"
            name="digital_url"
            value="{{ old('digital_url', $book->digital_url ?? '') }}"
            class="form-control @error('digital_url') is-invalid @enderror"
            placeholder="https://..."
        >
        <div class="form-text">Isi jika buku ini memiliki versi digital yang dapat dipinjam.</div>
        @error('digital_url')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="stock_total" class="form-label">Total Stok <span class="text-danger">*</span></label>
        <input
            type="number"
            id="stock_total"
            name="stock_total"
            min="0"
            value="{{ old('stock_total', $book->stock_total ?? 1) }}"
            class="form-control @error('stock_total') is-invalid @enderror"
            required
        >
        @error('stock_total')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="stock_available" class="form-label">Stok Tersedia</label>
        <input
            type="number"
            id="stock_available"
            name="stock_available"
            min="0"
            value="{{ old('stock_available', $book->stock_available ?? ($book->stock_total ?? 1)) }}"
            class="form-control @error('stock_available') is-invalid @enderror"
        >
        <div class="form-text">
            @if ($isEdit)
                Pastikan stok tersedia tidak melebihi total stok.
            @else
                Bila dikosongkan/disamakan, backend bisa menyetel sama dengan total stok saat buku baru dibuat.
            @endif
        </div>
        @error('stock_available')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Deskripsi / Catatan Lokasi Rak</label>
        <textarea
            id="description"
            name="description"
            rows="3"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Ringkasan singkat atau posisi rak buku..."
        >{{ old('description', $book->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ route('books.index') }}" class="btn btn-outline-secondary">Batal</a>
    <button type="submit" class="btn btn-primary">
        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Buku' }}
    </button>
</div>
