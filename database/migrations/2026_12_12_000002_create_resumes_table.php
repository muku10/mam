<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 120);
            $table->date('date_of_birth');
            $table->string('gender', 20)->nullable();
            $table->string('father_name', 120);
            $table->string('contact_number', 10);
            $table->string('alternate_number', 10);
            $table->string('email', 254)->index();
            $table->string('applied_for', 120);
            $table->string('experience', 120);
            $table->string('qualification', 160);
            $table->string('teaching_subject');
            $table->string('previous_school', 160);
            $table->string('locality', 120);
            $table->text('remarks');
            // Path on the private "local" disk; never public.
            $table->string('file_path', 120);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumes');
    }
};
