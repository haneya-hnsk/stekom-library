<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $search = trim($filters['search'] ?? '');
        $query = Book::query()->with('category');

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        return view('books.index', [
            'books' => $query->orderBy('title')->orderBy('id')->paginate(10),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('books.create', [
            'book' => new Book,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'isbn' => ['nullable', 'string', 'max:255', Rule::unique('books', 'isbn')],
            'digital_url' => ['nullable', 'url:http,https', 'max:2048'],
            'stock_total' => ['required', 'integer', 'min:0'],
            'stock_available' => ['nullable', 'integer', 'min:0', 'lte:stock_total'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated['stock_available'] ??= $validated['stock_total'];

        Book::create($validated);

        return to_route('books.index')->with('success', 'Buku berhasil ditambahkan.');
    }

    public function edit(Book $book): View
    {
        return view('books.edit', [
            'book' => $book,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'isbn' => ['nullable', 'string', 'max:255', Rule::unique('books', 'isbn')->ignore($book)],
            'digital_url' => ['nullable', 'url:http,https', 'max:2048'],
            'stock_total' => ['required', 'integer', 'min:0'],
            'stock_available' => ['required', 'integer', 'min:0', 'lte:stock_total'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $activePhysicalLoans = $book->loans()
            ->where('loan_type', Loan::TYPE_PHYSICAL)
            ->where('status', Loan::STATUS_ACTIVE)
            ->count();

        if ($validated['stock_total'] < $validated['stock_available'] + $activePhysicalLoans) {
            throw ValidationException::withMessages([
                'stock_total' => 'Total stok tidak boleh kurang dari jumlah buku tersedia dan sedang dipinjam.',
            ]);
        }

        if (
            $book->loans()
                ->where('loan_type', Loan::TYPE_DIGITAL)
                ->where('status', Loan::STATUS_ACTIVE)
                ->exists()
            && blank($validated['digital_url'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'digital_url' => 'Tautan buku digital tidak dapat dihapus selama masih ada peminjaman aktif.',
            ]);
        }

        $book->update($validated);

        return to_route('books.index')->with('success', 'Buku berhasil diperbarui.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->loans()->exists()) {
            return to_route('books.index')->with('error', 'Buku yang memiliki riwayat peminjaman tidak dapat dihapus.');
        }

        $book->delete();

        return to_route('books.index')->with('success', 'Buku berhasil dihapus.');
    }
}
