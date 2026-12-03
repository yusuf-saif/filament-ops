<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('laravel-ops.connection'))->create('ops_check_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('check_id')->index();
            $table->string('status')->index();
            $table->text('summary');
            $table->text('guidance')->nullable();
            $table->json('metadata')->nullable();
            $table->float('duration_ms')->nullable();
            $table->timestamp('checked_at')->index();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection(config('laravel-ops.connection'))->dropIfExists('ops_check_runs');
    }
};
