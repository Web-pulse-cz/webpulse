<?php

namespace App\Http\Controllers;

use App\Models\Site\Site;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\App;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function handleLanguage(?string $lang = null): string
    {
        if (! $lang) {
            $lang = App::getLocale();
        }
        App::setLocale($lang);

        return $lang;
    }

    public function handleSite(?string $hash = null): int
    {
        if (! $hash) {
            App::abort(404);
        }
        $site = Site::query()
            ->where('hash', $hash)
            ->where('is_active', true)
            ->first();

        if (! $site) {
            App::abort(404);
        }

        return $site->id;
    }

    /**
     * Site IDs the current user's group is restricted to, independent of the
     * X-Site-Hash header (which the client is not required to send on every request).
     *
     * Mirrors the semantics of CheckUserGroupSiteAccess: superadmin (group id 1) and
     * legacy groups with no sites assigned are unrestricted (null = no filtering needed).
     * A non-null, non-empty array means the caller must scope queries to these site IDs
     * to prevent a user from reading/writing records belonging to a site outside their
     * group's permissions (IDOR / tenant-isolation guard).
     */
    public function userAllowedSiteIds(Request $request): ?array
    {
        $user = $request->user();
        $group = $user?->userGroup;

        if (! $group || (int) $group->id === 1) {
            return null;
        }

        $siteIds = $group->sites()->pluck('site_id')->toArray();

        return empty($siteIds) ? null : $siteIds;
    }
}
