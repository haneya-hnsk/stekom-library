@extends('layouts.app')

@section('title', 'Edit Buku')

@section('content')
<div class="mb-4">
    <a href="{{ route('books.index') }}" class="text-decoration-none small">&larr; Kembali ke Katalog</a>
    <h1 class="h3 mt-1 mb-0">Edit Buku: {{ $book->title }}</h1>
</div>

<div class="card card-soft">
    <div class="card-body">
        <form action="{{ route('books.update', data_get($book, 'id')) }}" method="POST">
            @csrf
            @method('PUT')
            @include('books._form')
        </form>
    </div>
</div>
@endsection
