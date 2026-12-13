<?php

namespace Tests\Feature;

use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_adds_reusable_book_and_loan_samples(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('books', 5);
        $this->assertDatabaseCount('loans', 6);
        $this->assertDatabaseHas('books', [
            'isbn' => 'DEMO-BOOK-003',
            'digital_url' => 'https://example.test/ebooks/algoritma',
        ]);
        $this->assertDatabaseHas('loans', [
            'borrower_identifier' => 'DEMO-STU-001',
            'loan_type' => Loan::TYPE_PHYSICAL,
            'status' => Loan::STATUS_ACTIVE,
        ]);
        $this->assertDatabaseHas('books', [
            'isbn' => 'DEMO-BOOK-001',
            'stock_total' => 6,
            'stock_available' => 4,
        ]);
    }
}
