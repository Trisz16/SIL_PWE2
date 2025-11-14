<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('id');
            $table->string('full_name')->nullable()->after('username');
            $table->unsignedBigInteger('id_role')->nullable()->after('full_name');
            $table->string('nim')->nullable()->after('id_role');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('nim');
            
            $table->index('nim');
        });

        // Update existing users with default username based on email
        DB::statement('UPDATE users SET username = SUBSTRING_INDEX(email, "@", 1) WHERE username IS NULL');
        DB::statement('UPDATE users SET full_name = name WHERE full_name IS NULL');

        // Now make username and full_name NOT NULL and add unique constraint
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->unique()->change();
            $table->string('full_name')->nullable(false)->change();
            $table->foreign('nim')->references('nim')->on('members')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['nim']);
            $table->dropIndex(['nim']);
            $table->dropColumn(['username', 'full_name', 'id_role', 'nim', 'status']);
        });
    }
};
