<?php

namespace App\Http\Controllers;

use App\Models\MemberDocument;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /** Uploaded documents are private: only their owner and the officials who review applications can open them. */
    public function show(Request $request, MemberDocument $document): StreamedResponse
    {
        $user = $request->user();

        abort_unless($document->user_id === $user->id || $user->role->canViewMemberDocuments(), 403);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        // DOC-06: Record in the activity log whenever an official opens another person's private document.
        if ($document->user_id !== $user->id) {
            Audit::record('document_viewed', $document->original_name, $document, [
                'owner_user_id' => $document->user_id,
                'document_type_id' => $document->document_type_id,
            ]);
        }

        return Storage::disk('local')->response($document->path, $document->original_name);
    }
}
