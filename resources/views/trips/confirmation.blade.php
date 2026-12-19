<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TAPBPA Boxer Trip Confirmation — {{ $trip->confirmation_number }}</title>
    <style>
        body { font-family: "Mona Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f2f2f2; color: #0f0f0f; margin: 0; padding: 32px 16px; }
        .doc { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #d9d9d9; padding: 40px; }
        .hdr { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #1f6ccc; padding-bottom: 18px; margin-bottom: 24px; }
        .hdr-left { display: flex; align-items: center; gap: 14px; }
        .hdr-left img { width: 52px; height: 52px; }
        .badge { border: 1px solid #1f6ccc; color: #1f6ccc; padding: 6px 12px; font-size: 12px; font-weight: 700; letter-spacing: 0.1em; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); border-top: 1px solid #d9d9d9; border-left: 1px solid #d9d9d9; margin-bottom: 24px; }
        .grid div { padding: 12px 14px; border-right: 1px solid #d9d9d9; border-bottom: 1px solid #d9d9d9; }
        .grid small { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: #666; margin-bottom: 4px; }
        .btn { background: #0f0f0f; color: #fff; border: 0; padding: 10px 18px; cursor: pointer; font-weight: 600; }
        @media print { body { background: #fff; padding: 0; } .doc { border: 0; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="doc">
        <div class="hdr">
            <div class="hdr-left">
                <img src="{{ asset('images/tapbpa-logo.png') }}" alt="TAPBPA">
                <div>
                    <h1 style="margin:0; font-size:20px;">BOXER INTERNATIONAL TRIP CONFIRMATION</h1>
                    <p style="margin:2px 0 0; font-size:12px; color:#555;">TAPBPA — Registration No. NSC 12961, Dar es Salaam</p>
                </div>
            </div>
            <div class="badge">{{ $trip->confirmation_number }}</div>
        </div>

        <div class="grid">
            <div><small>Boxer Full Name</small><strong>{{ $trip->boxer?->full_name }}</strong></div>
            <div><small>Licensed Agent</small><strong>{{ $trip->agent?->name }}</strong></div>
            <div><small>Destination</small><strong>{{ $trip->destination_city ? $trip->destination_city . ', ' : '' }}{{ $trip->destination_country }}</strong></div>
            <div><small>Departure Date</small><strong>{{ $trip->travel_date->format('d F Y') }}</strong></div>
            <div><small>Fight Date</small><strong>{{ $trip->fight_date?->format('d F Y') ?? '—' }}</strong></div>
            <div><small>Opponent / Event</small><strong>{{ $trip->opponent_name ?: ($trip->promoter_or_event ?: '—') }}</strong></div>
            <div><small>BoxRec / License</small><strong>{{ $trip->boxer?->boxrec_id ?: ($trip->boxer?->license_number ?: '—') }}</strong></div>
            <div><small>Confirmed On</small><strong>{{ $trip->confirmed_at?->format('d M Y H:i') }}</strong></div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; font-size:12.5px; color:#555;">
            <span>Issued by TAPBPA Secretariat (NSC 12961)</span>
            <button type="button" class="btn no-print" onclick="window.print()">Print Confirmation</button>
        </div>
    </div>
</body>
</html>
