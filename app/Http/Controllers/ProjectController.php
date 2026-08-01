<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Project::query()->with(['user', 'documents']);

        // Role-based visibility
        if ($user->hasRole('Pemohon')) {
            $query->where('user_id', $user->id);
        } else if ($user->hasRole('Penilai')) {
            $query->where('status', '!=', 'Draft');
        }

        // Apply filters (FR-010)
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('project_number', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $projects = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['projects' => $projects]);
        }

        return Inertia::render('ProjectManagement/Index', [
            'projects' => $projects,
            'filters' => $request->only(['year', 'status', 'keyword'])
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // FR-007: Pemohon dapat membuat project.
        if (! $request->user()->hasRole('Pemohon')) {
            abort(403, 'Only Pemohon can create projects.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'year' => 'required|integer|min:2000|max:' . (date('Y') + 5),
        ]);

        $project = new Project($validated);
        $project->user_id = $request->user()->id;
        $project->status = 'Draft';
        $project->project_number = 'PRJ-' . date('Y') . '-' . strtoupper(Str::random(6));
        $project->save();

        return redirect()->back()->with('success', 'Project created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Project $project)
    {
        // Ensure user owns project or is Penilai
        if ($request->user()->hasRole('Pemohon') && $project->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        $project->load(['user', 'documents', 'approvalHistories.reviewer']);
        
        // Sort histories by latest
        $project->approvalHistories = $project->approvalHistories->sortByDesc('created_at')->values();

        return Inertia::render('ProjectManagement/Show', [
            'project' => $project,
        ]);
    }

    /**
     * Display the visual stamping UI for approval.
     */
    public function stamp(Request $request, Project $project)
    {
        if (!$request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized.');
        }

        if ($project->status !== 'Submitted') {
            abort(403, 'Only Submitted projects can be approved.');
        }

        $project->load(['documents']);

        return Inertia::render('ProjectManagement/Stamp', [
            'project' => $project,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Project $project)
    {
        // Ensure user owns project or is admin
        if ($request->user()->hasRole('Pemohon') && $project->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        // FR-008: Hanya dapat dilakukan ketika status Draft atau Revision.
        if (!in_array($project->status, ['Draft', 'Revision'])) {
            abort(403, 'Project can only be edited when status is Draft or Revision.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'year' => 'required|integer',
        ]);

        $project->update($validated);

        return redirect()->back()->with('success', 'Project updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Project $project)
    {
        // Ensure user owns project
        if ($request->user()->hasRole('Pemohon') && $project->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        // FR-009: Hanya Draft.
        if ($project->status !== 'Draft') {
            abort(403, 'Only Draft projects can be deleted.');
        }

        $project->delete();

        return redirect()->back()->with('success', 'Project deleted successfully.');
    }

    /**
     * Submit project for review (FR-014)
     */
    public function submit(Request $request, Project $project)
    {
        if (!$request->user()->hasRole('Pemohon') || $project->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        if (!in_array($project->status, ['Draft', 'Revision'])) {
            abort(403, 'Only Draft or Revision projects can be submitted.');
        }

        if (!$project->documents()->exists()) {
            return back()->withErrors(['error' => 'All required documents must be uploaded before submitting.']);
        }

        $project->update([
            'status' => 'Submitted',
            'submitted_at' => now(),
        ]);

        return back()->with('success', 'Project submitted successfully.');
    }

    /**
     * Export projects to CSV.
     */
    public function export(Request $request)
    {
        $user = $request->user();
        $query = Project::query()->with(['user']);

        // Role-based visibility
        if ($user->hasRole('Pemohon')) {
            $query->where('user_id', $user->id);
        } else if ($user->hasRole('Penilai')) {
            $query->where('status', '!=', 'Draft');
        }

        // Apply filters (FR-010)
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('project_number', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $projects = $query->orderBy('created_at', 'desc')->get();

        $filename = "projects_export_" . date('Y-m-d_H-i-s') . ".csv";

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($projects) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Project Number', 'Title', 'Year', 'Status', 'Applicant Name', 'Created At']);

            foreach ($projects as $project) {
                fputcsv($file, [
                    $project->project_number,
                    $project->title,
                    $project->year,
                    $project->status,
                    $project->user->name ?? 'Unknown',
                    $project->created_at->format('Y-m-d H:i:s')
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
