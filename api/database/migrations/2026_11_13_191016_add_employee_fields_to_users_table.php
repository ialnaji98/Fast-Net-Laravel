<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title', 60)->default('');
            $table->string('id_number', 20)->default('');
            $table->string('address', 120)->default('');
            $table->string('payout_type', 20)->default('bank');
            $table->string('bank_name', 60)->default('بنك فلسطين');
            $table->string('bank_account', 40)->default('');
            $table->string('bank_iban', 40)->default('');
            $table->string('wallet_number', 20)->default('');
            $table->decimal('base_salary', 10, 2)->default(0);
            $table->string('start_date', 10)->default('');
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->string('avatar')->nullable();
            $table->boolean('perm_dist')->default(false);
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['job_title','id_number','address','payout_type','bank_name','bank_account','bank_iban','wallet_number','base_salary','start_date','notes','active','avatar','perm_dist','department_id','manager_id','role_id']);
        });
    }
};
