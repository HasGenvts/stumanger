<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** API Token 管理 */
class ApiTokenController extends Controller
{
    public function index(): View
    {
        return view('admin.ops.tokens', [
            'tokens' => ApiToken::with('user')->orderByDesc('id')->get(),
            'abilities' => [
                'read' => '只读本人数据',
                'read.all' => '只读全校数据',
                'write' => '写入（预留）',
            ],
            'plain' => session('plain_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['in:read,read.all,write'],
            'expires_in_days' => ['nullable', 'integer', 'between:1,3650'],
        ]);

        $plain = 'sm_' . bin2hex(random_bytes(20));

        $token = ApiToken::create([
            'user_id' => auth()->id(),
            'name' => $data['name'],
            'token_hash' => ApiToken::hashToken($plain),
            'abilities_json' => $data['abilities'],
            'expires_at' => isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
        ]);

        Audit::record('api_token.created', $token, '创建 API Token：' . $token->name);

        // 明文只回显一次，之后库里只有 hash
        return back()->with('status', 'Token 已创建，请立即复制保存')->with('plain_token', $plain);
    }

    public function destroy(ApiToken $token): RedirectResponse
    {
        Audit::record('api_token.deleted', $token, '撤销 API Token：' . $token->name);
        $token->delete();

        return back()->with('status', 'Token 已撤销');
    }
}
