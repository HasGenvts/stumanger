<?php

namespace App\Services;

use App\Models\TranscriptVerification;
use App\Models\User;
use App\Support\Audit;

/** 成绩单验真码：签发 + 公开核验 */
class TranscriptService
{
    public function issue(User $student): TranscriptVerification
    {
        $code = $student->transcriptCode();

        $record = TranscriptVerification::firstOrCreate(
            ['code' => $code],
            ['user_id' => $student->id, 'issued_at' => now(), 'expires_at' => now()->addYears(3)],
        );

        Audit::record('transcript.issued', $record, '签发成绩单验真码：' . $student->name, [], null);

        return $record;
    }

    public function verify(string $code): ?TranscriptVerification
    {
        $record = TranscriptVerification::where('code', strtoupper(trim($code)))->with('user')->first();

        if (! $record || ! $record->isValid()) {
            return null;
        }

        $record->increment('hits');

        return $record;
    }

    public function verifyUrl(User $student): string
    {
        return route('verify.show', ['code' => $student->transcriptCode()]);
    }
}
