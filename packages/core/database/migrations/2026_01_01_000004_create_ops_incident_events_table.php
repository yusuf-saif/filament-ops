<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('laravel-ops.connection'))->create('ops_incident_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_id')->constrained('ops_incidents')->cascadeOnDelete();
            $table->string('type')->index();
            $table->string('actor_type')->nullable();
            $table->string('actor_id')->nullable();
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::connection(config('laravel-ops.connection'))->dropIfExists('ops_incident_events');
    }
};
