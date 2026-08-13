<?php

namespace App\Repositories\Eloquent;

use App\Models\Tag;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Support\Collection;

class TagRepository implements TagRepositoryInterface
{
    public function all(): Collection
    {
        return Tag::query()->orderBy('name')->get();
    }

    public function create(string $name): Tag
    {
        return Tag::create(['name' => $name]);
    }

    public function findOrCreateMany(array $names): Collection
    {
        $names = array_values(array_unique($names));

        if ($names === []) {
            return collect();
        }

        $existing = Tag::query()->whereIn('name', $names)->get();
        $missing = array_diff($names, $existing->pluck('name')->all());

        foreach ($missing as $name) {
            $existing->push(Tag::create(['name' => $name]));
        }

        return $existing;
    }
}
