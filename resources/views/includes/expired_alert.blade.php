<!-- @if($user->role !== 'superadmin' && $owner->plan_end && now()->greaterThan($owner->plan_end))

<style>
    .expired-watermark {
        position: fixed;
        top: 50%;
        left: 50%;
        z-index: 9999;
        width: 90%;
        text-align: center;
        color: #dc2626;
        pointer-events: none; /* clicks pass through it */
        user-select: none;
        transform: translate(-50%, -50%) rotate(-20deg);
        animation: expiredFade 1.6s ease-in-out infinite;
    }
    .expired-watermark strong {
        display: block;
        font-size: clamp(40px, 9vw, 110px);
        font-weight: 900;
        letter-spacing: 4px;
        text-transform: uppercase;
        line-height: 1.1;
    }
    .expired-watermark span {
        font-size: clamp(16px, 2.5vw, 28px);
        font-weight: bold;
    }
    @keyframes expiredFade {
        0%, 100% { opacity: .08; }
        50% { opacity: .28; }
    }
</style>

<div class="expired-watermark">
    <strong>Plan Expired</strong>
    <span>Upgrade to get full access</span>
</div>

@endif -->