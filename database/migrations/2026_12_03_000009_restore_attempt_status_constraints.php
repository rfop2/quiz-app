<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->applyStatusConstraints();
    }

    public function down(): void
    {
        $this->applyStatusConstraints();
    }

    private function applyStatusConstraints(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->enum('status', ['in_progress', 'finished'])
                ->default('in_progress')
                ->change();
            $table->enum('notification_status', ['pending', 'sent', 'failed'])
                ->default('pending')
                ->change();
        });
    }
};
