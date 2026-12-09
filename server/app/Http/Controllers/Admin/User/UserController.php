<?php

namespace App\Http\Controllers\Admin\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\User\UserResource;
use App\Models\User\User;
use App\Traits\Siteable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserController extends Controller
{
    use Siteable;

    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        if ($request->header('X-Site-Hash')) {
            $siteId = $this->handleSite($request->header('X-Site-Hash'));
            $query->where(function ($q) use ($siteId) {
                $q->where('user_group_id', 1)
                    ->orWhereHas('userGroup', function ($q2) use ($siteId) {
                        $q2->whereHas('sites', function ($q3) use ($siteId) {
                            $q3->where('siteables.site_id', $siteId);
                        });
                    });
            });
        }

        if ($request->has('search') && $request->get('search') != '' && $request->get('search') != null) {
            $searchString = $request->get('search');
            if (str_contains(':', $searchString)) {
                $searchString = explode(':', $searchString);
                $query->where($searchString[0], 'like', '%'.$searchString[1].'%');
            } else {
                $query->where('firstname', 'like', '%'.$searchString.'%')
                    ->orWhere('lastname', 'like', '%'.$searchString.'%')
                    ->orWhere('email', 'like', '%'.$searchString.'%')
                    ->orWhere('phone', 'like', '%'.$searchString.'%');
            }
        }

        if ($request->has('orderWay') && $request->get('orderBy')) {
            $query->orderBy($request->get('orderBy'), $request->get('orderWay'));
        }

        if ($request->has('paginate')) {
            $users = $query->paginate($request->get('paginate'));

            return Response::json([
                'data' => UserResource::collection($users->items()),
                'total' => $users->total(),
                'perPage' => $users->perPage(),
                'currentPage' => $users->currentPage(),
                'lastPage' => $users->lastPage(),
            ]);
        }

        $users = $query->get();

        return Response::json(UserResource::collection($users));
    }

    public function store(Request $request, ?int $id = null): JsonResponse
    {
        $actor = $request->user();
        $actorIsSuperadmin = $actor?->user_group_id === 1;

        if ($id) {
            $user = User::find($id);
            if (! $user) {
                App::abort(404);
            }

            // Only a superadmin may modify another superadmin account, and a
            // regular user may only manage accounts within their own site(s)
            // (or their own account).
            if (! $actorIsSuperadmin && $user->id !== $actor?->id && ($user->user_group_id === 1 || ! $this->userSharesSiteWithActor($request, $user))) {
                App::abort(403);
            }
        } else {
            $user = new User;
        }

        $validator = Validator::make($request->all(), [
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'phone' => 'required|string|max:255|unique:users,phone,'.$id,
            'user_group_id' => 'required|integer|exists:user_groups,id',
        ]);

        if ($validator->fails()) {
            return Response::json(['errors' => $validator->errors()], 422);
        }

        // Only a superadmin may grant the superadmin group (id 1) — otherwise
        // any authenticated user could promote themselves (or anyone else)
        // to superadmin via this endpoint.
        if (! $actorIsSuperadmin && (int) $request->get('user_group_id') === 1) {
            App::abort(403);
        }

        try {
            DB::beginTransaction();

            if ($request->has('new_password') && $request->get('new_password') == $request->get('confirm_new_password')) {
                $user->password = Hash::make($request->get('new_password'));
            }

            $user->fill($request->only([
                'firstname', 'lastname', 'avatar', 'email',
                'phone_prefix', 'phone', 'street', 'city', 'zip',
            ]));
            if (! $id) {
                $user->invitation_token = $this->generateUnqiueToken();
            }
            $user->user_group_id = $request->get('user_group_id');
            $user->save();

            DB::commit();
        } catch (\Throwable|\Exception $e) {
            DB::rollBack();

            return Response::json(['error' => $e->getMessage()], 500);
        }

        return Response::json(UserResource::make($user));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        if (! $id) {
            App::abort(400);
        }

        $user = User::find($id);
        if (! $user) {
            App::abort(404);
        }

        $actor = $request->user();
        if ($actor?->user_group_id !== 1 && $user->id !== $actor?->id && ($user->user_group_id === 1 || ! $this->userSharesSiteWithActor($request, $user))) {
            App::abort(403);
        }

        return Response::json(UserResource::make($user));
    }

    public function destroy(Request $request, int $id)
    {
        if (! $id) {
            App::abort(400);
        }

        $user = User::find($id);
        if (! $user) {
            App::abort(404);
        }

        $actor = $request->user();
        if ($actor?->user_group_id !== 1 && ($user->user_group_id === 1 || ! $this->userSharesSiteWithActor($request, $user))) {
            App::abort(403);
        }

        $user->delete();

        return Response::json();
    }

    /**
     * Whether the target user's group is assigned to at least one site the
     * acting (non-superadmin) user's group also has access to. Mirrors the
     * scoping index() already applies via X-Site-Hash, so a regular user
     * can only view/edit/delete users from sites they themselves can access
     * — closing the IDOR where show()/store()/destroy() previously allowed
     * fetching any user by id regardless of site.
     *
     * Legacy groups with no sites assigned are treated as unrestricted, to
     * stay consistent with CheckUserGroupSiteAccess's own fallback.
     */
    private function userSharesSiteWithActor(Request $request, User $target): bool
    {
        $actor = $request->user();
        if (! $actor || ! $actor->userGroup) {
            return false;
        }

        $actorSiteIds = $actor->userGroup->sites()->pluck('site_id')->toArray();
        if (empty($actorSiteIds)) {
            return true;
        }

        if (! $target->userGroup) {
            return false;
        }

        $targetSiteIds = $target->userGroup->sites()->pluck('site_id')->toArray();

        return count(array_intersect($actorSiteIds, $targetSiteIds)) > 0;
    }

    private function generateUnqiueToken(): string
    {
        $token = Str::upper(Str::random(8));
        $user = User::where('invitation_token', $token)->exists();

        if ($user) {
            self::generateUnqiueToken();
        }

        return $token;
    }
}
