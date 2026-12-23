<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 120);
            $table->string('gender', 20);
            $table->string('class');
            $table->date('date_of_birth')->nullable();
            // Encrypted by the model.
            $table->text('aadhaar_number')->nullable();
            $table->string('category', 20)->nullable();
            $table->string('religion', 20)->nullable();
            $table->string('previous_school', 160)->nullable();
            $table->string('previous_class')->nullable();
            $table->string('leaving_reason');
            $table->decimal('total_marks', 8, 2)->nullable();
            $table->decimal('obtained_marks', 8, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->string('father_name', 120);
            $table->string('mother_name', 120);
            $table->string('father_mobile', 10);
            $table->string('mother_mobile', 10)->nullable();
            $table->string('father_occupation', 120)->nullable();
            $table->string('mother_occupation', 120)->nullable();
            $table->string('father_qualification', 120)->nullable();
            $table->string('mother_qualification', 120)->nullable();
            $table->string('family_income', 60)->nullable();
            // Encrypted by the model.
            $table->text('medical_history')->nullable();
            $table->string('alternate_contact', 10)->nullable();
            $table->string('address')->nullable();
            // Paths on the private "local" disk; never public.
            $table->string('photo_path', 120)->nullable();
            $table->string('dmc_path', 120)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
