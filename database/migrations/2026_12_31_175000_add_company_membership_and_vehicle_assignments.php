<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->string('company_membership_status')->nullable()->after('company_id');
            $table->index(['company_id', 'company_membership_status']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('assigned_driver_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_driver_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'company_membership_status']);
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn('company_membership_status');
        });
    }
};
