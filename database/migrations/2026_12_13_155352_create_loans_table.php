<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->string('borrower_name');
            $table->string('borrower_identifier', 64)->index();
            $table->string('loan_type', 16);
            $table->string('status', 16)->default('active');
            $table->timestamp('borrowed_at');
            $table->timestamp('due_at')->index();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->index(['loan_type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
