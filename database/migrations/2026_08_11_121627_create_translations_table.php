<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per (key, locale) pair. This is the table that grows to
     * 100k+ rows, so it is kept as narrow as possible and every filter used
     * by the search endpoint (locale, content) is indexed:
     *  - unique(translation_key_id, language_id) prevents duplicate
     *    translations for the same key/locale and doubles as the lookup
     *    index used when rendering the export.
     *  - a FULLTEXT index on content (MySQL/MariaDB) backs "search by
     *    content" without a full table scan.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('translation_key_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->timestamps();

            $table->unique(['translation_key_id', 'language_id']);
            $table->index('language_id');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::table('translations', function (Blueprint $table) {
                $table->fullText('content');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
