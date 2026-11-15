<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title', 60)->default('')->after('role');
            $table->string('id_number', 20)->default('')->after('job_title');
            $table->string('address', 120)->default('')->after('id_number');
            $table->string('payout_type', 20)->default('bank')->after('address');
            $table->string('bank_name', 60)->default('بنك فلسطين')->after('payout_type');
            $table->string('bank_account', 40)->default('')->after('bank_name');
            $table->string('bank_iban', 40)->default('')->after('bank_account');
            $table->string('wallet_number', 20)->default('')->after('bank_iban');
            $table->decimal('base_salary', 10, 2)->default(0)->after('wallet_number');
            $table->string('start_date', 10)->default('')->after('base_salary');
            $table->text('notes')->nullable()->after('start_date');
            $table->boolean('active')->default(true)->after('notes');
            $table->string('avatar')->nullable()->after('active');
            $table->boolean('perm_dist')->default(false)->after('avatar');
            $table->unsignedBigInteger('department_id')->nullable()->after('perm_dist');
            $table->unsignedBigInteger('manager_id')->nullable()->after('department_id');
            $table->unsignedBigInteger('role_id')->nullable()->after('manager_id');
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['job_title','id_number','address','payout_type','bank_name','bank_account','bank_iban','wallet_number','base_salary','start_date','notes','active','avatar','perm_dist','department_id','manager_id','role_id']);
        });
    }
};
