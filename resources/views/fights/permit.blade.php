<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TAPBPA Fight Permit — {{ $fightNight->permit_number }}</title>
    <style>
        body { font-family: "Mona Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f2f2f2; color: #0f0f0f; margin: 0; padding: 32px 16px; }
        .doc { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #d9d9d9; padding: 40px; }
        .hdr { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #1f6ccc; padding-bottom: 18px; margin-bottom: 24px; }
        .hdr-left { display: flex; align-items: center; gap: 14px; }
        .hdr-left img { width: 56px; height: 56px; }
        .title { font-size: 22px; font-weight: 700; margin: 0; }
        .sub { font-size: 12.5px; color: #555; margin: 2px 0 0; }
        .badge { border: 1px solid #1f6ccc; color: #1f6ccc; padding: 6px 12px; font-size: 12px; font-weight: 700; letter-spacing: 0.1em; }
        .meta { display: grid; grid-template-columns: repeat(2, 1fr); border-top: 1px solid #d9d9d9; border-left: 1px solid #d9d9d9; margin-bottom: 26px; }
        .meta div { padding: 12px 14px; border-right: 1px solid #d9d9d9; border-bottom: 1px solid #d9d9d9; }
        .meta small { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: #666; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { text-align: left; padding: 10px 12px; border: 1px solid #d9d9d9; font-size: 14px; }
        th { background: #0f0f0f; color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; }
        .foot { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; color: #555; border-top: 1px solid #d9d9d9; padding-top: 16px; }
        .print-btn { background: #0f0f0f; color: #fff; border: 0; padding: 10px 18px; cursor: pointer; font-weight: 600; }
        @media print { body { background: #fff; padding: 0; } .doc { border: 0; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="doc">
        <div class="hdr">
            <div class="hdr-left">
                <img src="{{ asset('images/tapbpa-logo.png') }}" alt="TAPBPA">
                <div>
                    <h1 class="title">OFFICIAL FIGHT PERMIT</h1>
                    <p class="sub">Tanzania Association of Professional Boxing Promoters &amp; Agents (NSC 12961)</p>
                </div>
            </div>
            <div class="badge">{{ $fightNight->permit_number }}</div>
        </div>

        <div class="meta">
            <div><small>Event Title</small><strong>{{ $fightNight->title }}</strong></div>
            <div><small>Event Date</small><strong>{{ $fightNight->event_date->format('d F Y') }}</strong></div>
            <div><small>Venue &amp; City</small><strong>{{ $fightNight->venue }}, {{ $fightNight->city }}</strong></div>
            <div><small>Approved Organisation</small><strong>{{ $fightNight->organisation?->name }}</strong></div>
            <div><small>Promoter</small><strong>{{ $fightNight->user?->name }}</strong></div>
            <div><small>BMT Permit No.</small><strong>{{ $fightNight->bmt_permit_number ?: 'Recorded via BMT' }}</strong></div>
            <div><small>Invoice &amp; Receipt</small><strong>{{ $fightNight->invoice?->reference }} / {{ $fightNight->invoice?->receipt_number }}</strong></div>
            <div><small>Issued On</small><strong>{{ $fightNight->permit_issued_at?->format('d M Y H:i') }}</strong></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Red Corner</th>
                    <th>Blue Corner</th>
                    <th>Weight Class</th>
                    <th>Rounds</th>
                    <th>Card Type</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fightNight->bouts as $i => $bout)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $bout->boxer_red_name }}</strong></td>
                    <td><strong>{{ $bout->boxer_blue_name }}</strong></td>
                    <td>{{ $bout->weight_class ?: '—' }}</td>
                    <td>{{ $bout->rounds }}</td>
                    <td>{{ $bout->is_main_card ? 'MAIN CARD (BIG)' : strtoupper($bout->size) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="foot">
            <div>Verify online: <strong>{{ url('/permits/verify/' . $fightNight->permit_number) }}</strong></div>
            <button type="button" class="print-btn no-print" onclick="window.print()">Print Permit</button>
        </div>
    </div>
</body>
</html>
