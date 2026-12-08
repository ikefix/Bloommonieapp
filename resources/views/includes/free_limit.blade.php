@php
    $u = auth()->user();
    $o = $u && $u->owner_id ? (\App\Models\User::find($u->owner_id) ?? $u) : $u;

    $expired = $u && $u->role !== 'superadmin'
        && $o->plan_end && now()->greaterThan($o->plan_end);

    // keep these numbers the same as in web.php
    $limits = [
        'sales'     => ['Sales', 10],
        'products'  => ['Products', 3],
        'customers' => ['Customers', 3],
        'expenses'  => ['Expenses', 3],
        'invoices'  => ['Invoices', 3],
    ];

    $used = $expired
        ? \Illuminate\Support\Facades\DB::table('daily_usages')
            ->where('user_id', $o->id)
            ->where('date', now('Africa/Lagos')->toDateString())
            ->pluck('used', 'feature')
        : collect();
@endphp

@if($expired)
<div style="display:flex; flex-wrap:wrap; gap:18px; align-items:center; background:#fff; color:#222; border:1px solid #eee; border-radius:12px; padding:14px 18px; margin-bottom:16px;">
    <strong>Free mode<br><small>Left today</small></strong>

    @foreach($limits as $key => [$label, $max])
        @php
            $left = max(0, $max - ($used[$key] ?? 0));
            $percent = round($left / $max * 100);
            $color = $percent > 50 ? '#16a34a' : ($percent > 20 ? '#f59e0b' : '#dc2626');
        @endphp

        <div style="text-align:center;">
            <div style="width:60px; height:60px; border-radius:50%; margin:auto; display:flex; align-items:center; justify-content:center; background:conic-gradient({{ $color }} {{ $percent }}%, #e5e7eb 0);">
                <div style="width:46px; height:46px; border-radius:50%; background:#fff; display:flex; align-items:center; justify-content:center; font-weight:bold; color:{{ $color }};">
                    {{ $left }}
                </div>
            </div>
            <small>{{ $label }}</small>
        </div>
    @endforeach

    <a href="{{ url('/pricing') }}"
        style="margin-left:auto; display:inline-block; padding:10px 24px; border-radius:30px;
            background:linear-gradient(135deg, #b91c1c, #ea580c); color:#fff; font-weight:bold;
            text-decoration:none; box-shadow:0 6px 16px rgba(220,38,38,.35); transition:.2s;"
        onmouseover="this.style.transform='translateY(-2px)'"
        onmouseout="this.style.transform='none'">
        🚀 Renew Now
    </a>
</div>
@endif