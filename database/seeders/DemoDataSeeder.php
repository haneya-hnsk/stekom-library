<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [];

            foreach (['Fiksi', 'Pendidikan', 'Referensi', 'Teknologi'] as $name) {
                $categories[$name] = Category::query()->firstOrCreate(['name' => $name]);
            }

            $bookData = [
                [
                    'isbn' => 'DEMO-BOOK-001',
                    'title' => 'Panduan Praktis Pengembangan Web',
                    'author' => 'Raka Pratama',
                    'category' => 'Teknologi',
                    'stock_total' => 6,
                    'digital_url' => null,
                    'description' => 'Contoh buku fisik untuk peminjaman dan stok.',
                ],
                [
                    'isbn' => 'DEMO-BOOK-002',
                    'title' => 'Pengantar Basis Data',
                    'author' => 'Maya Larasati',
                    'category' => 'Pendidikan',
                    'stock_total' => 4,
                    'digital_url' => null,
                    'description' => 'Contoh buku pendidikan dengan barcode.',
                ],
                [
                    'isbn' => 'DEMO-BOOK-003',
                    'title' => 'Algoritma untuk Pemula',
                    'author' => 'Dimas Wicaksono',
                    'category' => 'Teknologi',
                    'stock_total' => 5,
                    'digital_url' => 'https://example.test/ebooks/algoritma',
                    'description' => 'Contoh buku yang tersedia dalam format digital.',
                ],
                [
                    'isbn' => 'DEMO-BOOK-004',
                    'title' => 'Koleksi Cerita Nusantara',
                    'author' => 'Sari Puspita',
                    'category' => 'Fiksi',
                    'stock_total' => 3,
                    'digital_url' => null,
                    'description' => 'Contoh buku fiksi.',
                ],
                [
                    'isbn' => 'DEMO-BOOK-005',
                    'title' => 'Referensi Sistem Informasi',
                    'author' => 'Nadia Putri',
                    'category' => 'Referensi',
                    'stock_total' => 2,
                    'digital_url' => 'https://example.test/ebooks/sistem-informasi',
                    'description' => 'Contoh referensi dengan tautan digital.',
                ],
            ];

            $books = [];

            foreach ($bookData as $data) {
                $books[$data['isbn']] = Book::query()->firstOrCreate(
                    ['isbn' => $data['isbn']],
                    [
                        'title' => $data['title'],
                        'author' => $data['author'],
                        'category_id' => $categories[$data['category']]->id,
                        'stock_total' => $data['stock_total'],
                        'stock_available' => $data['stock_total'],
                        'digital_url' => $data['digital_url'],
                        'description' => $data['description'],
                    ],
                );
            }

            $loanData = [
                [
                    'book_isbn' => 'DEMO-BOOK-001',
                    'borrower_name' => 'Alya Demo',
                    'borrower_identifier' => 'DEMO-STU-001',
                    'loan_type' => Loan::TYPE_PHYSICAL,
                    'status' => Loan::STATUS_ACTIVE,
                    'borrowed_days_ago' => 3,
                ],
                [
                    'book_isbn' => 'DEMO-BOOK-001',
                    'borrower_name' => 'Bima Demo',
                    'borrower_identifier' => 'DEMO-STU-002',
                    'loan_type' => Loan::TYPE_PHYSICAL,
                    'status' => Loan::STATUS_ACTIVE,
                    'borrowed_days_ago' => 7,
                ],
                [
                    'book_isbn' => 'DEMO-BOOK-002',
                    'borrower_name' => 'Citra Demo',
                    'borrower_identifier' => 'DEMO-STU-003',
                    'loan_type' => Loan::TYPE_PHYSICAL,
                    'status' => Loan::STATUS_ACTIVE,
                    'borrowed_days_ago' => 12,
                ],
                [
                    'book_isbn' => 'DEMO-BOOK-003',
                    'borrower_name' => 'Dani Demo',
                    'borrower_identifier' => 'DEMO-STU-004',
                    'loan_type' => Loan::TYPE_DIGITAL,
                    'status' => Loan::STATUS_ACTIVE,
                    'borrowed_days_ago' => 4,
                ],
                [
                    'book_isbn' => 'DEMO-BOOK-005',
                    'borrower_name' => 'Eka Demo',
                    'borrower_identifier' => 'DEMO-STU-005',
                    'loan_type' => Loan::TYPE_DIGITAL,
                    'status' => Loan::STATUS_ACTIVE,
                    'borrowed_days_ago' => 1,
                ],
                [
                    'book_isbn' => 'DEMO-BOOK-004',
                    'borrower_name' => 'Fajar Demo',
                    'borrower_identifier' => 'DEMO-STU-006',
                    'loan_type' => Loan::TYPE_PHYSICAL,
                    'status' => Loan::STATUS_RETURNED,
                    'borrowed_days_ago' => 20,
                    'returned_days_ago' => 5,
                ],
            ];

            foreach ($loanData as $data) {
                $borrowedAt = now()->subDays($data['borrowed_days_ago']);
                $loan = Loan::query()->firstOrCreate(
                    ['borrower_identifier' => $data['borrower_identifier']],
                    [
                        'book_id' => $books[$data['book_isbn']]->id,
                        'borrower_name' => $data['borrower_name'],
                        'loan_type' => $data['loan_type'],
                        'status' => $data['status'],
                        'borrowed_at' => $borrowedAt,
                        'due_at' => $borrowedAt->copy()->addDays(14),
                        'returned_at' => isset($data['returned_days_ago'])
                            ? now()->subDays($data['returned_days_ago'])
                            : null,
                    ],
                );

                if (
                    $loan->wasRecentlyCreated
                    && $loan->loan_type === Loan::TYPE_PHYSICAL
                    && $loan->status === Loan::STATUS_ACTIVE
                ) {
                    $decremented = Book::query()
                        ->whereKey($loan->book_id)
                        ->where('stock_available', '>', 0)
                        ->decrement('stock_available');

                    if ($decremented !== 1) {
                        throw new \RuntimeException(
                            "Cannot create demo loan because book {$data['book_isbn']} has no available stock.",
                        );
                    }
                }
            }
        });
    }
}
