<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
        $isEn = app()->getLocale() === 'en';
    @endphp

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px; margin-bottom:24px;">
        @foreach ($summary as $key => $row)
        <div style="border:1px solid #d9d9d9; padding:20px; background:#fff;">
            <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#1f6ccc; margin-bottom:8px;">
                {{ $row['label'] }}
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:14px;">
                <span>{{ $isEn ? 'Collected (Paid Invoices):' : 'Zilizokusanywa:' }}</span>
                <strong>{{ number_format($row['collected']) }} TZS</strong>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:14px;">
                <span>{{ $isEn ? 'Passed On (Remitted):' : 'Zilizowasilishwa:' }}</span>
                <strong>{{ number_format($row['remitted']) }} TZS</strong>
            </div>
            <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px solid #e5e5e5; font-size:16px;">
                <span>{{ $isEn ? 'Balance Owed:' : 'Salio Linalodaiwa:' }}</span>
                <strong style="color:{{ $row['balance'] > 0 ? '#b91c1c' : '#15803d' }};">{{ number_format($row['balance']) }} TZS</strong>
            </div>
        </div>
        @endforeach
    </div>

    <div style="display:flex; flex-wrap:wrap; gap:12px;">
        <a href="{{ route('reports.pass_on.csv') }}"
           style="display:inline-block; background:#0f0f0f; color:#fff; padding:10px 18px; font-size:13.5px; font-weight:600; text-decoration:none;">
            {{ $isEn ? 'Download Pass-On Report (CSV / Excel)' : 'Pakua Ripoti ya BMT / Mabondia (CSV / Excel)' }} &darr;
        </a>
        <a href="{{ route('reports.payments.csv') }}"
           style="display:inline-block; background:#1f6ccc; color:#fff; padding:10px 18px; font-size:13.5px; font-weight:600; text-decoration:none;">
            {{ $isEn ? 'Download Full Payments Ledger (CSV / Excel)' : 'Pakua Daftari la Malipo Yote (CSV / Excel)' }} &darr;
        </a>
    </div>
</x-filament-panels::page>
