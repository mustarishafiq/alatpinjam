<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu tempahan set ialah satu tempahan bagi setiap alat, diikat dengan batch yang sama.
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('kit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch', 26)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kit_id');
            $table->dropIndex(['batch']);
            $table->dropColumn('batch');
        });
    }
};
