<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanAccessController extends Controller
{
    /**
     * Get the authenticated user's plan access.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'status' => true,

            'plan' => [
                'name' => $user->plan->name ?? null,
            ],

            'features' => [
                'stock_transfer' => $user->hasFeature('stock_transfer'),
                'multi_shop' => $user->hasFeature('multi_shop'),
            ],

            'limits' => [
                'stores' => $this->getStoresLimit($user),
            ],

            'free_mode' => $this->getFreeMode($user),
        ]);
    }

    private function getStoresLimit($user)
    {
        // enforced by $user->canCreateMoreStores()
        return null;
    }

    /**
     * Expiry status and what is left today.
     */
    private function getFreeMode($user)
    {
        $owner = $user->owner_id
            ? (User::find($user->owner_id) ?? $user)
            : $user;

        $expired = $user->role !== 'superadmin'
            && $owner->plan_end
            && now()->greaterThan($owner->plan_end);

        if (!$expired) {
            return ['expired' => false, 'usage' => []];
        }

        // keep these numbers the same as in web.php and api.php
        $limits = [
            'sales' => 10,
            'products' => 3,
            'customers' => 3,
            'expenses' => 3,
            'invoices' => 3,
        ];

        $used = DB::table('daily_usages')
            ->where('user_id', $owner->id)
            ->where('date', now('Africa/Lagos')->toDateString())
            ->pluck('used', 'feature');

        $usage = [];

        foreach ($limits as $feature => $limit) {
            $usage[$feature] = [
                'limit' => $limit,
                'left' => max(0, $limit - ($used[$feature] ?? 0)),
            ];
        }

        return ['expired' => true, 'usage' => $usage];
    }
}