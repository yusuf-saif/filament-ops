<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('laravel-ops.connection'))->create('ops_signals', function (Blueprint $table): void {
            $table->id();
            $table->string('source')->index();
            $table->string('severity')->index();
            $table->string('fingerprint')->index();
            $table->string('title');
            $table->text('summary');
            $table->json('context')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection(config('laravel-ops.connection'))->dropIfExists('ops_signals');
    }
};
