<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('legal_acceptances')) {
            Schema::create('legal_acceptances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('facility_id')->nullable()->index();
                $table->string('document', 40);          // baa, terms, privacy
                $table->string('version', 40);
                $table->string('signer_name', 120);
                $table->string('signer_title', 120)->nullable();
                $table->string('organization', 190)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('accepted_at');
                $table->timestamps();
                $table->index(['user_id', 'document', 'version']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_acceptances');
    }
};
