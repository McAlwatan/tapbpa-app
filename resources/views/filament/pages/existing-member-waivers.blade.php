<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-400">
        {{ app()->getLocale() === 'en'
            ? 'Members listed here have been confirmed on the official TAPBPA register by Katibu Mkuu or Mwenyekiti. Mweka Hazina performs final sign-off to waive the 280,000 TZS registration fee and activate their portal access.'
            : 'Wanachama walioko hapa wamethibitishwa na Katibu Mkuu au Mwenyekiti kuwa wako kwenye rejista ya zamani ya TAPBPA. Mweka Hazina anathibitisha malipo ya awali ili kusamehe TZS 280,000 na kuwasha akaunti.' }}
    </p>
    {{ $this->table }}
</x-filament-panels::page>
