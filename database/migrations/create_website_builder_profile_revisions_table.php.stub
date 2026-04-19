<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_builder_profile_revisions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')
                ->constrained('website_builder_profiles')
                ->cascadeOnDelete();
            $table->string('branch_name')->index();
            $table->json('parents')->nullable();
            $table->string('message')->default('Profile update');
            $table->json('actor')->nullable();
            $table->json('change_summary')->nullable();
            $table->string('tree_hash', 64)->index();
            $table->json('tree');
            $table->timestamps();

            $table->index(['profile_id', 'branch_name', 'created_at'], 'wb_profile_revisions_profile_branch_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_builder_profile_revisions');
    }
};

