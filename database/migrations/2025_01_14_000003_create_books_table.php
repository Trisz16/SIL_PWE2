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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn')->unique();
            $table->string('title');
            $table->string('writer');
            $table->string('publisher');
            $table->year('publication_year');
            $table->foreignId('id_category')->constrained('categories')->onDelete('cascade');
            $table->integer('stock')->default(0);
            $table->string('location')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('id_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
