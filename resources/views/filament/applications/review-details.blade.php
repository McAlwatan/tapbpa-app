<x-filament-panels::page>
    <div class="tp-review-grid">
        <section class="tp-review-box">
            <h3>{{ __('portal.review.applicant_details') }}</h3>
            <dl class="tp-kv">
                <div>
                    <dt>{{ __('portal.review.applicant') }}</dt>
                    <dd>{{ $profile->user->name }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.phone') }}</dt>
                    <dd>{{ $profile->user->phone }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.review.type') }}</dt>
                    <dd>{{ $profile->user->role->label() }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.review.status') }}</dt>
                    <dd>{{ $profile->status->label() }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.onboarding.brela') }}</dt>
                    <dd>{{ $profile->brela_number ?: __('portal.onboarding.not_set') }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.onboarding.bmt') }}</dt>
                    <dd>{{ $profile->bmt_number ?: __('portal.onboarding.not_set') }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.onboarding.region') }}</dt>
                    <dd>{{ $profile->region ?: __('portal.onboarding.not_set') }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.onboarding.address') }}</dt>
                    <dd>{{ $profile->address ?: __('portal.onboarding.not_set') }}</dd>
                </div>
                <div>
                    <dt>{{ __('portal.review.submitted_at') }}</dt>
                    <dd>{{ $profile->submitted_at?->timezone('Africa/Dar_es_Salaam')->format('d M Y, H:i') ?? '-' }}</dd>
                </div>
                @if ($profile->reviewed_at)
                    <div>
                        <dt>{{ __('portal.review.reviewed_by') }}</dt>
                        <dd>{{ $profile->reviewer?->name ?? '-' }} ({{ $profile->reviewed_at->timezone('Africa/Dar_es_Salaam')->format('d M Y, H:i') }})</dd>
                    </div>
                @endif
            </dl>

            @if ($profile->review_note)
                <div class="tp-note-box">
                    <strong>{{ __('portal.onboarding.note_label') }}:</strong>
                    <p style="margin: 0.35rem 0 0;">{{ $profile->review_note }}</p>
                </div>
            @endif
        </section>

        <section class="tp-review-box">
            <h3>{{ __('portal.onboarding.documents') }}</h3>

            @foreach ($documentTypes as $type)
                @php $doc = $uploads->get($type->id); @endphp
                <div class="tp-doc-row">
                    <div>
                        <div style="font-weight: 500;">{{ $type->name() }}</div>
                        <div style="font-size: 0.8rem; color: #737373;">
                            {{ $type->is_required ? __('portal.onboarding.required') : __('portal.onboarding.optional') }}
                            @if ($doc)
                                · {{ $doc->original_name }}
                            @endif
                        </div>
                    </div>

                    @if ($doc)
                        <a href="{{ route('documents.show', $doc) }}" target="_blank" rel="noopener" class="tp-doc-link">
                            {{ __('portal.onboarding.view') }} ↗
                        </a>
                    @else
                        <span class="tp-doc-missing">{{ __('portal.review.missing_doc') }}</span>
                    @endif
                </div>
            @endforeach
        </section>
    </div>

    <section class="tp-review-box">
        <h3>{{ __('portal.review.history') }}</h3>
        @forelse ($history as $entry)
            <div class="tp-doc-row">
                <div>
                    <div style="font-weight: 500;">
                        {{ \Illuminate\Support\Facades\Lang::has('portal.audit.actions.' . $entry->action)
                            ? __('portal.audit.actions.' . $entry->action)
                            : $entry->action }}
                    </div>
                    @if ($entry->description)
                        <div style="font-size: 0.85rem; color: #737373; margin-top: 2px;">{{ $entry->description }}</div>
                    @endif
                </div>
                <div style="text-align: right; font-size: 0.82rem; color: #737373;">
                    <div>{{ $entry->user?->name ?? '-' }}</div>
                    <div>{{ $entry->created_at?->timezone('Africa/Dar_es_Salaam')->format('d M Y, H:i') }}</div>
                </div>
            </div>
        @empty
            <p style="margin: 0; font-size: 0.9rem; color: #737373;">{{ __('portal.review.no_history') }}</p>
        @endforelse
    </section>
</x-filament-panels::page>
