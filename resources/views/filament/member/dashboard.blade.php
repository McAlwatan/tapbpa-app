<x-filament-panels::page>
    <div style="display:flex; flex-direction:column; gap:20px;">

        {{-- 1. ANNUAL FEE & MEMBERSHIP STATUS BANNER --}}
        <div style="border:1px solid {{ $isCovered ? '#16a34a' : '#d97706' }}; background:{{ $isCovered ? '#f0fdf4' : '#fffbeb' }}; padding:20px 22px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px;">
            <div>
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $isCovered ? '#15803d' : '#b45309' }};">
                    {{ $isEn ? "Annual Membership Status · {$fy}" : "Hali ya Ada ya Mwaka · {$fy}" }}
                </div>
                <div style="font-size:20px; font-weight:700; color:#111827; margin-top:4px;">
                    @if ($isCovered)
                        {{ $isEn ? 'Paid & Active for ' . $fy : 'Imelipwa & Hai kwa Mwaka ' . $fy }}
                    @else
                        {{ $isEn ? 'Annual Fee Due: TZS 130,000' : 'Ada ya Mwaka Inadaiwa: TZS 130,000' }}
                    @endif
                </div>
                <div style="font-size:13px; color:#374151; margin-top:4px;">
                    @if ($isCovered)
                        {{ $isEn
                            ? "You are fully covered for {$fy}. Your next annual subscription (TZS 130,000: 30,000 TAPBPA + 100,000 BMT) will be due on {$nextRenewalDate}."
                            : "Umelipiwa kikamilifu kwa mwaka {$fy}. Ada yako ijayo ya mwaka (TZS 130,000: 30,000 TAPBPA + 100,000 BMT) itaanza tarehe {$nextRenewalDate}." }}
                    @else
                        {{ $isEn
                            ? 'Breakdown: TZS 30,000 TAPBPA Annual Subscription + TZS 100,000 BMT Annual Fee = TZS 130,000 total.'
                            : 'Mchanganuo: TZS 30,000 Ada ya TAPBPA + TZS 100,000 Ada ya BMT = Jumla TZS 130,000.' }}
                    @endif
                </div>
            </div>

            @if (! $isCovered && $currentAnnualInvoice)
                <a href="{{ route('invoices.show', $currentAnnualInvoice) }}"
                   style="display:inline-flex; align-items:center; gap:8px; background:#1f6ccc; color:#ffffff; padding:12px 20px; font-weight:700; font-size:13px; text-decoration:none;">
                    {{ $isEn ? 'Pay Annual Fee Now (TZS 130,000) →' : 'Lipa Ada ya Mwaka Sasa (TZS 130,000) →' }}
                </a>
            @endif
        </div>

        {{-- 1B. PROMOTER FUND (MFUKO — TZS 1,000,000/YR, PROMOTERS ONLY) --}}
        @if ($isPromoter)
        <div style="border:1px solid {{ $promoterFundPaid ? '#16a34a' : '#1f6ccc' }}; background:{{ $promoterFundPaid ? '#f0fdf4' : '#eff6ff' }}; padding:18px 22px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
            <div>
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $promoterFundPaid ? '#15803d' : '#1f6ccc' }};">
                    {{ $isEn ? "Promoter Fund (Mfuko) · {$fy}" : "Mfuko wa Mapromota · {$fy}" }}
                </div>
                <div style="font-size:18px; font-weight:700; color:#111827; margin-top:4px;">
                    @if ($promoterFundPaid)
                        {{ $isEn ? 'Promoter Fund Paid (TZS ' . number_format($promoterFundAmount) . ')' : 'Mfuko wa Mapromota Umelipwa (TZS ' . number_format($promoterFundAmount) . ')' }}
                    @else
                        {{ $isEn ? 'Promoter Fund Contribution: TZS ' . number_format($promoterFundAmount) . ' / yr' : 'Mchango wa Mfuko wa Mapromota: TZS ' . number_format($promoterFundAmount) . ' / mwaka' }}
                    @endif
                </div>
                <div style="font-size:13px; color:#374151; margin-top:4px;">
                    <a href="/member/promoter-fund-status" style="color:#1f6ccc; font-weight:600; text-decoration:none;">
                        {{ $isEn ? 'View Promoter Fund Paid / Unpaid List →' : 'Tazama Orodha ya Mapromota Waliolipa Mfuko →' }}
                    </a>
                </div>
            </div>

            @if (! $promoterFundPaid)
                <form method="POST" action="{{ route('promoter-fund.pay') }}">
                    @csrf
                    <button type="submit"
                            style="background:#0f0f0f; color:#ffffff; border:none; padding:12px 20px; font-weight:700; font-size:13px; cursor:pointer;">
                        {{ $isEn ? 'Pay Promoter Fund (TZS ' . number_format($promoterFundAmount) . ') →' : 'Lipa Mfuko Sasa (TZS ' . number_format($promoterFundAmount) . ') →' }}
                    </button>
                </form>
            @endif
        </div>
        @endif

        {{-- 2. OPEN / UNPAID INVOICES CENTER --}}
        <div style="border:1px solid #e5e7eb; background:#ffffff; padding:20px 22px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                <div>
                    <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#1f6ccc;">
                        {{ $isEn ? 'Payment Center' : 'Kituo cha Malipo' }}
                    </div>
                    <h2 style="margin:2px 0 0; font-size:18px; font-weight:700; color:#111827;">
                        {{ $isEn ? 'Pending Invoices to Pay' : 'Ankara Zinazosubiri Malipo' }}
                    </h2>
                </div>
                <a href="/member/my-payment-statement" style="font-size:13px; font-weight:600; color:#1f6ccc; text-decoration:none;">
                    {{ $isEn ? "View Paid Receipts ({$paidCount}) →" : "Tazama Risiti Zilizolipwa ({$paidCount}) →" }}
                </a>
            </div>

            @if ($unpaidInvoices->isEmpty())
                <p style="margin:0; font-size:14px; color:#4b5563;">
                    {{ $isEn
                        ? 'You have no unpaid invoices right now. When an annual fee or fight night permit invoice is issued, it will appear right here with a direct Pay button.'
                        : 'Huna ankara yoyote inayodaiwa kwa sasa. Ankara ya ada ya mwaka au kibali cha pambano ikitolewa, itaonekana hapa ikiwa na kitufe cha kulipa moja kwa moja.' }}
                </p>
            @else
                <div style="display:flex; flex-direction:column; gap:12px;">
                    @foreach ($unpaidInvoices as $inv)
                        <div style="border:1px solid #e5e7eb; padding:14px 16px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px;">
                            <div>
                                <div style="font-weight:700; font-size:15px; color:#111827;">
                                    {{ $inv->reference }} — TZS {{ number_format($inv->amount) }}
                                </div>
                                <div style="font-size:13px; color:#4b5563; margin-top:2px;">
                                    {{ $inv->description }}
                                </div>
                                @if ($inv->lines->isNotEmpty())
                                    <div style="font-size:12px; color:#6b7280; margin-top:4px;">
                                        @foreach ($inv->lines as $line)
                                            <span style="margin-right:12px;">• {{ $line->description }}: <strong>TZS {{ number_format($line->line_total) }}</strong></span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <a href="{{ route('invoices.show', $inv) }}"
                               style="display:inline-flex; align-items:center; gap:6px; background:#0f0f0f; color:#ffffff; padding:10px 18px; font-weight:700; font-size:13px; text-decoration:none;">
                                {{ $isEn ? 'Pay via ClickPesa / Bank Slip →' : 'Lipa kwa ClickPesa / Benki →' }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- 3. STEP-BY-STEP PAYMENT GUIDE --}}
        <div style="border:1px solid #e5e7eb; background:#f8fafc; padding:20px 22px;">
            <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#1f6ccc; margin-bottom:6px;">
                {{ $isEn ? 'How to Pay Your Fees Online (3 Simple Steps)' : 'Hatua 3 Rahisi za Kulipa Ada Mtandaoni' }}
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-top:12px;">
                <div style="background:#ffffff; border:1px solid #e5e7eb; padding:14px 16px;">
                    <div style="font-size:12px; font-weight:700; color:#1f6ccc;">{{ $isEn ? 'STEP 01' : 'HATUA 01' }}</div>
                    <div style="font-weight:700; font-size:14px; color:#111827; margin-top:4px;">
                        {{ $isEn ? 'Open Your Invoice' : 'Fungua Ankara Yako' }}
                    </div>
                    <p style="font-size:12.5px; color:#4b5563; margin:6px 0 0; line-height:1.5;">
                        {{ $isEn
                            ? 'Click "Pay" on any pending invoice above to see the exact breakdown (e.g. Annual Fee: TZS 30,000 TAPBPA + TZS 100,000 BMT = TZS 130,000).'
                            : 'Bonyeza "Lipa" kwenye ankara hapo juu kuona mchanganuo kamili (mf. Ada ya Mwaka: TZS 30,000 TAPBPA + TZS 100,000 BMT = TZS 130,000).' }}
                    </p>
                </div>
                <div style="background:#ffffff; border:1px solid #e5e7eb; padding:14px 16px;">
                    <div style="font-size:12px; font-weight:700; color:#1f6ccc;">{{ $isEn ? 'STEP 02' : 'HATUA 02' }}</div>
                    <div style="font-weight:700; font-size:14px; color:#111827; margin-top:4px;">
                        {{ $isEn ? 'Pay via ClickPesa or CRDB' : 'Lipa kwa ClickPesa au CRDB' }}
                    </div>
                    <p style="font-size:12.5px; color:#4b5563; margin:6px 0 0; line-height:1.5;">
                        {{ $isEn
                            ? 'Enter your M-Pesa, Mixx by Yas, or Airtel Money number to receive an instant USSD prompt — or deposit to CRDB 0150762188000 and upload the bank slip.'
                            : 'Weka namba yako ya M-Pesa, Mixx by Yas, au Airtel Money kupata ujumbe wa PIN (USSD) — au lipa CRDB 0150762188000 na upakie risiti ya benki.' }}
                    </p>
                </div>
                <div style="background:#ffffff; border:1px solid #e5e7eb; padding:14px 16px;">
                    <div style="font-size:12px; font-weight:700; color:#1f6ccc;">{{ $isEn ? 'STEP 03' : 'HATUA 03' }}</div>
                    <div style="font-weight:700; font-size:14px; color:#111827; margin-top:4px;">
                        {{ $isEn ? 'Automatic Paid Status & Receipt' : 'Uthibitisho na Risiti Moja kwa Moja' }}
                    </div>
                    <p style="font-size:12.5px; color:#4b5563; margin:6px 0 0; line-height:1.5;">
                        {{ $isEn
                            ? 'Once confirmed, your status updates to Paid automatically and your official verifiable receipt (RCP-YYYY-XXXX) is ready in My Payment Statement.'
                            : 'Malipo yakithibitishwa, hali yako hubadilika kuwa Amelipa moja kwa moja na risiti yako rasmi (RCP-YYYY-XXXX) huonekana kwenye Taarifa ya Malipo.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
