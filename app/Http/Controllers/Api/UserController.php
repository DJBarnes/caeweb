<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * User Admin (/useradmin/api/users). The original only listed users; its
 * page's Add, Save and Delete buttons had nothing to call on the server.
 */
class UserController extends Controller
{
    public function index(): Collection
    {
        return User::orderBy('id')->get();
    }

    public function positions(): Collection
    {
        return Position::orderBy('id')->get();
    }

    public function store(Request $request): JsonResponse
    {
        $input = $this->withDefaults($request->validate($this->rules() + ['password' => ['required', 'string', 'min:8']]));

        $user = new User(collect($input)->except('password')->all());
        $user->password = $input['password'];
        $user->save();

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user): User
    {
        $input = $this->withDefaults($request->validate($this->rules($user) + ['password' => ['nullable', 'string', 'min:8']]));

        // Don't let an administrator lock themselves out of User Admin.
        if ($user->is($request->user()) && ! ($input['acc_useradm'] ?? false)) {
            abort(422, 'You cannot remove your own User Admin access.');
        }

        $user->fill(collect($input)->except('password')->all());
        if (! empty($input['password'])) {
            $user->password = $input['password'];
        }
        $user->save();

        return $user;
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete yourself.');

        try {
            $user->delete();
        } catch (QueryException) {
            abort(422, 'This user has shifts or scheduled hours, so they cannot be deleted.');
        }

        return response()->json(null, 204);
    }

    /** Blank text becomes '' and missing permissions become false. */
    private function withDefaults(array $input): array
    {
        foreach (['email', 'phone', 'schedule_color'] as $field) {
            $input[$field] = $input[$field] ?? '';
        }
        foreach (array_keys(User::PERMISSIONS) as $flag) {
            $input[$flag] = (bool) ($input[$flag] ?? false);
        }

        return $input;
    }

    private function rules(?User $user = null): array
    {
        return [
            'username' => ['required', 'string', 'max:16', Rule::unique('users')->ignore($user)],
            'fullname' => ['required', 'string', 'max:40'],
            'position_id' => ['required', 'integer', 'exists:positions,id'],
            'email' => ['nullable', 'email', 'max:40'],
            'phone' => ['nullable', 'digits_between:0,10'],
            'schedule_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ] + array_fill_keys(array_keys(User::PERMISSIONS), ['nullable', 'boolean']);
    }
}
