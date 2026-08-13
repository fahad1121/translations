<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\LanguageRepositoryInterface;
use App\Services\Contracts\TranslationExportServiceInterface;
use App\Services\TranslationCacheManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly TranslationExportServiceInterface $exportService,
        private readonly LanguageRepositoryInterface $languages,
        private readonly TranslationCacheManager $cacheManager,
    ) {}

    public function show(Request $request, string $locale): JsonResponse
    {
        abort_if(
            $this->languages->findByCode($locale) === null,
            Response::HTTP_NOT_FOUND,
            "Unknown locale [{$locale}]."
        );

        $tags = $this->parseTags($request);

        $translations = $this->exportService->export($locale, $tags);

        $response = response()->json($translations);

        $etag = md5(implode('|', [$locale, implode(',', $tags), $this->cacheManager->currentVersion()]));
        $response->setEtag($etag);
        $response->setCache(['public' => true, 'max_age' => 60]);
        $response->isNotModified($request);

        return $response;
    }

    private function parseTags(Request $request): array
    {
        $tags = $request->query('tags');

        if (is_string($tags)) {
            return array_values(array_filter(array_map('trim', explode(',', $tags))));
        }

        return is_array($tags) ? array_values(array_map('strval', $tags)) : [];
    }
}
