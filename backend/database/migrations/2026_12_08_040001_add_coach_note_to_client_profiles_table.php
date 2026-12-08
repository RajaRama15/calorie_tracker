<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_profiles', function (Blueprint $table): void {
            $table->text('coach_note')->nullable()->after('goal');
            $table->timestamp('coach_note_updated_at')->nullable()->after('coach_note');
        });
    }

    public function down(): void
    {
        Schema::table('client_profiles', function (Blueprint $table): void {
            $table->dropColumn(['coach_note', 'coach_note_updated_at']);
        });
    }
};
