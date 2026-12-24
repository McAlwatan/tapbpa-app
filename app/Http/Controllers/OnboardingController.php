<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Models\DocumentType;
use App\Models\MemberDocument;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role->isOffice()) {
            return redirect('/office');
        }

        $profile = MemberProfile::forUser($user);

        if ($profile->status === MemberStatus::Active) {
            return redirect('/member');
        }

        $types = DocumentType::forRole($user->role)->get();
        $uploaded = MemberDocument::where('user_id', $user->id)->get()->keyBy('document_type_id');

        $rows = $types->map(fn (DocumentType $type) => [
            'id' => $type->id,
            'name' => $type->name(),
            'required' => $type->is_required,
            'file' => $uploaded[$type->id]->original_name ?? null,
            'url' => isset($uploaded[$type->id]) ? route('documents.show', $uploaded[$type->id]) : null,
        ])->all();

        $status = $profile->status;

        return view('onboarding.show', [
            'status' => $status->value,
            'statusLabel' => $status->label(),
            'step' => $status->step(),
            'steps' => [
                __('portal.onboarding.steps.details'),
                __('portal.onboarding.steps.review'),
                __('portal.onboarding.steps.payment'),
                __('portal.onboarding.steps.welcome'),
            ],
            'editable' => $status->isEditable(),
            'note' => $profile->review_note,
            'registrationInvoice' => Invoice::where('user_id', $user->id)->whereHas('feeType', fn ($q) => $q->where('code', 'registration'))->latest()->first(),
            'values' => [
                'brela_number' => $profile->brela_number,
                'bmt_number' => $profile->bmt_number,
                'region' => $profile->region,
                'address' => $profile->address,
                'is_existing_member' => (bool) $profile->is_existing_member,
                'legacy_member_number' => $profile->legacy_member_number,
                'legacy_joined_year' => $profile->legacy_joined_year,
            ],
            'rows' => $rows,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user->role->isOffice(), 403);

        $profile = MemberProfile::forUser($user);

        // Once an application has been sent, only the office can change its status.
        abort_unless($profile->status->isEditable(), 403);

        $types = DocumentType::forRole($user->role)->get();

        $rules = [
            'brela_number' => ['nullable', 'string', 'max:60'],
            'bmt_number' => ['nullable', 'string', 'max:60'],
            'region' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_existing_member' => ['nullable', 'boolean'],
            'legacy_member_number' => ['nullable', 'string', 'max:80'],
            'legacy_joined_year' => ['nullable', 'string', 'max:10'],
        ];
        foreach ($types as $type) {
            $rules['documents.' . $type->id] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'];
        }

        $data = $request->validate($rules, [
            '*.max' => __('portal.onboarding.too_long'),
            'documents.*.mimes' => __('portal.onboarding.file_type'),
            'documents.*.max' => __('portal.onboarding.file_size'),
            'documents.*.uploaded' => __('portal.onboarding.file_failed'),
            'documents.*.file' => __('portal.onboarding.file_failed'),
        ]);

        $profile->fill([
            'brela_number' => trim((string) ($data['brela_number'] ?? '')) ?: null,
            'bmt_number' => trim((string) ($data['bmt_number'] ?? '')) ?: null,
            'region' => trim((string) ($data['region'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
        ])->save();

        foreach ($types as $type) {
            $file = $request->file('documents.' . $type->id);

            if ($file instanceof UploadedFile) {
                $this->storeDocument($user->id, $type, $file);
            }
        }

        if ($request->input('action') === 'submit') {
            return $this->submit($profile);
        }

        return redirect()->route('onboarding')->with('saved', true);
    }

    private function submit(MemberProfile $profile): RedirectResponse
    {
        $missing = $profile->fresh()->setRelation('user', $profile->user)->missingItems();

        if ($missing) {
            $labels = collect($missing)->map(function (string $item) {
                if (str_starts_with($item, 'doc:')) {
                    $type = DocumentType::where('code', substr($item, 4))->first();

                    return $type ? $type->name() : $item;
                }

                return __('portal.onboarding.items.' . $item);
            })->implode(', ');

            return redirect()->route('onboarding')
                ->with('missing', __('portal.onboarding.missing', ['items' => $labels]));
        }

        $profile->forceFill([
            'status' => MemberStatus::Submitted,
            'submitted_at' => now(),
        ])->save();

        Audit::record('application_submitted', 'Application sent for review', $profile, [], $profile->user);

        return redirect()->route('onboarding');
    }

    private function storeDocument(int $userId, DocumentType $type, UploadedFile $file): void
    {
        $existing = MemberDocument::where('user_id', $userId)->where('document_type_id', $type->id)->first();

        $path = $file->store('members/' . $userId, 'local');

        if ($existing) {
            Storage::disk('local')->delete($existing->path);
        }

        MemberDocument::updateOrCreate(
            ['user_id' => $userId, 'document_type_id' => $type->id],
            [
                'path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime' => $file->getMimeType(),
                'size' => (int) $file->getSize(),
            ],
        );
    }
}
