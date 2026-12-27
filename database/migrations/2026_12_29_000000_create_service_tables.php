<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bacaan meter jam. Kosong bermaksud alat ni tak diservis ikut jam.
        Schema::table('items', fn (Blueprint $table) => $table->unsignedInteger('meter')->nullable());

        Schema::create('service_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('every')->nullable();
            $table->string('unit', 5)->default('month'); // day, week, month, year
            $table->unsignedInteger('every_hours')->nullable();
            $table->date('last_on');
            $table->unsignedInteger('last_hours')->nullable();
            $table->date('due_on')->nullable();
            $table->unsignedInteger('due_hours')->nullable();
            $table->boolean('block')->default(false); // tak boleh dipinjam kalau lewat servis
            $table->string('told', 5)->nullable(); // soon, due
            $table->date('told_on')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'block']);
            $table->index(['team_id', 'due_on']);
        });

        Schema::create('service_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('work');
            $table->date('done_on');
            $table->unsignedInteger('hours')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('vendor', 80)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'done_on']);
            $table->index(['team_id', 'done_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_logs');
        Schema::dropIfExists('service_plans');
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('meter'));
    }
};
