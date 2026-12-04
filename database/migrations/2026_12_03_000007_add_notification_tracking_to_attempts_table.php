<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->enum('notification_state', [
                'pending',
                'sent',
                'failed',
            ])->default('pending');
            $table->text('notification_error')->nullable();
            $table->timestamp('notification_sent_at')->nullable();
        });

        DB::table('attempts')
            ->where('notification_status', true)
            ->update(['notification_state' => 'sent']);

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn('notification_status');
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->renameColumn('notification_state', 'notification_status');
        });
    }

    public function down(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->boolean('notification_delivered')->default(false);
        });

        DB::table('attempts')
            ->where('notification_status', 'sent')
            ->update(['notification_delivered' => true]);

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn([
                'notification_status',
                'notification_error',
                'notification_sent_at',
            ]);
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->renameColumn('notification_delivered', 'notification_status');
        });
    }
};
