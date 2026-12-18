<?php

namespace App\Support;

use Illuminate\Http\Request;

class AuditLogFilters
{
    public static function fromRequest(Request $request): array
    {
        return [
            'action' => trim($request->string('action')->toString()),
            'user' => trim($request->string('user')->toString()),
            'from' => $request->date('from')?->toDateString(),
            'to' => $request->date('to')?->toDateString(),
        ];
    }
}
