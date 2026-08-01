<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ApprovalHistory;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Approve the specified project.
     */
    public function approve(Request $request, Project $project)
    {
        if (!$request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized.');
        }

        if ($project->status !== 'Submitted') {
            abort(403, 'Only Submitted projects can be approved.');
        }

        $validated = $request->validate([
            'note' => 'nullable|string',
        ]);

        $project->update(['status' => 'Approved']);

        ApprovalHistory::create([
            'project_id' => $project->id,
            'reviewer_id' => $request->user()->id,
            'status' => 'Approved',
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'Project approved successfully.');
    }

    /**
     * Approve and stamp QR code on documents.
     */
    public function approveStamp(Request $request, Project $project)
    {
        if (!$request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized.');
        }

        if ($project->status !== 'Submitted') {
            abort(403, 'Only Submitted projects can be approved.');
        }

        $validated = $request->validate([
            'note' => 'nullable|string',
            'stamps' => 'required|array',
            'stamps.*.document_id' => 'required|integer|exists:documents,id',
            'stamps.*.x' => 'required|numeric',
            'stamps.*.y' => 'required|numeric',
            'stamps.*.page' => 'required|integer|min:1',
        ]);

        // Generate QR code content (URL to validation page)
        $url = route('validate.verify', $project->project_number);
        
        // Generate temporary QR code PNG file
        $qrPath = storage_path('app/temp_qr_' . $project->id . '.png');
        \SimpleSoftwareIO\QrCode\Facades\QrCode::format('png')->size(150)->generate($url, $qrPath);

        foreach ($validated['stamps'] as $stampData) {
            $document = \App\Models\Document::find($stampData['document_id']);
            
            if ($document && $document->project_id === $project->id) {
                $filePath = storage_path('app/private/' . $document->file_path);
                
                if (file_exists($filePath)) {
                    // Use FPDI to stamp the PDF
                    $pdf = new \setasign\Fpdi\Fpdi();
                    $pageCount = $pdf->setSourceFile($filePath);
                    
                    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                        $templateId = $pdf->importPage($pageNo);
                        $size = $pdf->getTemplateSize($templateId);
                        
                        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height']);
                        
                        // Stamp on the specific page selected by the user
                        if ($pageNo === (int) $stampData['page']) {
                            // FPDF/FPDI uses points (pt) or mm. By default mm. 
                            // Our frontend coordinates will be percentages to be resolution independent.
                            // x and y are percentages (0 to 100)
                            $xPos = ($stampData['x'] / 100) * $size['width'];
                            $yPos = ($stampData['y'] / 100) * $size['height'];
                            
                            // Width of QR in PDF (e.g. 30mm)
                            $qrWidth = 30; 
                            
                            $pdf->Image($qrPath, $xPos, $yPos, $qrWidth);
                        }
                    }
                    
                    // Overwrite the original file
                    $pdf->Output($filePath, 'F');
                }
            }
        }

        // Clean up temp QR
        if (file_exists($qrPath)) {
            unlink($qrPath);
        }

        $project->update(['status' => 'Approved']);

        ApprovalHistory::create([
            'project_id' => $project->id,
            'reviewer_id' => $request->user()->id,
            'status' => 'Approved',
            'note' => $validated['note'] ?? 'Approved with Digital Signature',
        ]);

        return redirect()->route('projects.index')->with('success', 'Project approved and documents digitally signed.');
    }

    /**
     * Reject the specified project.
     */
    public function reject(Request $request, Project $project)
    {
        if (!$request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized.');
        }

        if ($project->status !== 'Submitted') {
            abort(403, 'Only Submitted projects can be rejected.');
        }

        $validated = $request->validate([
            'note' => 'required|string',
        ]);

        $project->update(['status' => 'Rejected']);

        ApprovalHistory::create([
            'project_id' => $project->id,
            'reviewer_id' => $request->user()->id,
            'status' => 'Rejected',
            'note' => $validated['note'],
        ]);

        return back()->with('success', 'Project rejected successfully.');
    }

    /**
     * Request revision for the specified project.
     */
    public function revision(Request $request, Project $project)
    {
        if (!$request->user()->hasRole('Penilai')) {
            abort(403, 'Unauthorized.');
        }

        if ($project->status !== 'Submitted') {
            abort(403, 'Only Submitted projects can be sent for revision.');
        }

        $validated = $request->validate([
            'note' => 'required|string',
        ]);

        $project->update(['status' => 'Revision']);

        ApprovalHistory::create([
            'project_id' => $project->id,
            'reviewer_id' => $request->user()->id,
            'status' => 'Revision',
            'note' => $validated['note'],
        ]);

        return back()->with('success', 'Revision requested successfully.');
    }
}
