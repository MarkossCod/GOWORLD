<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Viagens, participantes, cards (itens) e depósitos do cofrinho. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->char('country', 2);
            $table->string('name', 80)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('people')->default(2);
            $table->decimal('reserve', 5, 2)->default(10);
            $table->char('cur_code', 3)->default('BRL');
            $table->decimal('rate', 12, 4)->nullable();      // R$ por 1 unidade da moeda local
            $table->decimal('goal', 12, 2)->nullable();      // meta fixa; vazia = calculada
            $table->json('done')->nullable();                // tarefas feitas: {"fase-indice": true}
            $table->timestamps();
        });

        Schema::create('trip_user', function (Blueprint $table) {
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10)->default('editor');   // owner | editor | viewer
            $table->timestamps();
            $table->primary(['trip_id', 'user_id']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('kind', 10)->default('place');    // place tour hotel food move shop other
            $table->string('tier', 1)->default('');          // '' S A B C D
            $table->unsignedInteger('position')->default(0);
            $table->string('city', 60)->nullable();
            $table->unsignedSmallInteger('day')->nullable();
            $table->time('time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->string('cur', 5)->default('BRL');        // BRL | LOCAL
            $table->boolean('ok')->default(false);
            $table->string('link', 2000)->nullable();
            $table->string('buy', 2000)->nullable();
            $table->boolean('onsite')->default(false);
            $table->string('buy_note', 160)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['trip_id', 'tier', 'position']);
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('who', 40)->nullable();
            $table->date('date');
            $table->string('note', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('items');
        Schema::dropIfExists('trip_user');
        Schema::dropIfExists('trips');
    }
};
