<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\WindowDepartment\App\Models\Department;

return new class extends Migration{

    /**
     * WindowDepartment module - Cập nhật bảng users
     *
     *
     */
    /**
     * Run the migrations.
     */
    public function up()
    : void{
        Schema::table('users', function (Blueprint $table){
            $table->string('phone')
                  ->nullable()
                  ->unique();
            $table->foreignIdFor(Department::class)
                  ->nullable()
                  ->comment('Khóa ngoại đến bảng phòng ban')
                  ->constrained();
            $table->enum('role', ['admin', 'staff'])
                  ->default('staff');
            $table->boolean('is_active')
                  ->default(TRUE)
                  ->comment('Trạng thái hoạt động');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    : void{
        Schema::table('users', function (Blueprint $table){
            $table->dropColumn('phone');
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
            $table->dropColumn('role');
            $table->dropColumn('is_active');
        });
    }
};
