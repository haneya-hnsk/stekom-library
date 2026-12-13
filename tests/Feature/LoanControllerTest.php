<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_shows_physical_scanner_and_digital_books(): void
    {
        Book::factory()->create([
            'title' => 'Digital Reference',
            'digital_url' => 'https://library.example.test/digital-reference',
        ]);

        $this->get(route('loans.create'))
            ->assertOk()
            ->assertSeeText('Pinjam Buku')
            ->assertSee('data-barcode-target="book_code"', false)
            ->assertSeeText('Digital Reference');
    }

    public function test_scanning_a_physical_book_creates_a_fourteen_day_loan_and_decreases_stock(): void
    {
        $this->travelTo('2026-03-01 09:00:00');
        $book = Book::factory()->create([
            'isbn' => 'LIB-BOOK-001',
            'stock_total' => 2,
            'stock_available' => 2,
        ]);

        $this->post(route('loans.store'), [
            'borrower_name' => 'Alex Reader',
            'borrower_identifier' => 'STU-001',
            'loan_type' => Loan::TYPE_PHYSICAL,
            'book_code' => 'LIB-BOOK-001',
        ])
            ->assertRedirectToRoute('loans.index')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('loans', [
            'book_id' => $book->id,
            'borrower_identifier' => 'STU-001',
            'loan_type' => Loan::TYPE_PHYSICAL,
            'status' => Loan::STATUS_ACTIVE,
            'borrowed_at' => '2026-03-01 09:00:00',
            'due_at' => '2026-03-15 09:00:00',
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'stock_available' => 1,
        ]);
    }

    public function test_physical_checkout_rejects_a_book_with_no_available_stock(): void
    {
        $book = Book::factory()->create([
            'isbn' => 'LIB-BOOK-EMPTY',
            'stock_total' => 1,
            'stock_available' => 0,
        ]);

        $this->post(route('loans.store'), [
            'borrower_name' => 'Alex Reader',
            'borrower_identifier' => 'STU-002',
            'loan_type' => Loan::TYPE_PHYSICAL,
            'book_code' => 'LIB-BOOK-EMPTY',
        ])
            ->assertInvalid([
                'book_code' => 'Tidak ada stok fisik buku yang tersedia.',
            ]);

        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'stock_available' => 0,
        ]);
    }

    public function test_digital_checkout_does_not_change_physical_stock(): void
    {
        $book = Book::factory()->create([
            'digital_url' => 'https://library.example.test/ebook',
            'stock_total' => 3,
            'stock_available' => 1,
        ]);

        $this->post(route('loans.store'), [
            'borrower_name' => 'Digital Reader',
            'borrower_identifier' => 'STU-003',
            'loan_type' => Loan::TYPE_DIGITAL,
            'book_id' => $book->id,
        ])
            ->assertRedirectToRoute('loans.index')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('loans', [
            'book_id' => $book->id,
            'loan_type' => Loan::TYPE_DIGITAL,
            'status' => Loan::STATUS_ACTIVE,
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'stock_available' => 1,
        ]);
    }

    public function test_digital_checkout_rejects_a_book_without_a_digital_copy(): void
    {
        $book = Book::factory()->create(['digital_url' => null]);

        $this->post(route('loans.store'), [
            'borrower_name' => 'Digital Reader',
            'borrower_identifier' => 'STU-004',
            'loan_type' => Loan::TYPE_DIGITAL,
            'book_id' => $book->id,
        ])
            ->assertInvalid([
                'book_id' => 'Buku ini tidak memiliki salinan digital.',
            ]);

        $this->assertDatabaseCount('loans', 0);
    }

    public function test_returning_a_physical_book_restores_stock_only_once(): void
    {
        $book = Book::factory()->create([
            'stock_total' => 2,
            'stock_available' => 1,
        ]);
        $loan = Loan::factory()->for($book)->create();

        $this->post(route('loans.return', $loan))
            ->assertRedirectToRoute('loans.index')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => Loan::STATUS_RETURNED,
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'stock_available' => 2,
        ]);

        $this->post(route('loans.return', $loan->fresh()))
            ->assertRedirectToRoute('loans.index')
            ->assertSessionHas('error', 'Peminjaman ini sudah ditutup.');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'stock_available' => 2,
        ]);
    }

    public function test_loan_page_displays_stock_and_active_loan_information(): void
    {
        $book = Book::factory()->create([
            'title' => 'Inventory Book',
            'stock_total' => 4,
            'stock_available' => 3,
        ]);
        Loan::factory()->for($book)->create([
            'borrower_name' => 'Casey Borrower',
            'borrower_identifier' => 'STU-005',
        ]);

        $this->get(route('loans.index'))
            ->assertOk()
            ->assertSeeText('Stok Semua Buku')
            ->assertSeeText('Inventory Book')
            ->assertSeeText('Casey Borrower')
            ->assertSeeText('STU-005')
            ->assertSeeText('Kembalikan');
    }
}
