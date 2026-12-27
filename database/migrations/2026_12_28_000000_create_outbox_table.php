<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Meta wajibkan persetujuan dulu, jadi WhatsApp bermula tutup.
            $table->boolean('wa_on')->default(false);
            $table->timestamp('wa_stopped_at')->nullable(); // dia sendiri balas BERHENTI
            $table->boolean('mail_on')->default(true);
        });

        Schema::create('outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 5); // wa, mail
            $table->string('kind', 10); // pulang, lewat, minta, sedia, ujian
            $table->string('to');
            $table->text('data');
            $table->string('dedupe', 80)->nullable();
            $table->string('status', 10)->default('queued'); // queued, sending, sent, delivered, read, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_at')->nullable();
            $table->string('external_id', 191)->nullable()->index();
            $table->string('error')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'channel', 'dedupe']);
            $table->index(['status', 'next_at']);
            $table->index(['team_id', 'id']);
            $table->index(['channel', 'to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['wa_on', 'wa_stopped_at', 'mail_on']));
    }
};
