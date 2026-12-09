<?php

namespace App\Http\Controllers\Admin\Blog;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\Blog\PostCategoryResource;
use App\Models\Blog\PostCategory;
use App\Services\GoogleTranslatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class PostCategoryController extends Controller
{
    protected GoogleTranslatorService $googleTranslatorService;

    public function __construct()
    {
        $this->googleTranslatorService = new GoogleTranslatorService;
    }

    public function index(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $query = PostCategory::query()
            ->whereRelation('sites', 'site_id', $siteId);

        if ($request->has('search') && $request->get('search') != '' && $request->get('search') != null) {
            $searchString = $request->get('search');
            if (str_contains(':', $searchString)) {
                $searchString = explode(':', $searchString);
                $query->where($searchString[0], 'like', '%'.$searchString[1].'%')
                    ->orWhereTranslation($searchString[0], 'like', '%'.$searchString[1].'%');
            } else {
                $query->whereTranslation('name', 'like', '%'.$searchString.'%')
                    ->orWhereTranslation('slug', 'like', '%'.$searchString.'%')
                    ->orWhereTranslation('perex', 'like', '%'.$searchString.'%')
                    ->orWhereTranslation('description', 'like', '%'.$searchString.'%')
                    ->orWhereTranslation('meta_title', 'like', '%'.$searchString.'%')
                    ->orWhereTranslation('meta_description', 'like', '%'.$searchString.'%');
            }
        }

        if ($request->has('orderWay') && $request->get('orderBy')) {
            $query->orderBy($request->get('orderBy'), $request->get('orderWay'));
        }

        if ($request->has('paginate')) {
            $postCategorys = $query->paginate($request->get('paginate'));

            return Response::json([
                'data' => PostCategoryResource::collection($postCategorys->items()),
                'total' => $postCategorys->total(),
                'perPage' => $postCategorys->perPage(),
                'currentPage' => $postCategorys->currentPage(),
                'lastPage' => $postCategorys->lastPage(),
            ]);
        }

        $postCategorys = $query->get();

        return Response::json(PostCategoryResource::collection($postCategorys));
    }

    public function store(Request $request, ?int $id = null): JsonResponse
    {
        if ($id) {
            $allowedSiteIds = $this->userAllowedSiteIds($request);
            $query = PostCategory::query();
            if ($allowedSiteIds !== null) {
                $query->whereHas('sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds));
            }
            $postCategory = $query->find($id);
            if (! $postCategory) {
                App::abort(404);
            }
        } else {
            $postCategory = new PostCategory;
        }

        $validator = Validator::make($request->all(), [
            'translations' => 'required|array',
        ]);

        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        DB::beginTransaction();
        try {
            $postCategory->fill($request->all());

            foreach ($request->translations as $locale => $translation) {
                $translation = $this->googleTranslatorService->parseTranslation($request, $translation, $locale);
                $postCategory->translateOrNew($locale)->fill($translation);
            }

            $postCategory->save();

            $postCategory->saveImages($postCategory, $request->get('image'));
            $postCategory->saveSites($postCategory, $request->get('sites', []));

            DB::commit();
        } catch (\Throwable|\Exception $e) {
            DB::rollBack();

            return Response::json(['message' => 'An error occurred while updating post category.'], 500);
        }

        return Response::json(PostCategoryResource::make($postCategory));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        if (! $id) {
            App::abort(400);
        }

        $postCategory = PostCategory::query()
            ->whereRelation('sites', 'site_id', $siteId)
            ->find($id);
        if (! $postCategory) {
            App::abort(404);
        }

        return Response::json(PostCategoryResource::make($postCategory));
    }

    public function destroy(Request $request, int $id)
    {
        if (! $id) {
            App::abort(400);
        }

        $allowedSiteIds = $this->userAllowedSiteIds($request);
        $query = PostCategory::query();
        if ($allowedSiteIds !== null) {
            $query->whereHas('sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds));
        }
        $postCategory = $query->find($id);
        if (! $postCategory) {
            App::abort(404);
        }

        $postCategory->delete();

        return Response::json();
    }
}
