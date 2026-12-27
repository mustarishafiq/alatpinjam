<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Berasingan daripada status, supaya alat rosak yang hilang masih rosak bila dijumpai.
        Schema::table('items', fn (Blueprint $table) => $table->timestamp('lost_at')->nullable());

        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('place'); // nama masa audit, kekal walaupun tempat dipadam
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('closed_at')->nullable();
            // Sama dengan location_id selagi belum tamat, jadi satu tempat hanya ada satu audit terbuka.
            $table->unsignedBigInteger('open_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['team_id', 'id']);
        });

        Schema::create('audit_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->boolean('expected')->default(true);
            $table->timestamp('found_at')->nullable();
            $table->string('result', 10)->nullable(); // found, extra, missing, out, moved
            $table->string('was')->nullable(); // tempat asal atau peminjam masa audit ditamatkan
            $table->unique(['audit_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_rows');
        Schema::dropIfExists('audits');
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('lost_at'));
    }
};
