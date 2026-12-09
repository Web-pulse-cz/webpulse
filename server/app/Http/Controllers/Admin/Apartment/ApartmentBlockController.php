<?php

namespace App\Http\Controllers\Admin\Apartment;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\Apartment\ApartmentBlockResource;
use App\Models\Apartment\Apartment;
use App\Models\Apartment\ApartmentBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class ApartmentBlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $allowedSiteIds = $this->userAllowedSiteIds($request);

        $query = ApartmentBlock::query()->with('apartment');
        if ($allowedSiteIds !== null) {
            $query->whereHas('apartment.sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds));
        }

        if ($request->filled('apartment_id')) {
            $query->where('apartment_id', $request->get('apartment_id'));
        }

        $query->orderBy('start_date', 'desc');

        return Response::json(ApartmentBlockResource::collection($query->get()));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $allowedSiteIds = $this->userAllowedSiteIds($request);

        $query = ApartmentBlock::with('apartment');
        if ($allowedSiteIds !== null) {
            $query->whereHas('apartment.sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds));
        }
        $item = $query->find($id);
        if (! $item) {
            App::abort(404);
        }

        return Response::json(ApartmentBlockResource::make($item));
    }

    public function store(Request $request, ?int $id = null)
    {
        $allowedSiteIds = $this->userAllowedSiteIds($request);

        if ($id) {
            $query = ApartmentBlock::query();
            if ($allowedSiteIds !== null) {
                $query->whereHas('apartment.sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds));
            }
            $item = $query->find($id);
            if (! $item) {
                App::abort(404);
            }
        } else {
            $item = new ApartmentBlock;
        }

        $validator = Validator::make($request->all(), [
            'apartment_id' => 'required|exists:apartments,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|in:maintenance,owner,other',
            'note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        if ($allowedSiteIds !== null) {
            $apartmentAllowed = Apartment::whereHas('sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds))
                ->where('id', $request->get('apartment_id'))
                ->exists();
            if (! $apartmentAllowed) {
                return Response::json(['message' => 'Apartmán nepatří k webům, ke kterým máte přístup.'], 404);
            }
        }

        DB::beginTransaction();
        try {
            $item->fill($request->all());
            $item->save();

            DB::commit();

            return Response::json(ApartmentBlockResource::make($item->fresh('apartment')));
        } catch (\Throwable $e) {
            DB::rollBack();

            return Response::json(['error' => 'An error occurred while saving the block.'], 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $allowedSiteIds = $this->userAllowedSiteIds($request);

        $query = ApartmentBlock::query();
        if ($allowedSiteIds !== null) {
            $query->whereHas('apartment.sites', fn ($q) => $q->whereIn('site_id', $allowedSiteIds));
        }
        $item = $query->find($id);
        if (! $item) {
            App::abort(404);
        }

        $item->delete();

        return Response::json();
    }
}
