<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('notes', 500)->nullable();
            $table->string('tag', 40)->unique(); // nilai QR pada kotak set
            $table->timestamps();
            $table->unique(['team_id', 'name']);
        });

        Schema::create('item_kit', function (Blueprint $table) {
            $table->foreignId('kit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->primary(['kit_id', 'item_id']);
        });

        // Pinjaman tahu ia diambil sebagai set, supaya boleh dipulangkan sekali gus.
        Schema::table('loans', fn (Blueprint $table) => $table->foreignId('kit_id')->nullable()->constrained()->nullOnDelete());

        // Satu set jadi satu cerita dalam suapan aktiviti: yang pertama ada kit_size, yang lain ikut lead_id.
        Schema::table('activities', function (Blueprint $table) {
            $table->string('kit', 80)->nullable();
            $table->unsignedSmallInteger('kit_size')->nullable();
            $table->foreignId('lead_id')->nullable()->constrained('activities')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lead_id');
            $table->dropColumn(['kit', 'kit_size']);
        });
        Schema::table('loans', fn (Blueprint $table) => $table->dropConstrainedForeignId('kit_id'));
        Schema::dropIfExists('item_kit');
        Schema::dropIfExists('kits');
    }
};
