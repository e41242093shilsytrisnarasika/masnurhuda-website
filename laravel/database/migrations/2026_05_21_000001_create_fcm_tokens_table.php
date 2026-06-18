<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('fcm_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('username')->index();
            $table->text('token');
            $table->string('device')->nullable();
            $table->timestamps();
            $table->unique('token');
        });
    }
    public function down(): void { Schema::dropIfExists('fcm_tokens'); }
};
