<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_admin', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('akun_id')->index();
            $table->string('aksi', 15);
            $table->string('model', 40);
            $table->unsignedBigInteger('model_id');
            $table->json('perubahan');
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['model', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_admin');
    }
};
