{{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1: queued and not yet started by worker. --}}
@php
    $ahead = \App\Models\LabSession::query()
        ->where('status', \App\Enums\LabSessionStatus::Creating->value)
        ->where('id', '<', $session->id)
        ->count();
    $position = $ahead + 1;
    $inFlight = \App\Models\LabSession::query()
        ->whereIn('status', [
            \App\Enums\LabSessionStatus::Provisioning->value,
            \App\Enums\LabSessionStatus::Configuring->value,
        ])->count();
    $waitingMinutes = $session->created_at?->diffInMinutes(now()) ?? 0;
@endphp
<section aria-label="Lab provisioning queue" style="max-width:890px;margin:40px auto;padding:0 16px;color:#eaf1ff;">
    <nav style="margin-bottom:24px;font-size:13px;color:#9db4dd;">
        <a href="{{ url('/student/my-labs') }}" style="color:#80bfff;text-decoration:none;">My Labs</a>
        <span aria-hidden="true"> &rsaquo; </span><span>Provisioning Queue</span>
    </nav>
    <div style="background:#192540;border:1px solid #324368;border-radius:18px;padding:38px 24px;text-align:center;">
        <div style="font-size:40px;color:#f8c15b;" aria-hidden="true">&#9203;</div>
        <h1 style="font-size:25px;font-weight:750;margin:12px 0;">You are in the queue</h1>
        <div style="font-size:39px;line-height:1.2;font-weight:800;color:#f9c35d;" aria-live="polite">
            Queue Position #{{ $position }}
        </div>
        <p style="margin:15px auto 27px;max-width:550px;color:#a8bad7;font-size:14px;line-height:1.6;">
            Your lab request has been saved. Provisioning will start automatically when a worker is available.
            You can leave this page and return later without losing your place.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:20px;">
            <div style="flex:1 1 190px;max-width:270px;background:#233353;border:1px solid #344669;border-radius:11px;padding:15px;">
                <div style="font-size:25px;font-weight:750;">{{ $inFlight }}</div>
                <div style="font-size:12px;color:#b0c3e4;">Labs Provisioning</div>
            </div>
            <div style="flex:1 1 190px;max-width:270px;background:#233353;border:1px solid #344669;border-radius:11px;padding:15px;">
                <div style="font-size:25px;font-weight:750;">{{ $ahead }}</div>
                <div style="font-size:12px;color:#b0c3e4;">Requests Ahead of You</div>
            </div>
        </div>
        <p style="font-size:13px;color:#9bb0d3;">Status refreshes automatically every 5 seconds.</p>
        @if ($waitingMinutes >= 10)
            <p role="status" style="color:#f4c17a;margin-top:12px;font-size:13px;">
                This request has been waiting longer than expected. If it does not progress, contact an administrator.
            </p>
        @endif
        <p style="font-size:12px;color:#8294b3;margin-top:15px;">Lab Session #{{ $session->id }}</p>
    </div>
</section>
