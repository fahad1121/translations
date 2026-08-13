<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Resources\TagResource;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Http\JsonResponse;

class TagController extends Controller
{
    public function __construct(
        private readonly TagRepositoryInterface $tags,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => TagResource::collection($this->tags->all()),
        ]);
    }

    public function store(StoreTagRequest $request): JsonResponse
    {
        $tag = $this->tags->create($request->validated('name'));

        return response()->json([
            'data' => new TagResource($tag),
        ], 201);
    }
}
