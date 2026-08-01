<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(Request $request)
    {
        // Require Penilai role
        if (! $request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized action.');
        }

        $query = User::with('roles');

        if ($request->filled('role')) {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        // Get paginated users with roles
        $users = $query->paginate(10)->withQueryString()->through(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'role' => $user->roles->first() ? $user->roles->first()->name : 'No Role',
                'created_at' => $user->created_at->format('Y-m-d H:i:s'),
            ];
        });

        // If the request expects JSON (API), return JSON
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['users' => $users]);
        }

        // Otherwise return Inertia view
        return Inertia::render('UserManagement/Index', [
            'users' => $users,
            'filters' => $request->only(['role', 'status', 'keyword'])
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:3',
            'role' => 'required|in:Pemohon,Penilai',
            'status' => 'required|in:Aktif,Non-Aktif',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'status' => $validated['status'],
        ]);
        
        $user->assignRole($validated['role']);

        return redirect()->back();
    }

    public function update(Request $request, User $user)
    {
        if (! $request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:3',
            'role' => 'required|in:Pemohon,Penilai',
            'status' => 'required|in:Aktif,Non-Aktif',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->status = $validated['status'];
        
        if (!empty($validated['password'])) {
            $user->password = bcrypt($validated['password']);
        }
        $user->save();

        $user->syncRoles([$validated['role']]);

        return redirect()->back();
    }

    public function destroy(Request $request, User $user)
    {
        if (! $request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized action.');
        }

        $user->delete();

        return redirect()->back();
    }
}
