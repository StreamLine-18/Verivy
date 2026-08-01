<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * Store a newly created document in storage.
     */
    public function store(Request $request, Project $project)
    {
        // Must be Pemohon
        if (!$request->user()->hasRole('Pemohon')) {
            abort(403, 'Only Pemohon can upload documents.');
        }

        // Must own project
        if ($project->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        // Must be Draft or Revision
        if (!in_array($project->status, ['Draft', 'Revision'])) {
            abort(403, 'Documents can only be uploaded when project is Draft or Revision.');
        }

        $validated = $request->validate([
            'document' => 'required|file|mimes:pdf|max:10240', // Max 10MB, PDF only
        ]);

        $file = $request->file('document');
        $fileName = $file->getClientOriginalName();
        $filePath = $file->store('documents');

        $project->documents()->create([
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);

        return back()->with('success', 'Document uploaded successfully.');
    }

    /**
     * Download the specified document.
     */
    public function download(Request $request, Document $document)
    {
        $project = $document->project;
        $user = $request->user();

        // Must be Penilai OR the Pemohon who owns the project
        if (!$user->hasRole('Penilai') && !($user->hasRole('Pemohon') && $project->user_id === $user->id)) {
            abort(403, 'Unauthorized to download this document.');
        }

        if (!Storage::exists($document->file_path)) {
            abort(404, 'File not found on server.');
        }

        return Storage::download($document->file_path, $document->file_name);
    }

    /**
     * Remove the specified document from storage.
     */
    public function destroy(Request $request, Document $document)
    {
        $project = $document->project;

        // Must be Pemohon
        if (!$request->user()->hasRole('Pemohon')) {
            abort(403, 'Only Pemohon can delete documents.');
        }

        // Must own project
        if ($project->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized.');
        }

        // Must be Draft or Revision
        if (!in_array($project->status, ['Draft', 'Revision'])) {
            abort(403, 'Documents can only be deleted when project is Draft or Revision.');
        }

        Storage::delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document deleted successfully.');
    }
}
