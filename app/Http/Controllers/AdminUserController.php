<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:254']])['q'] ?? '';
        $users = User::query()->where('is_scheme_admin', false)
            ->when($search !== '', function (Builder $query) use ($search) {
                $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(fn (Builder $match) => $match
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
            })
            ->latest('created_at')->orderByDesc('id')
            ->paginate(20, ['id', 'name', 'email', 'created_at', 'suspended_at'])
            ->withQueryString();

        return view('admin.users', compact('search', 'users'));
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended'],
            'q' => ['nullable', 'string', 'max:254'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $business = User::query()->whereKey($user)->where('is_scheme_admin', false);
        abort_unless($business->exists(), 404);

        if ($data['status'] === 'suspended') {
            $business->whereNull('suspended_at')->update([
                'suspended_at' => now(),
                'session_version' => DB::raw('session_version + 1'),
            ]);
        } else {
            $business->whereNotNull('suspended_at')->update(['suspended_at' => null]);
        }

        return redirect()->route('admin.users.index', $request->only('q', 'page'))
            ->with('status', $data['status'] === 'suspended' ? 'Business account suspended.' : 'Business account reactivated.');
    }
}
