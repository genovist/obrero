<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores ID and paper photos encrypted on the private "papers" disk, and
 * logs every time someone opens one.
 */
class PaperStore
{
    public function store(User $owner, string $type, UploadedFile $file, array $extra = []): Document
    {
        $path = $owner->id.'/'.$type.'-'.Str::random(24).'.enc';
        Storage::disk('papers')->put($path, Crypt::encryptString(base64_encode($file->get())));

        // A worker re-sending a paper replaces the old one (except work photos).
        if ($type !== 'work_photo') {
            $owner->documents()->where('type', $type)->get()->each(fn (Document $old) => $this->delete($old));
        }

        $doc = new Document(array_merge([
            'type' => $type,
            'path' => $path,
            'mime' => $file->getMimeType() ?: 'image/jpeg',
            'size' => $file->getSize(),
        ], $extra));
        $owner->documents()->save($doc);

        return $doc;
    }

    public function contents(Document $doc): string
    {
        return base64_decode(Crypt::decryptString(Storage::disk('papers')->get($doc->path)));
    }

    /** Owners viewing their own papers are not logged; everyone else is. */
    public function logView(User $viewer, Document $doc, string $reason, ?string $ip): void
    {
        if ($viewer->id === $doc->user_id) {
            return;
        }

        $hour = (int) now()->timezone('Asia/Manila')->format('G');

        AccessLog::create([
            'viewer_id' => $viewer->id,
            'document_id' => $doc->id,
            'subject_id' => $doc->user_id,
            'reason' => $reason,
            'unusual' => $hour < 7 || $hour >= 20,
            'ip_address' => $ip,
        ]);
    }

    public function delete(Document $doc): void
    {
        Storage::disk('papers')->delete($doc->path);
        // Keep the row if anyone viewed it (the access log points at it); otherwise remove it.
        if (AccessLog::where('document_id', $doc->id)->exists()) {
            $doc->forceFill(['path' => '', 'status' => 'deleted'])->save();
        } else {
            $doc->delete();
        }
    }
}
