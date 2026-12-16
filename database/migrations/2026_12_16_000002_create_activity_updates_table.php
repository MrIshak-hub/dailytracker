<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit log of every status change made to an activity.
 *
 * The updater's bio details are copied onto each row ("snapshot") so that the
 * history stays accurate even if the person later changes department, title,
 * or leaves the team.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('activity_date');
            $table->string('status', 16);
            $table->text('remark');

            // Bio snapshot of the person who made the update.
            $table->string('updater_name');
            $table->string('updater_staff_id', 32);
            $table->string('updater_email');
            $table->string('updater_phone', 32)->nullable();
            $table->string('updater_department')->nullable();
            $table->string('updater_job_title')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamps();

            $table->index(['activity_date', 'activity_id']);
            $table->index(['user_id', 'activity_date']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_updates');
    }
};
