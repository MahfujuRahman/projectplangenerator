<?php

namespace SMMahfujurRahman\ProjectPlanGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use SMMahfujurRahman\ProjectPlanGenerator\Services\PdfService;

class PdfPreviewController extends Controller
{
    protected $pdfService;

    public function __construct(PdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    /**
     * Show the PDF preview development page
     */
    public function index()
    {
        return view('projectplanner::pdf-preview');
    }

    /**
     * Generate and display PDF preview
     */
    public function preview(Request $request)
    {
        try {
            // Get project data from request (sent from frontend)
            $projectData = $request->input('project');

            Log::info('PDF Preview Request Received', [
                'has_project_data' => !empty($projectData),
                'data_type' => gettype($projectData),
                'data_length' => is_string($projectData) ? strlen($projectData) : 0
            ]);

            // If no project data provided, return error
            if (!$projectData) {
                Log::error('No project data provided');
                return response()->json([
                    'error' => 'No project data provided. Please select a project first.'
                ], 400);
            }

            // Decode JSON string if needed
            if (is_string($projectData)) {
                $project = json_decode($projectData, true);
                Log::info('Decoded JSON project data', [
                    'success' => !is_null($project),
                    'is_array' => is_array($project)
                ]);
            } else {
                $project = $projectData;
            }

            // Validate decoded data
            if (!$project || !is_array($project)) {
                Log::error('Invalid project data format', ['project' => $project]);
                return response()->json([
                    'error' => 'Invalid project data format.'
                ], 400);
            }

            Log::info('Generating PDF for project', [
                'name' => $project['name'] ?? 'Unknown',
                'modules_count' => count($project['modules'] ?? [])
            ]);

            $pdfContent = $this->pdfService->generateProjectPDF($project);

            Log::info('PDF generated successfully', [
                'size' => strlen($pdfContent),
                'first_100_chars' => substr($pdfContent, 0, 100)
            ]);

            // Ensure we have content
            if (empty($pdfContent)) {
                Log::error('PDF content is empty!');
                return response()->json(['error' => 'PDF generation failed - empty content'], 500);
            }

            // Return base64-encoded PDF so the frontend can render in-memory
            return response()->json([
                'pdf_base64' => base64_encode($pdfContent),
                'filename' => 'project-preview.pdf'
            ]);

        } catch (\Exception $e) {
            Log::error('PDF Preview Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'error' => 'Failed to generate PDF: ' . $e->getMessage()
            ], 500);
        }
    }

}
