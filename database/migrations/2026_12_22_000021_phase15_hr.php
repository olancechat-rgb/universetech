<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 15 — HR Department (employees, attendance, leave, salary components, payroll).
 *
 *   departments / designations          org structure
 *   employees                           staff records (employee_code EMP-0001, photo, bank/bKash, status)
 *   attendance                          one row per employee per day — unique(employee_id, date)
 *   leave_types / leave_requests        leave policy + requests (pending → approved / rejected / cancelled)
 *   salary_components                   allowance / deduction definitions (fixed or % of basic)
 *   employee_salary_components          pivot: which components apply to which employee
 *   payrolls / payroll_items            monthly payroll runs (draft → finalized → paid) + per-employee payslip lines
 *
 * Seeds: 4 leave types, 5 salary components, hr.view + hr.manage permissions → super admin,
 *        accounts_salary_expense setting (payroll voucher mapping — Dr Salary Expense 6010).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 20)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 20)->unique();
            $table->string('name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('nid', 30)->nullable();
            $table->string('address', 255)->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->date('joining_date')->index();
            $table->string('employment_type', 20)->default('full_time')->index(); // full_time | part_time | contract
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_account', 60)->nullable();
            $table->string('bkash_number', 30)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active')->index(); // active | inactive | resigned
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('date')->index();
            $table->string('status', 20)->index(); // present | absent | late | half_day | leave | holiday | weekend
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'date']);
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->unsignedSmallInteger('days_per_year')->default(0);
            $table->boolean('is_paid')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('days', 4, 1)->default(0);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | cancelled
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('admin_note', 255)->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
        });

        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 12)->index(); // allowance | deduction
            $table->string('amount_type', 16)->default('fixed'); // fixed | percent_basic
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('employee_salary_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('salary_components')->cascadeOnDelete();
            $table->unique(['employee_id', 'salary_component_id'], 'emp_salary_component_unique');
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique(); // YYYY-MM
            $table->string('title', 150);
            $table->string('status', 12)->default('draft')->index(); // draft | finalized | paid
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('basic', 12, 2)->default(0);
            $table->decimal('total_allowance', 12, 2)->default(0);
            $table->decimal('total_deduction', 12, 2)->default(0);
            $table->decimal('absent_deduction', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('overtime', 12, 2)->default(0);
            $table->decimal('adjustment', 12, 2)->default(0); // + addition / − deduction
            $table->decimal('gross', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2)->default(0);
            $table->json('attendance_snapshot')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 10)->nullable(); // cash | bank | bkash
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['payroll_id', 'employee_id']);
        });

        // ---- seed leave types ----
        $leaveTypes = [
            ['Annual Leave', 15, 1],
            ['Sick Leave', 14, 1],
            ['Casual Leave', 10, 1],
            ['Unpaid Leave', 0, 0],
        ];
        foreach ($leaveTypes as [$name, $days, $paid]) {
            if (! DB::table('leave_types')->where('name', $name)->exists()) {
                DB::table('leave_types')->insert([
                    'name' => $name, 'days_per_year' => $days, 'is_paid' => (bool) $paid, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // ---- seed salary components ----
        $components = [
            ['House Rent', 'allowance', 'percent_basic', 40],
            ['Medical Allowance', 'allowance', 'fixed', 1000],
            ['Transport Allowance', 'allowance', 'fixed', 800],
            ['Income Tax', 'deduction', 'percent_basic', 5],
            ['Provident Fund', 'deduction', 'percent_basic', 5],
        ];
        foreach ($components as [$name, $type, $amountType, $amount]) {
            if (! DB::table('salary_components')->where('name', $name)->exists()) {
                DB::table('salary_components')->insert([
                    'name' => $name, 'type' => $type, 'amount_type' => $amountType, 'amount' => $amount,
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // ---- permissions: hr.view + hr.manage → super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $perms = [
            ['hr.view', 'View employees, departments, attendance, leave and payroll'],
            ['hr.manage', 'Manage employees, attendance, leave, salary components and payroll'],
        ];
        foreach ($perms as [$key, $name]) {
            $pid = DB::table('permissions')->where('key', $key)->value('id');
            if (! $pid) {
                $pid = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => 'hr',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $pid)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $pid]);
            }
        }

        // ---- setting: salary expense account (accounts group) for the payroll voucher ----
        if (! DB::table('settings')->where('key', 'accounts_salary_expense')->exists()) {
            DB::table('settings')->insert([
                'key' => 'accounts_salary_expense',
                'value' => '6010',
                'group' => 'accounts',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('employee_salary_components');
        Schema::dropIfExists('salary_components');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('departments');

        $ids = DB::table('permissions')->whereIn('key', ['hr.view', 'hr.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        DB::table('settings')->whereIn('key', ['accounts_salary_expense'])->delete();
    }
};
