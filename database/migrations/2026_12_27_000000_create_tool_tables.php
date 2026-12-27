<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 10)->default('site'); // stor, site, bengkel
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('photo')->nullable();
            $table->string('kiosk_token', 64)->nullable()->unique();
            $table->timestamps();
            $table->unique(['team_id', 'name']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            // Kod kekal. Inilah yang diukir pada alat, dan ia tidak berubah walaupun tag diganti.
            $table->string('code', 30);
            $table->string('name');
            $table->string('icon', 20)->nullable();
            $table->string('photo')->nullable();
            $table->string('serial')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 10)->default('ready'); // ready, repair, retired
            $table->foreignId('home_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('shelf', 40)->nullable();
            // Tempat terakhir direkod.
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
            $table->unique(['team_id', 'code']);
            $table->index(['team_id', 'status']);
        });

        // Satu alat boleh ada banyak tag (QR, NFC, barkod). Tag boleh diganti, alat tetap sama.
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('value', 120);
            $table->boolean('ours')->default(true); // false: barkod sedia ada pada alat
            $table->timestamps();
            $table->unique(['team_id', 'value']);
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('purpose')->nullable();
            $table->timestamp('taken_at');
            $table->date('due_on');
            $table->timestamp('returned_at')->nullable();
            // Sama dengan item_id selagi belum pulang, kemudian null. Pangkalan data
            // sendiri menghalang satu alat dipinjam dua kali serentak.
            $table->unsignedBigInteger('open_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['team_id', 'returned_at', 'due_on']);
            $table->index(['item_id', 'taken_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 10)->default('active'); // active, taken, cancelled
            $table->timestamps();
            $table->index(['item_id', 'status', 'starts_on']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 12); // taken, returned, moved, handed, broken, fixed
            $table->string('photo')->nullable();
            $table->text('note')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();
            $table->index(['team_id', 'id']);
            $table->index(['item_id', 'id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // "Aku nak lepas ni"
        Schema::create('waits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['item_id', 'user_id']);
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('text');
            $table->string('url')->nullable();
            $table->string('dedupe', 80)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'dedupe']);
        });
    }

    public function down(): void
    {
        foreach (['notices', 'waits', 'comments', 'activities', 'bookings', 'loans', 'tags', 'items', 'locations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
