<?php

namespace App\Services\Contracts;

interface TranslationExportServiceInterface
{
    public function export(string $localeCode, array $tags = []): array;
}
