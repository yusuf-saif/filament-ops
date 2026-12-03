<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('laravel-ops.connection'))->create('ops_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('fingerprint')->index();
            $table->string('source')->index();
            $table->string('check_id')->nullable()->index();
            $table->string('severity')->index();
            $table->string('status')->index();
            $table->string('title');
            $table->text('summary');
            $table->text('guidance')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedInteger('occurrence_count')->default(1);
            $table->string('acknowledged_by')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->string('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamp('first_seen_at')->index();
            $table->timestamp('last_seen_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection(config('laravel-ops.connection'))->dropIfExists('ops_incidents');
    }
};
