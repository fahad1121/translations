<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Language\StoreLanguageRequest;
use App\Http\Resources\LanguageResource;
use App\Repositories\Contracts\LanguageRepositoryInterface;
use Illuminate\Http\JsonResponse;

class LanguageController extends Controller
{
    public function __construct(
        private readonly LanguageRepositoryInterface $languages,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => LanguageResource::collection($this->languages->all()),
        ]);
    }

    public function store(StoreLanguageRequest $request): JsonResponse
    {
        $language = $this->languages->create($request->validated());

        return response()->json([
            'data' => new LanguageResource($language),
        ], 201);
    }
}
