<?php

namespace App\Http\Middleware;

use App\Models\Site\Site;
use App\Models\User\User;
use App\Models\User\UserGroup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('module:invoices')
 *
 * The module must be enabled on the site (sites.settings.enabled_modules) AND
 * granted to the user's group (user_groups.permissions). GET/HEAD → view,
 * DELETE → delete, everything else → edit. Superadmin (group 1) always passes.
 *
 * Nested route groups may stack several `module:*` middlewares (e.g. `user`
 * wrapping `user/group`); only the innermost one is enforced.
 *
 * Site resolution mirrors the admin frontend (usePermissions.moduleBelongsToSite):
 * with X-Site-Hash the module must be enabled on that site (one of the user's
 * sites); without it, on at least one of the user's active sites. A user with
 * no sites assigned is not restricted by site modules.
 */
class CheckModulePermission
{
    private const ALIAS_PREFIX = 'module:';

    public function handle(Request $request, Closure $next, string $slug): Response
    {
        if (! $this->isInnermostModuleMiddleware($request, $slug)) {
            return $next($request);
        }

        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            // Unauthenticated requests are handled by auth:sanctum.
            return $next($request);
        }

        $group = $user->userGroup;
        if ($group && (int) $group->id === 1) {
            return $next($request);
        }

        $action = match (strtoupper($request->method())) {
            'GET', 'HEAD', 'OPTIONS' => 'view',
            'DELETE' => 'delete',
            default => 'edit',
        };

        if ($action === 'view' && in_array($slug, config('module_permissions.shared_read', []), true)) {
            return $next($request);
        }

        if ($this->allows($request, $user, $group, $slug, $action)) {
            return $next($request);
        }

        if ($action === 'view') {
            foreach (config("module_permissions.read_dependents.$slug", []) as $dependent) {
                if ($this->allows($request, $user, $group, $dependent, 'view')) {
                    return $next($request);
                }
            }
        }

        return response()->json([
            'message' => 'Nemáte oprávnění k tomuto modulu.',
        ], 403);
    }

    private function allows(Request $request, User $user, ?UserGroup $group, string $slug, string $action): bool
    {
        return $this->groupAllows($group, $slug, $action)
            && $this->siteAllows($request, $user, $slug);
    }

    private function groupAllows(?UserGroup $group, string $slug, string $action): bool
    {
        if (! $group || ! $group->permissions) {
            return false;
        }

        $permissions = is_array($group->permissions)
            ? $group->permissions
            : json_decode($group->permissions, true);

        foreach ($permissions ?? [] as $permission) {
            if (($permission['slug'] ?? null) === $slug) {
                return ($permission['permissions'][$action] ?? false) === true;
            }
        }

        return false;
    }

    private function siteAllows(Request $request, User $user, string $slug): bool
    {
        $sites = $user->relationLoaded('sites') ? $user->sites : $user->load('sites')->sites;

        if ($sites->isEmpty()) {
            return true;
        }

        $hash = $request->header('X-Site-Hash');
        if ($hash) {
            $sites = $sites->where('hash', $hash);
        }

        return $sites->contains(fn (Site $site) => $site->is_active
            && in_array($slug, $site->settings['enabled_modules'] ?? [], true));
    }

    private function isInnermostModuleMiddleware(Request $request, string $slug): bool
    {
        $route = $request->route();
        if (! $route) {
            return true;
        }

        // Middleware may be listed by alias ("module:x") or class ("…\CheckModulePermission:x").
        $slugs = [];
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }
            foreach ([self::ALIAS_PREFIX, self::class.':'] as $prefix) {
                if (str_starts_with($middleware, $prefix)) {
                    $slugs[] = substr($middleware, strlen($prefix));
                }
            }
        }

        if ($slugs === []) {
            return true;
        }

        return end($slugs) === $slug;
    }
}
