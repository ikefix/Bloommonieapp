<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class CheckSubscription
{
    public function handle($request, Closure $next, $feature = null, $limit = 0)
    {
        $user = auth()->user();

        // guests and superadmin pass
        if (!$user || $user->role === 'superadmin') {
            return $next($request);
        }

        // staff follow the owner's plan
        $owner = $user->owner_id
            ? (User::find($user->owner_id) ?? $user)
            : $user;

        // new users and active plans pass
        if (!$owner->plan_end || !now()->greaterThan($owner->plan_end)) {
            return $next($request);
        }

        $today = now('Africa/Lagos')->toDateString();

        // expired and free mode not activated: show the expired page
        if ($request->hasSession() && !$request->is('api/*')
            && session('free_mode') !== $today) {
            return $this->deny($request, 'Your plan has expired. Activate free mode or renew.');
        }

        // EXPIRED: no parameter means fully locked
        if (!$feature) {
            return $this->deny($request, 'Your plan has expired. Please renew on the website to continue.');
        }

        // looking is free
        if ($request->isMethod('get')) {
            return $next($request);
        }

        if ($feature === 'view') {
            return $this->deny($request, 'Please renew your plan to make changes.');
        }

        // one shared limit for the whole business
        $key = [
            'user_id' => $owner->id,
            'feature' => $feature,
            'date' => $today,
        ];

        DB::table('daily_usages')->insertOrIgnore($key);

        $allowed = DB::table('daily_usages')->where($key)
            ->where('used', '<', (int) $limit)
            ->increment('used');

        if (!$allowed) {
            return $this->deny($request, "Today's free limit is finished. Upgrade or come back tomorrow.", true);
        }

        $response = $next($request);

        // failed attempts don't count
        if (($response->exception ?? null) || $response->getStatusCode() >= 400) {
            DB::table('daily_usages')->where($key)->decrement('used');
        }

        return $response;
    }

    private function deny($request, $message, $goBack = false)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'subscription_expired' => true,
                'message' => $message,
            ], 403);
        }

        return $goBack
            ? back()->with('error', $message)
            : redirect('/subscription-expired');
    }
}