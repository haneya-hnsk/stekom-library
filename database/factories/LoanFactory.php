<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'borrower_name' => fake()->name(),
            'borrower_identifier' => fake()->unique()->numerify('S########'),
            'loan_type' => Loan::TYPE_PHYSICAL,
            'status' => Loan::STATUS_ACTIVE,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(14),
            'returned_at' => null,
        ];
    }
}
