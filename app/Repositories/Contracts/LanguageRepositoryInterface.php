<?php

namespace App\Repositories\Contracts;

use App\Models\Language;
use Illuminate\Support\Collection;

interface LanguageRepositoryInterface
{
    public function all(): Collection;

    public function findByCode(string $code): ?Language;

    public function create(array $data): Language;
}
