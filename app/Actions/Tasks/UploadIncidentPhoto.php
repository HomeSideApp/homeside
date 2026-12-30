<?php

namespace App\Actions\Tasks;

use App\Models\Incident;
use App\Models\IncidentPhoto;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an incident photo on the private local disk (JPG/PNG/WEBP, max 10 MB).
 */
final class UploadIncidentPhoto
{
    private const int MAX_BYTES = 10 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Incident $incident, UploadedFile $file, User $actor, ?int $sortOrder = null): IncidentPhoto
    {
        $this->guard->assertWrite($actor, $incident->household_id);

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'photos' => 'Unsupported photo type.',
            ]);
        }
        if ((int) $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'photos' => 'The photo is too large.',
            ]);
        }

        $member = $this->guard->member($actor, $incident->household);
        $extension = Str::lower($file->getClientOriginalExtension() ?: 'jpg');
        $directory = 'tasks/incidents/'.$incident->household_id.'/'.$incident->id;
        $filename = Str::uuid().'.'.$extension;
        $path = $file->storeAs($directory, $filename, 'local');

        if ($sortOrder === null) {
            $sortOrder = (int) IncidentPhoto::query()->where('incident_id', $incident->id)->max('sort_order') + 1;
        }

        return IncidentPhoto::query()->create([
            'incident_id' => $incident->id,
            'disk' => 'local',
            'path' => $path !== false ? $path : $directory.'/'.$filename,
            'mime' => $mime,
            'size' => (int) $file->getSize(),
            'original_filename' => $file->getClientOriginalName(),
            'sort_order' => $sortOrder,
            'uploaded_by_member_id' => $member?->id,
        ])->load('uploadedByMember');
    }
}
