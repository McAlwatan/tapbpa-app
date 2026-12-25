<x-filament-panels::page>
    <div style="border:1px solid {{ $myPaid ? '#16a34a' : '#1f6ccc' }}; background:{{ $myPaid ? '#f0fdf4' : '#eff6ff' }}; padding:18px 20px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px;">
        <div>
            <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $myPaid ? '#15803d' : '#1f6ccc' }};">
                {{ $isEn ? "TAPBPA Promoter Fund (Mfuko) · {$fy}" : "Mfuko wa Mapromota TAPBPA · {$fy}" }}
            </div>
            <div style="font-size:18px; font-weight:700; color:#111827; margin-top:4px;">
                {{ $isEn
                    ? 'TZS ' . number_format($amount) . ' / year — Applies to Promoters Only'
                    : 'TZS ' . number_format($amount) . ' / mwaka — Kwa Mapromota Pekee' }}
            </div>
            <p style="margin:4px 0 0; font-size:13px; color:#374151;">
                {{ $isEn
                    ? 'Every registered TAPBPA Promoter contributes to the annual Promoter Fund (starting at TZS 1,000,000/yr). Below is the live Paid / Unpaid directory.'
                    : 'Kila Promota aliyesajiliwa na TAPBPA huchangia Mfuko wa Mapromota (kuanzia TZS 1,000,000 kwa mwaka). Hapa chini ni orodha ya waliolipa.' }}
            </p>
        </div>

        @if ($isPromoter && ! $myPaid)
            <form method="POST" action="{{ route('promoter-fund.pay') }}">
                @csrf
                <button type="submit"
                        style="background:#1f6ccc; color:#ffffff; border:none; padding:12px 20px; font-weight:700; font-size:13px; cursor:pointer;">
                    {{ $isEn ? 'Pay Promoter Fund (TZS ' . number_format($amount) . ') →' : 'Lipa Mfuko wa Mapromota (TZS ' . number_format($amount) . ') →' }}
                </button>
            </form>
        @elseif ($isPromoter && $myPaid)
            <span style="background:#16a34a; color:#ffffff; padding:8px 14px; font-weight:700; font-size:12px; letter-spacing:0.05em; text-transform:uppercase;">
                {{ $isEn ? 'Paid ✓' : 'Umelipa ✓' }}
            </span>
        @endif
    </div>

    {{ $this->table }}
</x-filament-panels::page>
