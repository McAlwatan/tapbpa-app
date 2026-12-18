<x-filament-panels::page>
    <p style="font-size: 0.9rem; opacity: 0.78; margin-bottom: 1rem;">
        {{ app()->getLocale() === 'en'
            ? 'Internal directory of TAPBPA-verified promoters, agents, and approved promotion organisations. Private contact details and payment amounts are hidden.'
            : 'Orodha ya ndani ya mapromota, mawakala na kampuni za ukuzaji zilizothibitishwa na TAPBPA. Namba za simu na taarifa za malipo hazionyeshwi hapa.' }}
    </p>
    {{ $this->table }}
</x-filament-panels::page>
