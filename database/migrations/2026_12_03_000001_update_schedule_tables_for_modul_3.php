<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('schedule_batches', function (Blueprint $table) {
            $table->date('schedule_date')->nullable()->change();
            $table->string('title')->after('id');
            $table->date('start_date')->after('title');
            $table->date('end_date')->after('start_date');
            $table->string('status', 20)->default('draft')->after('end_date');
            $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->after('created_by');
        });

        Schema::table('schedule_assignments', function (Blueprint $table) {
            $table->string('notes', 255)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('schedule_assignments', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::table('schedule_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['title', 'start_date', 'end_date', 'status', 'published_at']);
        });
    }
};
