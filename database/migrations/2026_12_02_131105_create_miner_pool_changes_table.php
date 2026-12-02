<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('miner_pool_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('miner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('old_pool_url', 255);
            $table->string('new_pool_url', 255);
            $table->string('ip_address', 45);
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['miner_id', 'changed_at']);
            $table->index(['user_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('miner_pool_changes');
    }
};
