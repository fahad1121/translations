<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The "key" (e.g. auth.login.title) is normalized into its own table so
     * it is stored once and shared across every locale, instead of being
     * repeated on every translation row. This keeps the translations table
     * narrow (better index/cache density at 100k+ rows) and makes it cheap
     * to answer "which locales exist for this key" without scanning content.
     */
    public function up(): void
    {
        Schema::create('translation_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191)->unique();
            $table->string('description', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_keys');
    }
};
