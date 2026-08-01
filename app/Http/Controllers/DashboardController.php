<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Cache the dashboard data for 5 minutes (300 seconds) per user to improve performance
        // This is crucial for handling millions of records
        $cacheKey = 'dashboard_data_user_' . $user->id;
        
        $data = Cache::remember($cacheKey, 300, function () use ($user) {
            $query = Project::query();
            
            if ($user->hasRole('Pemohon')) {
                $query->where('user_id', $user->id);
            } else if ($user->hasRole('Penilai')) {
                $query->where('status', '!=', 'Draft');
            }

            $stats = [
                'total' => (clone $query)->count(),
                'draft' => (clone $query)->where('status', 'Draft')->count(),
                'submitted' => (clone $query)->where('status', 'Submitted')->count(),
                'revision' => (clone $query)->where('status', 'Revision')->count(),
                'accepted' => (clone $query)->where('status', 'Approved')->count(),
                'rejected' => (clone $query)->where('status', 'Rejected')->count(),
            ];

            // Get 5 most recent projects
            $recentProjects = (clone $query)
                ->with(['user'])
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();

            $charts = null;
            if (!$user->hasRole('Pemohon')) {
                // Projects per Year
                $projectsPerYear = Project::select('year', DB::raw('count(*) as total'))
                    ->groupBy('year')
                    ->orderBy('year', 'asc')
                    ->get()
                    ->toArray();
                    
                // Status Distribution
                $statusDistribution = Project::select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->get()
                    ->toArray();
                    
                // Users by Role
                $usersByRole = DB::table('roles')
                    ->leftJoin('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->select('roles.name as role', DB::raw('count(model_has_roles.model_id) as total'))
                    ->groupBy('roles.name')
                    ->get()
                    ->toArray();
                    
                $charts = [
                    'projectsPerYear' => $projectsPerYear,
                    'statusDistribution' => $statusDistribution,
                    'usersByRole' => $usersByRole,
                ];
            }

            return [
                'stats' => $stats,
                'recentProjects' => $recentProjects,
                'charts' => $charts,
            ];
        });

        return Inertia::render('Dashboard', [
            'stats' => $data['stats'],
            'recentProjects' => $data['recentProjects'],
            'charts' => $data['charts'],
        ]);
    }
}

