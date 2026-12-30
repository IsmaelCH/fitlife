<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\NotAnotherUsersName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:admin');
    }

    public function index()
    {
        $users = User::orderBy('id')->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', new NotAnotherUsersName],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => 'required|string|min:8|confirmed',
            'is_admin' => 'sometimes|boolean',
        ]);

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
        ]);

        // is_admin is not in $fillable, so only this admin code can set it
        $user->is_admin = (bool) ($validated['is_admin'] ?? false);
        $user->save();

        if ($user->is_admin) {
            $this->logRoleChange($request, $user);
        }

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function toggleAdmin(Request $request, User $user)
    {
        $user->is_admin = ! $user->is_admin;
        $user->save();

        $this->logRoleChange($request, $user);

        return back()->with('success', 'Admin status updated.');
    }

    // Security log: who changed the role of which user
    private function logRoleChange(Request $request, User $user): void
    {
        Log::channel('security')->warning('Admin role changed', [
            'by_user_id' => $request->user()->id,
            'by_email' => $request->user()->email,
            'user_id' => $user->id,
            'user_email' => $user->email,
            'is_admin' => $user->is_admin,
            'ip' => $request->ip(),
        ]);
    }
}
