<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_import_tasks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id')->index();
            $table->string('filename');
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->timestamps();
        });

        Schema::create('device_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('device_import_tasks')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('hostname');
            $table->string('display')->nullable();
            $table->string('snmp_version', 16)->default('default');
            $table->unsignedInteger('poller_group')->default(0);
            $table->boolean('force_add')->default(false);
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('device_id')->nullable();
            $table->string('message', 500)->nullable();
            $table->timestamps();

            $table->index(['task_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_import_rows');
        Schema::dropIfExists('device_import_tasks');
    }
};
