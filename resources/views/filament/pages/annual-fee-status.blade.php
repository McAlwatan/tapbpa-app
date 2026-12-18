<x-filament-panels::page>
    <p style="font-size: 0.9rem; opacity: 0.78; margin-bottom: 1rem;">
        {{ app()->getLocale() === 'en'
            ? 'Internal annual subscription status (1 July – 30 June). Shows names and paid/unpaid status only — never amounts or phone numbers.'
            : 'Orodha ya ndani ya hali ya ada ya mwaka (1 Julai – 30 Juni). Inaonyesha majina na hali ya malipo pekee — bila kiasi wala namba za simu.' }}
    </p>
    {{ $this->table }}
</x-filament-panels::page>
