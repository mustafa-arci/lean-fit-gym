<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('timezone', 80);
            $table->string('currency', 8);
        });
        DB::table('settings')->insert(['id' => 1, 'name' => 'Lean Fit Gym', 'timezone' => 'Asia/Karachi', 'currency' => 'PKR']);

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->unsignedInteger('days');
            $table->unsignedBigInteger('price');
        });
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->string('phone', 40)->nullable();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->index();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('trainer');
            $table->json('permissions')->nullable();
            $table->foreignId('member_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->date('month');
            $table->date('measured_on');
            $table->decimal('weight', 6, 2);
            $table->decimal('height', 6, 2)->nullable();
            $table->decimal('waist', 6, 2)->nullable();
            $table->string('notes', 500)->nullable();
            $table->unique(['member_id', 'month']);
        });
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->date('visited_on')->index();
            $table->timestamp('arrived_at');
            $table->string('method', 12);
            $table->unique(['member_id', 'visited_on']);
        });
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('type', 15);
            $table->string('code', 20)->nullable()->unique();
        });
        DB::table('accounts')->insert([
            ['name' => 'Cash on hand', 'type' => 'cash', 'code' => 'cash'],
            ['name' => 'Main bank account', 'type' => 'bank', 'code' => 'bank'],
            ['name' => 'Membership income', 'type' => 'income', 'code' => 'membership'],
            ['name' => 'Other income', 'type' => 'income', 'code' => null],
            ['name' => 'Operating expenses', 'type' => 'expense', 'code' => null],
            ['name' => 'Owner capital', 'type' => 'capital', 'code' => null],
        ]);
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->date('paid_on')->index();
        });
        Schema::create('ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debit_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('credit_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->unsignedBigInteger('amount');
            $table->date('posted_on')->index();
            $table->string('note', 200)->nullable();
        });
        Schema::create('training', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained('users')->restrictOnDelete();
            $table->date('day')->index();
            $table->string('activity', 100);
            $table->string('activity_key', 100);
            $table->string('selected_by', 20);
            $table->unique(['member_id', 'day', 'activity_key']);
        });
    }

    public function down(): void
    {
        foreach (['training', 'ledger', 'payments', 'accounts', 'visits', 'measurements'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['member_id']);
            $table->dropConstrainedForeignId('member_id');
            $table->dropColumn(['role', 'permissions']);
        });
        Schema::dropIfExists('members');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('settings');
    }
};
