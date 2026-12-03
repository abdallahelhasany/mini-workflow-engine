<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('color', 20)->default('slate');
            $table->boolean('is_initial')->default(false);
            $table->boolean('is_final')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['workflow_id', 'name']);
        });

        Schema::create('workflow_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_state_id')->constrained('workflow_states')->cascadeOnDelete();
            $table->foreignId('to_state_id')->constrained('workflow_states')->cascadeOnDelete();
            $table->string('label', 80);
            $table->boolean('requires_comment')->default(false);
            $table->timestamps();

            // A pair of states can be connected by at most one transition.
            $table->unique(['workflow_id', 'from_state_id', 'to_state_id'], 'transition_pair_unique');
        });

        Schema::create('workflow_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique();
            $table->foreignId('workflow_id')->constrained()->restrictOnDelete();
            $table->foreignId('current_state_id')->constrained('workflow_states')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['workflow_id', 'current_state_id']);
        });

        Schema::create('transition_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_request_id')->constrained()->cascadeOnDelete();
            // Per-request sequence number: the unique key below makes it impossible
            // for two concurrent transitions to both be recorded as step N.
            $table->unsignedInteger('sequence');
            $table->foreignId('transition_id')->nullable()->constrained('workflow_transitions')->nullOnDelete();
            $table->foreignId('from_state_id')->nullable()->constrained('workflow_states')->nullOnDelete();
            $table->foreignId('to_state_id')->nullable()->constrained('workflow_states')->nullOnDelete();
            // Names are snapshotted so history stays readable if a state is ever renamed.
            $table->string('from_state_name', 80)->nullable();
            $table->string('to_state_name', 80);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['workflow_request_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transition_logs');
        Schema::dropIfExists('workflow_requests');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_states');
        Schema::dropIfExists('workflows');
    }
};
