<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tag_translation_key', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('translation_key_id')->constrained()->cascadeOnDelete();

            $table->primary(['tag_id', 'translation_key_id']);
            $table->index('translation_key_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_translation_key');
    }
};
