<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use Inertia\Inertia;

class ValidationController extends Controller
{
    /**
     * Verify the authenticity of an approved project document via its project number.
     */
    public function verify($project_number)
    {
        $project = Project::where('project_number', $project_number)
            ->with(['user', 'approvalHistories' => function($q) {
                $q->where('status', 'Approved')->latest();
            }])
            ->first();

        if (!$project) {
            return Inertia::render('Validate', [
                'isValid' => false,
                'message' => 'Document not found in the system.',
            ]);
        }

        if ($project->status !== 'Approved') {
            return Inertia::render('Validate', [
                'isValid' => false,
                'message' => 'Document is not currently approved.',
            ]);
        }

        $approval = $project->approvalHistories->first();

        return Inertia::render('Validate', [
            'isValid' => true,
            'project' => [
                'title' => $project->title,
                'project_number' => $project->project_number,
                'applicant_name' => $project->user->name,
                'approved_at' => $approval ? $approval->created_at->toIso8601String() : $project->updated_at->toIso8601String(),
            ]
        ]);
    }
}
