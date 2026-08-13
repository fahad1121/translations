<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Translation\SearchTranslationRequest;
use App\Http\Requests\Translation\StoreTranslationRequest;
use App\Http\Requests\Translation\UpdateTranslationRequest;
use App\Http\Resources\TranslationKeyResource;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationServiceInterface $translations,
    ) {}

    public function index(SearchTranslationRequest $request): JsonResponse
    {
        $page = $this->translations->search($request->filters(), $request->perPage());

        return response()->json([
            'data' => TranslationKeyResource::collection($page->items()),
            'meta' => [
                'per_page' => $page->perPage(),
                'has_more_pages' => $page->hasMorePages(),
                'next_cursor' => $page->nextCursor()?->encode(),
                'prev_cursor' => $page->previousCursor()?->encode(),
            ],
        ]);
    }

    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translationKey = $this->translations->create($request->validated());

        return response()->json([
            'data' => new TranslationKeyResource($translationKey),
        ], 201);
    }

    public function show(string $key): JsonResponse
    {
        $translationKey = $this->translations->find($key);

        abort_if($translationKey === null, Response::HTTP_NOT_FOUND, 'Translation key not found.');

        return response()->json([
            'data' => new TranslationKeyResource($translationKey),
        ]);
    }

    public function update(UpdateTranslationRequest $request, string $key): JsonResponse
    {
        $translationKey = $this->translations->find($key);

        abort_if($translationKey === null, Response::HTTP_NOT_FOUND, 'Translation key not found.');

        $translationKey = $this->translations->update($translationKey, $request->validated());

        return response()->json([
            'data' => new TranslationKeyResource($translationKey),
        ]);
    }

    public function destroy(string $key): JsonResponse
    {
        $translationKey = $this->translations->find($key);

        abort_if($translationKey === null, Response::HTTP_NOT_FOUND, 'Translation key not found.');

        $this->translations->delete($translationKey);

        return response()->json(status: Response::HTTP_NO_CONTENT);
    }
}
