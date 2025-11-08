<?php

namespace SMMahfujurRahman\ProjectPlanGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use SMMahfujurRahman\ProjectPlanGenerator\Services\PdfService;

class PdfController extends Controller
{
    protected $pdfService;

    public function __construct(PdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    public function exportPDF(Request $request)
    {
        try {
            $project = $request->input('project');

            if (!$project || !isset($project['id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid project data'
                ], 400);
            }

            // Generate PDF
            $pdfContent = $this->pdfService->generateProjectPDF($project);

            // Sanitize filename
            $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $project['name']);
            $filename = 'Project_Plan_' . $filename . '_' . date('Y-m-d') . '.pdf';

            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0');

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    public function importPDF(Request $request)
    {
        try {
            // Check if file exists
            if (!$request->hasFile('file')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No file uploaded'
                ], 400);
            }

            $file = $request->file('file');

            // Check if file is valid
            if (!$file->isValid()) {
                return response()->json([
                    'success' => false,
                    'message' => 'File upload failed'
                ], 400);
            }

            // Check file extension
            $extension = strtolower($file->getClientOriginalExtension());
            if ($extension !== 'pdf') {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid file type. Please upload a PDF file.'
                ], 400);
            }

            // Check file size (max 10MB)
            if ($file->getSize() > 10240 * 1024) {
                return response()->json([
                    'success' => false,
                    'message' => 'File size exceeds 10MB limit'
                ], 400);
            }

            $pdfContent = file_get_contents($file->getPathname());

            // Extract project data
            $project = $this->pdfService->extractProjectFromPDF($pdfContent);

            return response()->json([
                'success' => true,
                'message' => 'Project imported successfully from PDF',
                'project' => $project
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
