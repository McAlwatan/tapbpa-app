<x-filament-panels::page>
    <p style="font-size: 0.9rem; opacity: 0.78; margin-bottom: 1rem;">
        {{ app()->getLocale() === 'en'
            ? 'Your complete TAPBPA invoice and payment statement. Click any paid invoice to print its official receipt.'
            : 'Taarifa yako kamili ya ankara na malipo ya TAPBPA. Bofya ankara iliyolipwa kuchapisha risiti rasmi.' }}
    </p>
    {{ $this->table }}
</x-filament-panels::page>
