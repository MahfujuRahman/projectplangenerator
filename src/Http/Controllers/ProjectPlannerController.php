<?php

namespace SMMahfujurRahman\ProjectPlanGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProjectPlannerController extends Controller
{
    /**
     * Display the project planner dashboard.
     */
    public function index()
    {
        // Pass configuration to the view
        $config = $this->getFrontendConfig();

        return view('projectplanner::index', compact('config'));
    }

    /**
     * Get configuration for frontend.
     */
    public function getConfig()
    {
        return response()->json($this->getFrontendConfig());
    }

    /**
     * Get frontend configuration.
     */
    private function getFrontendConfig()
    {
        return [
            'enabled' => config('projectplanner.enabled', true),
            'webPath' => config('projectplanner.web_path', '/project-planner'),
            'appName' => config('projectplanner.ui.app_name', 'Project Planner'),
            'theme' => config('projectplanner.ui.theme', 'dark'),
            'dateFormat' => config('projectplanner.ui.date_format', 'Y-m-d'),
            'displayDateFormat' => config('projectplanner.ui.display_date_format', 'M d, Y'),
            'features' => config('projectplanner.features', []),
            'importExport' => [
                'pdf' => config('projectplanner.import_export.pdf', []),
                'excel' => config('projectplanner.import_export.excel', []),
            ],
            'storage' => [
                'keyPrefix' => config('projectplanner.storage.key_prefix', 'project_planner_'),
            ],
        ];
    }
}
