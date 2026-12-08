@if($user->role !== 'superadmin' && $owner->plan_end && now()->greaterThan($owner->plan_end))

<style>
    .expired-alert {
        max-width: 520px;
        margin: 10px auto 20px;
        padding: 20px;
        text-align: center;
        color: #fff;
        border-radius: 16px;
        background: linear-gradient(135deg, #b91c1c, #ea580c);
        animation: expiredPulse 1.4s ease-in-out infinite;
    }
    .expired-alert h4 { margin: 0 0 6px; font-weight: 800; }
    .expired-alert p { margin: 0 0 14px; }
    .expired-alert a {
        display: inline-block;
        padding: 9px 26px;
        border-radius: 30px;
        background: #fff;
        color: #b91c1c;
        font-weight: bold;
        text-decoration: none;
    }
    .expired-alert .warn {
        display: inline-block;
        animation: expiredBlink 1s step-start infinite;
    }
    @keyframes expiredPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, .6); transform: scale(1); }
        50% { box-shadow: 0 0 0 14px rgba(220, 38, 38, 0); transform: scale(1.02); }
    }
    @keyframes expiredBlink { 50% { opacity: 0; } }
</style>

<div class="expired-alert">
    <h4><span class="warn">⚠️</span> Plan Expired</h4>
    <p>You're on free mode with a small daily limit. Upgrade to get full access again.</p>
    <a href="{{ url('/pricing') }}">Upgrade Now</a>
</div>

@endif