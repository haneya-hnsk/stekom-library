<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(): View
    {
        return view('loans.index', [
            'books' => Book::query()
                ->withCount([
                    'loans as active_physical_loans_count' => function (Builder $query): void {
                        $query->where('loan_type', Loan::TYPE_PHYSICAL)
                            ->where('status', Loan::STATUS_ACTIVE);
                    },
                ])
                ->orderBy('title')
                ->paginate(10, ['*'], 'inventory_page'),
            'loans' => Loan::query()
                ->with('book')
                ->orderByDesc('borrowed_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'loans_page'),
            'totalCopies' => Book::query()->sum('stock_total'),
            'availableCopies' => Book::query()->sum('stock_available'),
            'activePhysicalLoans' => Loan::query()
                ->where('loan_type', Loan::TYPE_PHYSICAL)
                ->where('status', Loan::STATUS_ACTIVE)
                ->count(),
            'activeDigitalLoans' => Loan::query()
                ->where('loan_type', Loan::TYPE_DIGITAL)
                ->where('status', Loan::STATUS_ACTIVE)
                ->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $filters = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'loan_type' => ['nullable', Rule::in([Loan::TYPE_PHYSICAL, Loan::TYPE_DIGITAL])],
        ]);

        return view('loans.create', [
            'physicalBooks' => Book::query()->orderBy('title')->get(),
            'digitalBooks' => Book::query()
                ->whereNotNull('digital_url')
                ->where('digital_url', '!=', '')
                ->orderBy('title')
                ->get(),
            'selectedBookId' => $filters['book_id'] ?? null,
            'selectedLoanType' => $filters['loan_type'] ?? Loan::TYPE_PHYSICAL,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'borrower_name' => ['required', 'string', 'max:255'],
            'borrower_identifier' => ['required', 'string', 'max:64'],
            'loan_type' => ['required', Rule::in([Loan::TYPE_PHYSICAL, Loan::TYPE_DIGITAL])],
            'book_id' => ['nullable', 'required_if:loan_type,digital', 'integer', 'exists:books,id'],
            'book_code' => ['nullable', 'required_without:book_id', 'string', 'max:255', 'exists:books,isbn'],
        ]);

        $borrowedAt = now();
        $dueAt = $borrowedAt->copy()->addDays(14);

        DB::transaction(function () use ($validated, $borrowedAt, $dueAt): void {
            if ($validated['loan_type'] === Loan::TYPE_PHYSICAL) {
                $bookQuery = Book::query();

                if (filled($validated['book_code'] ?? null)) {
                    $bookQuery->where('isbn', $validated['book_code']);
                } else {
                    $bookQuery->whereKey($validated['book_id']);
                }

                $book = $bookQuery->firstOrFail();
                $stockQuery = Book::query()
                    ->whereKey($book->id)
                    ->where('stock_available', '>', 0);

                if (filled($validated['book_code'] ?? null)) {
                    $stockQuery->where('isbn', $validated['book_code']);
                }

                if ($stockQuery->decrement('stock_available') !== 1) {
                    throw ValidationException::withMessages([
                        filled($validated['book_code'] ?? null) ? 'book_code' : 'book_id' => 'Tidak ada stok fisik buku yang tersedia.',
                    ]);
                }
            } else {
                $book = Book::query()->findOrFail($validated['book_id']);

                if (blank($book->digital_url)) {
                    throw ValidationException::withMessages([
                        'book_id' => 'Buku ini tidak memiliki salinan digital.',
                    ]);
                }
            }

            Loan::query()->create([
                'book_id' => $book->id,
                'borrower_name' => $validated['borrower_name'],
                'borrower_identifier' => $validated['borrower_identifier'],
                'loan_type' => $validated['loan_type'],
                'status' => Loan::STATUS_ACTIVE,
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
            ]);
        });

        return to_route('loans.index')->with('success', 'Peminjaman berhasil dibuat. Batas pengembalian adalah 14 hari.');
    }

    public function markReturned(Loan $loan): RedirectResponse
    {
        if ($loan->status !== Loan::STATUS_ACTIVE) {
            return to_route('loans.index')->with('error', 'Peminjaman ini sudah ditutup.');
        }

        DB::transaction(function () use ($loan): void {
            $updated = Loan::query()
                ->whereKey($loan->id)
                ->where('status', Loan::STATUS_ACTIVE)
                ->update([
                    'status' => Loan::STATUS_RETURNED,
                    'returned_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'loan' => 'Peminjaman ini sudah ditutup.',
                ]);
            }

            if ($loan->loan_type === Loan::TYPE_PHYSICAL) {
                Book::query()->whereKey($loan->book_id)->increment('stock_available');
            }
        });

        return to_route('loans.index')->with('success', 'Buku berhasil dikembalikan.');
    }
}
