<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->string('nationality')->nullable();
            $table->string('country')->nullable();
            $table->string('gender')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('visa_status')->nullable();
            $table->json('languages')->nullable();
            $table->string('city')->nullable();
        });
    }

    public function down(): void {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->dropColumn(['nationality','country','gender','marital_status','visa_status','languages','city']);
        });
    }
};
