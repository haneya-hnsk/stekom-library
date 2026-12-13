<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_the_book_catalog(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Katalog & Stok Buku');
    }

    public function test_create_form_displays_the_default_categories(): void
    {
        $this->get(route('books.create'))
            ->assertOk()
            ->assertSeeText('Fiksi')
            ->assertSeeText('Teknologi');
    }

    public function test_book_form_connects_the_reusable_scanner_to_its_code_field(): void
    {
        $this->get(route('books.create'))
            ->assertOk()
            ->assertSee('data-barcode-scanner-trigger', false)
            ->assertSee('data-barcode-target="isbn"', false);
    }

    public function test_catalog_filters_books_by_title_or_author_and_category(): void
    {
        $fiction = Category::factory()->create(['name' => 'Fiction']);
        $reference = Category::factory()->create(['name' => 'Reference']);

        Book::factory()->for($fiction)->create([
            'title' => 'Laravel for Beginners',
            'author' => 'A. Writer',
        ]);
        Book::factory()->for($fiction)->create([
            'title' => 'PHP Handbook',
            'author' => 'B. Writer',
        ]);
        Book::factory()->for($reference)->create([
            'title' => 'Framework Notes',
            'author' => 'Laravel Expert',
        ]);

        $this->get(route('books.index', ['search' => 'Laravel', 'category_id' => $fiction->id]))
            ->assertOk()
            ->assertSeeText('Laravel for Beginners')
            ->assertDontSeeText('PHP Handbook')
            ->assertDontSeeText('Framework Notes');
    }

    public function test_store_creates_a_book_and_defaults_blank_available_stock_to_total(): void
    {
        $category = Category::factory()->create();

        $this->post(route('books.store'), [
            'title' => 'Database Design',
            'author' => 'C. Author',
            'category_id' => $category->id,
            'isbn' => '978-1234567890',
            'stock_total' => 5,
            'stock_available' => '',
            'description' => 'Shelf A2',
        ])
            ->assertRedirectToRoute('books.index');

        $this->assertDatabaseHas('books', [
            'title' => 'Database Design',
            'author' => 'C. Author',
            'category_id' => $category->id,
            'isbn' => '978-1234567890',
            'stock_total' => 5,
            'stock_available' => 5,
            'description' => 'Shelf A2',
        ]);
    }

    public function test_store_rejects_available_stock_greater_than_total(): void
    {
        $response = $this->post(route('books.store'), [
            'title' => 'Invalid Stock',
            'author' => 'D. Author',
            'stock_total' => 2,
            'stock_available' => 3,
        ]);

        $response->assertInvalid([
            'stock_available' => 'less than or equal to 2',
        ]);
        $this->assertDatabaseMissing('books', ['title' => 'Invalid Stock']);
    }

    public function test_store_rejects_an_isbn_that_is_already_in_use(): void
    {
        Book::factory()->create(['isbn' => '978-duplicate']);

        $response = $this->post(route('books.store'), [
            'title' => 'Duplicate ISBN',
            'author' => 'E. Author',
            'isbn' => '978-duplicate',
            'stock_total' => 1,
            'stock_available' => 1,
        ]);

        $response->assertInvalid(['isbn' => 'already been taken']);
        $this->assertDatabaseMissing('books', ['title' => 'Duplicate ISBN']);
    }

    public function test_update_changes_book_details_without_rejecting_its_existing_isbn(): void
    {
        $originalCategory = Category::factory()->create();
        $newCategory = Category::factory()->create();
        $book = Book::factory()->for($originalCategory)->create([
            'title' => 'Old Title',
            'isbn' => '978-unchanged',
        ]);

        $this->put(route('books.update', $book), [
            'title' => 'Updated Title',
            'author' => 'F. Author',
            'category_id' => $newCategory->id,
            'isbn' => '978-unchanged',
            'stock_total' => 4,
            'stock_available' => 3,
            'description' => 'Updated shelf',
        ])
            ->assertRedirectToRoute('books.index');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Updated Title',
            'category_id' => $newCategory->id,
            'isbn' => '978-unchanged',
            'stock_total' => 4,
            'stock_available' => 3,
            'description' => 'Updated shelf',
        ]);
    }

    public function test_update_rejects_total_stock_below_available_and_borrowed_copies(): void
    {
        $book = Book::factory()->create([
            'stock_total' => 4,
            'stock_available' => 3,
        ]);
        Loan::factory()->for($book)->create();

        $response = $this->put(route('books.update', $book), [
            'title' => $book->title,
            'author' => $book->author,
            'category_id' => '',
            'isbn' => '',
            'digital_url' => '',
            'stock_total' => 3,
            'stock_available' => 3,
            'description' => '',
        ]);

        $response->assertInvalid([
            'stock_total' => 'Total stok tidak boleh kurang',
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'stock_total' => 4,
            'stock_available' => 3,
        ]);
    }

    public function test_destroy_removes_the_book(): void
    {
        $book = Book::factory()->create();

        $this->delete(route('books.destroy', $book))
            ->assertRedirectToRoute('books.index');

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_destroy_preserves_a_book_with_loan_history(): void
    {
        $book = Book::factory()->create();
        Loan::factory()->for($book)->create();

        $this->delete(route('books.destroy', $book))
            ->assertRedirectToRoute('books.index')
            ->assertSessionHas('error', 'Buku yang memiliki riwayat peminjaman tidak dapat dihapus.');

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
