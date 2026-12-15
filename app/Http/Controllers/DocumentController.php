<?php

namespace App\Http\Controllers;

use App\Models\MemberDocument;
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

        return Storage::disk('local')->response($document->path, $document->original_name);
    }
}
