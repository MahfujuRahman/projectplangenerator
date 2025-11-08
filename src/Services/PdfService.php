<?php

namespace SMMahfujurRahman\ProjectPlanGenerator\Services;

use Illuminate\Support\Facades\Log;

class PdfService
{
    protected $pdf;

    public function generateProjectPDF($project)
    {
        // Create new PDF document
        $this->pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

        // Set document information
        $this->pdf->SetCreator('Project Plan Generator');
        $this->pdf->SetAuthor($project['team'] . ' Team Members');
        $this->pdf->SetTitle('Project Plan: ' . $project['name']);
        $this->pdf->SetSubject('Professional Project Planning Document');
        $this->pdf->SetKeywords('Project, Planning, Management, ' . $project['name']);

        // Remove default header/footer
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);

        // Set margins
        $this->pdf->SetMargins(15, 15, 15);
        $this->pdf->SetAutoPageBreak(TRUE, 15);

        // Set font
        $this->pdf->SetFont('helvetica', '', 10);

        // Add first page
        $this->pdf->AddPage();

        // Generate content
        $this->addCoverPage($project);
        $this->pdf->AddPage();
        $this->addProjectOverview($project);
        $this->pdf->AddPage();
        $this->addModulesBreakdown($project);
        $this->addMetadataForReImport($project);

        return $this->pdf->Output('', 'S'); // Return as string
    }

    protected function addCoverPage($project)
    {
        // Dark theme background
        $this->pdf->SetFillColor(15, 23, 42);
        $this->pdf->Rect(0, 0, 210, 297, 'F');

        // Top accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(0, 0, 210, 4, 'F');

        // Company branding area
        $this->pdf->SetY(25);
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 8, 'PROJECT PLANNER MANAGEMENT', 0, 1, 'C');

        $this->pdf->Ln(3);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(0, 5, 'By S. M. Mahfujur Rahman', 0, 1, 'C');

        // Main title
        $this->pdf->Ln(8);
        $this->pdf->SetFont('helvetica', 'B', 32);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 14, 'PROJECT PLAN', 0, 1, 'C');

        // Decorative line
        $this->pdf->Ln(5);
        $this->pdf->SetDrawColor(34, 211, 238);
        $this->pdf->SetLineWidth(1.5);
        $lineY = $this->pdf->GetY();
        $this->pdf->Line(70, $lineY, 140, $lineY);

        // Project Name
        $this->pdf->Ln(10);
        $this->pdf->SetFont('helvetica', 'B', 22);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->MultiCell(0, 10, strtoupper($project['name']), 0, 'C');

        // Project Description
        $this->pdf->Ln(5);
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->SetTextColor(203, 213, 225);
        $this->pdf->SetLeftMargin(35);
        $this->pdf->SetRightMargin(35);
        $this->pdf->MultiCell(0, 5, $project['description'], 0, 'C');
        $this->pdf->SetLeftMargin(15);
        $this->pdf->SetRightMargin(15);

        // Status Badge
        $this->pdf->Ln(8);
        $statusConfig = [
            'planning' => ['bg' => [59, 130, 246], 'text' => 'IN PLANNING'],
            'active' => ['bg' => [16, 185, 129], 'text' => 'ACTIVE PROJECT'],
            'on-hold' => ['bg' => [245, 158, 11], 'text' => 'ON HOLD'],
            'completed' => ['bg' => [34, 211, 238], 'text' => 'COMPLETED']
        ];
        $status = $statusConfig[$project['status']] ?? ['bg' => [100, 116, 139], 'text' => strtoupper($project['status'])];

        $badgeWidth = 80;
        $badgeHeight = 10;
        $badgeX = (210 - $badgeWidth) / 2;
        $badgeY = $this->pdf->GetY();

        $this->pdf->SetFillColor($status['bg'][0], $status['bg'][1], $status['bg'][2]);
        $this->pdf->RoundedRect($badgeX, $badgeY, $badgeWidth, $badgeHeight, 2, '1111', 'F');

        $this->pdf->SetXY($badgeX, $badgeY + 1);
        $this->pdf->SetFont('helvetica', 'B', 10);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell($badgeWidth, 8, $status['text'], 0, 1, 'C');

        // Stats Section
        $this->pdf->Ln(10);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 6, 'PROJECT STATISTICS', 0, 1, 'C');

        $this->pdf->Ln(8);

        // Stats container
        $stats = $this->calculateProjectStats($project);
        $containerY = $this->pdf->GetY();

        $this->pdf->SetFillColor(20, 29, 47);
        $this->pdf->RoundedRect(25, $containerY, 160, 110, 3, '1111', 'F');

        $this->pdf->SetDrawColor(34, 211, 238);
        $this->pdf->SetLineWidth(1);
        $this->pdf->RoundedRect(25, $containerY, 160, 110, 3, '1111', 'D');

        // 2-column grid layout
        $leftX = 20;
        $rightX = 20;
        $boxWidth = 80;
        $boxHeight = 18;
        $gapY = 5;
        $currentY = $containerY + 8;

        $startDate = new \DateTime($project['startDate']);
        $endDate = new \DateTime($project['targetEndDate']);
        $duration = $startDate->diff($endDate)->days;

        // Row 1 - ensure horizontal gap between columns
        $gapX = 10; // gap in mm between left and right stat boxes
        $rightX = $leftX + $boxWidth + $gapX;

        $this->addDarkStatRowAt('Start Date', date('M d, Y', strtotime($project['startDate'])), $leftX, $currentY, $boxWidth, $boxHeight);
        $this->addDarkStatRowAt('Target Completion', date('M d, Y', strtotime($project['targetEndDate'])), $rightX, $currentY, $boxWidth, $boxHeight);

        // Row 2
        $currentY += $boxHeight + $gapY;
        $this->addDarkStatRowAt('Total Budget', '$' . number_format($project['budget'], 0), $leftX, $currentY, $boxWidth, $boxHeight);
        $this->addDarkStatRowAt('Budget Per Member', '$' . number_format($project['budget'] / max($project['team'], 1), 0), $rightX, $currentY, $boxWidth, $boxHeight);

        // Row 3
        $currentY += $boxHeight + $gapY;
        $this->addDarkStatRowAt('Team Size', $project['team'] . ' Members', $leftX, $currentY, $boxWidth, $boxHeight);
        $this->addDarkStatRowAt('Overall Progress', $stats['percentage'] . '%', $rightX, $currentY, $boxWidth, $boxHeight);

        // Row 4
        $currentY += $boxHeight + $gapY;
        $this->addDarkStatRowAt('Total Tasks', $stats['total'] . ' Tasks', $leftX, $currentY, $boxWidth, $boxHeight);
        $this->addDarkStatRowAt('Completed Tasks', $stats['completed'] . ' Tasks', $rightX, $currentY, $boxWidth, $boxHeight);

        // Row 5
        $currentY += $boxHeight + $gapY;
        $this->addDarkStatRowAt('Project Duration', $duration . ' Days', $leftX, $currentY, $boxWidth, $boxHeight);
        $this->addDarkStatRowAt('Estimated Hours', number_format($stats['totalHours']) . ' Hours', $rightX, $currentY, $boxWidth, $boxHeight);

        // Footer
        $this->pdf->SetY(270);
        $this->pdf->SetFont('helvetica', 'I', 8);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(0, 4, 'Generated: ' . date('F d, Y \a\t H:i'), 0, 1, 'C');

        $this->pdf->Ln(0);
        $this->pdf->SetFont('helvetica', 'B', 8);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 4, 'CONFIDENTIAL - FOR AUTHORIZED PERSONNEL ONLY', 0, 1, 'C');

        // Bottom accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(0, 293, 210, 4, 'F');
    }

    protected function addDarkStatRowAt($label, $value, $x, $y, $width, $height)
    {
        // Dark stat box
        $this->pdf->SetFillColor(30, 41, 59);
        $this->pdf->RoundedRect($x, $y, $width, $height, 2, '1111', 'F');

        // Border
        $this->pdf->SetDrawColor(59, 130, 246);
        $this->pdf->SetLineWidth(0.4);
        $this->pdf->RoundedRect($x, $y, $width, $height, 2, '1111', 'D');

        // Label
        $this->pdf->SetXY($x + 4, $y + 4);
        $this->pdf->SetFont('helvetica', '', 7);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell($width - 8, 4, strtoupper($label), 0, 0, 'L');

        // Value
        $this->pdf->SetXY($x + 4, $y + 10);
        $this->pdf->SetFont('helvetica', 'B', 10);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell($width - 8, 6, $value, 0, 0, 'L');
    }

    protected function addProjectOverview($project)
    {
        // Dark background for entire page
        $this->pdf->SetFillColor(15, 23, 42);
        $this->pdf->Rect(0, 0, 210, 297, 'F');

        // Top accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(0, 0, 210, 4, 'F');

        // Calculate stats
        $stats = $this->calculateProjectStats($project);

        // Premium Dark Header
        $this->pdf->SetFillColor(20, 29, 47);
        $this->pdf->Rect(10, 18, 190, 22, 'F');

        // Glowing border
        $this->pdf->SetDrawColor(34, 211, 238);
        $this->pdf->SetLineWidth(1.2);
        $this->pdf->Rect(10, 18, 190, 22, 'D');

        $this->pdf->SetXY(15, 24);
        $this->pdf->SetFont('helvetica', 'B', 24);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 12, 'EXECUTIVE SUMMARY', 0, 1, 'C');

        $this->pdf->Ln(12);

        // === PROJECT HEALTH SCORE ===
        $this->pdf->SetY(55);

        // Health Score Box (large, prominent) - Dark theme
        $this->pdf->SetFillColor(20, 29, 47);
        $this->pdf->Rect(15, 55, 180, 40, 'F');

        // Cyan accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(15, 55, 180, 4, 'F');

        // Glowing border
        $this->pdf->SetDrawColor(59, 130, 246);
        $this->pdf->SetLineWidth(1);
        $this->pdf->Rect(15, 55, 180, 40, 'D');

        $this->pdf->SetXY(25, 64);
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(0, 6, 'PROJECT HEALTH SCORE', 0, 1, 'L');

        // Calculate health score
        $healthScore = $this->calculateHealthScore($project, $stats);
        $healthColor = $healthScore >= 80 ? [16, 185, 129] : ($healthScore >= 60 ? [245, 158, 11] : [239, 68, 68]);

        $this->pdf->SetXY(25, 72);
        $this->pdf->SetFont('helvetica', 'B', 40);
        $this->pdf->SetTextColor($healthColor[0], $healthColor[1], $healthColor[2]);
        $this->pdf->Cell(45, 16, $healthScore . '%', 0, 0, 'L');

        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(203, 213, 225);
        $healthStatus = $healthScore >= 80 ? 'EXCELLENT' : ($healthScore >= 60 ? 'GOOD' : 'NEEDS ATTENTION');
        $this->pdf->Cell(0, 16, $healthStatus, 0, 1, 'L');

        $this->pdf->Ln(8);

        // === KEY METRICS DASHBOARD (4 columns) ===
        $y = 107;
        $boxWidth = 44;
        $boxHeight = 38;

        $metrics = [
            ['label' => 'TOTAL MODULES', 'value' => count($project['modules']), 'color' => [59, 130, 246]],
            ['label' => 'TOTAL TASKS', 'value' => $stats['total'], 'color' => [168, 85, 247]],
            ['label' => 'COMPLETED', 'value' => $stats['completed'], 'color' => [16, 185, 129]],
            ['label' => 'PROGRESS', 'value' => $stats['percentage'] . '%', 'color' => [34, 211, 238]],
        ];

        $x = 15;
        foreach ($metrics as $metric) {
            // Dark box background
            $this->pdf->SetFillColor(20, 29, 47);
            $this->pdf->RoundedRect($x, $y, $boxWidth, $boxHeight, 3, '1111', 'F');

            // Top color accent
            $this->pdf->SetFillColor($metric['color'][0], $metric['color'][1], $metric['color'][2]);
            $this->pdf->RoundedRect($x, $y, $boxWidth, 4, 3, '1111', 'F');

            // Glowing border
            $this->pdf->SetDrawColor($metric['color'][0], $metric['color'][1], $metric['color'][2]);
            $this->pdf->SetLineWidth(0.8);
            $this->pdf->RoundedRect($x, $y, $boxWidth, $boxHeight, 3, '1111', 'D');

            // Label
            $this->pdf->SetXY($x + 3, $y + 12);
            $this->pdf->SetFont('helvetica', 'B', 12);
            $this->pdf->SetTextColor(148, 163, 184);
            $this->pdf->Cell($boxWidth - 6, 4, $metric['label'], 0, 0, 'L');

            // Value
            $this->pdf->SetXY($x + 3, $y + 22);
            $this->pdf->SetFont('helvetica', 'B', 28);
            $this->pdf->SetTextColor(255, 255, 255);
            $this->pdf->Cell($boxWidth - 6, 10, $metric['value'], 0, 0, 'L');

            $x += $boxWidth + 2;
        }

        $this->pdf->Ln(8);

        // === PROGRESS VISUALIZATION ===
        $y = 155;
        $this->pdf->SetY($y);

        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(0, 8, 'PROJECT COMPLETION TIMELINE', 0, 1, 'C');

        // Premium progress bar with dark theme
        $barWidth = 180;
        $barHeight = 22;
        $fillWidth = ($stats['percentage'] / 100) * $barWidth;

        $y = $this->pdf->GetY() + 4;

        // Dark background
        $this->pdf->SetFillColor(30, 41, 59);
        $this->pdf->RoundedRect(15, $y, $barWidth, $barHeight, 4, '1111', 'F');

        // Progress fill with gradient cyan
        if ($fillWidth > 0) {
            $this->pdf->SetFillColor(34, 211, 238);
            $this->pdf->RoundedRect(15, $y, $fillWidth, $barHeight, 4, '1111', 'F');
        }

        // Glowing border
        $this->pdf->SetDrawColor(34, 211, 238);
        $this->pdf->SetLineWidth(1);
        $this->pdf->RoundedRect(15, $y, $barWidth, $barHeight, 4, '1111', 'D');

        // Progress text
        $this->pdf->SetXY(15, $y + 6);
        $this->pdf->SetFont('helvetica', 'B', 13);
        $this->pdf->SetTextColor(255, 255, 255);

        $this->pdf->Cell($barWidth, 10, $stats['percentage'] . '% COMPLETE', 0, 1, 'C');

        $this->pdf->Ln(12);

        // === FINANCIAL & TIMELINE OVERVIEW (2 columns) ===
        $y = $this->pdf->GetY() + 5;

        // Financial Column - Dark theme
        $this->pdf->SetFillColor(20, 29, 47);
        $this->pdf->RoundedRect(15, $y, 87, 58, 3, '1111', 'F');

        // Cyan top accent
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->RoundedRect(15, $y, 87, 4, 3, '1111', 'F');

        // Border
        $this->pdf->SetDrawColor(59, 130, 246);
        $this->pdf->SetLineWidth(0.8);
        $this->pdf->RoundedRect(15, $y, 87, 58, 3, '1111', 'D');

        $this->pdf->SetXY(18, $y + 10);
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 6, 'FINANCIAL SUMMARY', 0, 1);

        $this->pdf->SetXY(18, $y + 20);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Total Budget', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 5, '$' . number_format($project['budget']), 0, 1);

        $budgetPerMember = $project['team'] > 0 ? round($project['budget'] / $project['team']) : 0;
        $this->pdf->SetXY(18, $y + 28);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Per Team Member', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 5, '$' . number_format($budgetPerMember), 0, 1);

        $this->pdf->SetXY(18, $y + 36);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Team Size', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 5, $project['team'] . ' members', 0, 1);

        $this->pdf->SetXY(18, $y + 44);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Cost per Hour', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(34, 211, 238);
        $costPerHour = $stats['totalHours'] > 0 ? round($project['budget'] / $stats['totalHours'], 2) : 0;
        $this->pdf->Cell(0, 5, '$' . number_format($costPerHour, 2), 0, 1);

        // Timeline Column - Dark theme
        $this->pdf->SetFillColor(20, 29, 47);
        $this->pdf->RoundedRect(108, $y, 87, 58, 3, '1111', 'F');

        // Cyan top accent
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->RoundedRect(108, $y, 87, 4, 3, '1111', 'F');

        // Border
        $this->pdf->SetDrawColor(59, 130, 246);
        $this->pdf->SetLineWidth(0.8);
        $this->pdf->RoundedRect(108, $y, 87, 58, 3, '1111', 'D');

        $startDate = new \DateTime($project['startDate']);
        $endDate = new \DateTime($project['targetEndDate']);
        $interval = $startDate->diff($endDate);
        $duration = $interval->days;

        $this->pdf->SetXY(111, $y + 10);
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 6, 'TIMELINE OVERVIEW', 0, 1);

        $this->pdf->SetXY(111, $y + 20);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Start Date', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 5, date('M d, Y', strtotime($project['startDate'])), 0, 1);

        $this->pdf->SetXY(111, $y + 28);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Target End Date', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 5, date('M d, Y', strtotime($project['targetEndDate'])), 0, 1);

        $this->pdf->SetXY(111, $y + 36);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Duration', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(0, 5, $duration . ' days', 0, 1);

        $this->pdf->SetXY(111, $y + 44);
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(148, 163, 184);
        $this->pdf->Cell(45, 5, 'Total Hours', 0, 0);
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 5, number_format($stats['totalHours']) . ' hrs', 0, 1);

        // Bottom accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(0, 293, 210, 4, 'F');
    }

    protected function calculateHealthScore($project, $stats)
    {
        $score = 0;

        // Progress weight: 40%
        $score += ($stats['percentage'] * 0.4);

        // Budget efficiency weight: 20%
        $budgetEfficiency = $project['team'] > 0 && $project['budget'] > 0 ?
            min(100, ($project['budget'] / $project['team']) / 100) : 50;
        $score += ($budgetEfficiency * 0.2);

        // Task completion rate weight: 30%
        $completionRate = $stats['total'] > 0 ? ($stats['completed'] / $stats['total']) * 100 : 0;
        $score += ($completionRate * 0.3);

        // Module count weight: 10%
        $moduleScore = min(100, count($project['modules']) * 10);
        $score += ($moduleScore * 0.1);

        return round($score);
    }

    protected function addModulesBreakdown($project)
    {
        // Dark background for entire page
        $this->pdf->SetFillColor(15, 23, 42);
        $this->pdf->Rect(0, 0, 210, 297, 'F');

        // Top accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(0, 0, 210, 4, 'F');

        // Premium Dark Header
        $this->pdf->SetFillColor(20, 29, 47);
        $this->pdf->Rect(10, 18, 190, 22, 'F');

        // Glowing border
        $this->pdf->SetDrawColor(34, 211, 238);
        $this->pdf->SetLineWidth(1.2);
        $this->pdf->Rect(10, 18, 190, 22, 'D');

        $this->pdf->SetXY(15, 24);
        $this->pdf->SetFont('helvetica', 'B', 24);
        $this->pdf->SetTextColor(34, 211, 238);
        $this->pdf->Cell(0, 12, 'MODULES BREAKDOWN', 0, 1, 'C');

        $this->pdf->Ln(10);

        foreach ($project['modules'] as $index => $module) {
            // Check if we need a new page
            if ($this->pdf->GetY() > 220) {
                $this->pdf->AddPage();

                // Dark background for new page
                $this->pdf->SetFillColor(15, 23, 42);
                $this->pdf->Rect(0, 0, 210, 297, 'F');

                // Top accent bar
                $this->pdf->SetFillColor(34, 211, 238);
                $this->pdf->Rect(0, 0, 210, 4, 'F');

                $this->pdf->SetY(20);
            }

            $y = $this->pdf->GetY();

            // Module Header Card - Dark theme
            $this->pdf->SetFillColor(20, 29, 47);
            $this->pdf->RoundedRect(15, $y, 180, 18, 3, '1111', 'F');

            // Colored accent bar (top)
            $accentColors = [
                [34, 211, 238],   // Cyan
                [59, 130, 246],   // Blue
                [168, 85, 247],   // Purple
                [16, 185, 129],   // Green
                [245, 158, 11],   // Orange
            ];
            $color = $accentColors[$index % count($accentColors)];
            $this->pdf->SetFillColor($color[0], $color[1], $color[2]);
            $this->pdf->RoundedRect(15, $y, 180, 4, 3, '1111', 'F');

            // Glowing border
            $this->pdf->SetDrawColor($color[0], $color[1], $color[2]);
            $this->pdf->SetLineWidth(1);
            $this->pdf->RoundedRect(15, $y, 180, 18, 3, '1111', 'D');

            // Module number badge
            $this->pdf->SetXY(20, $y + 6);
            $this->pdf->SetFont('helvetica', 'B', 11);
            $this->pdf->SetTextColor($color[0], $color[1], $color[2]);
            $this->pdf->Cell(15, 8, str_pad($index + 1, 2, '0', STR_PAD_LEFT), 0, 0, 'C');

            // Module name
            $this->pdf->SetXY(38, $y + 6);
            $this->pdf->SetFont('helvetica', 'B', 12);
            $this->pdf->SetTextColor(255, 255, 255);
            $this->pdf->Cell(100, 8, strtoupper($module['name']), 0, 0, 'L');

            // Module progress indicator
            $moduleStats = $this->calculateModuleStats($module);
            $this->pdf->SetXY(145, $y + 6);
            $this->pdf->SetFont('helvetica', 'B', 11);
            $progressColor = $moduleStats['percentage'] >= 80 ? [16, 185, 129] : ($moduleStats['percentage'] >= 50 ? [34, 211, 238] : [245, 158, 11]);
            $this->pdf->SetTextColor($progressColor[0], $progressColor[1], $progressColor[2]);
            $this->pdf->Cell(45, 8, $moduleStats['percentage'] . '% COMPLETE', 0, 0, 'R');

            $this->pdf->Ln(16);

            // Description box (if exists) - Dark theme
            if (!empty($module['description'])) {
                $this->pdf->SetFillColor(20, 29, 47);
                $y = $this->pdf->GetY() + 2;
                $this->pdf->RoundedRect(15, $y, 180, 12, 2, '1111', 'F');

                // Border
                $this->pdf->SetDrawColor(59, 130, 246);
                $this->pdf->SetLineWidth(0.5);
                $this->pdf->RoundedRect(15, $y, 180, 12, 2, '1111', 'D');

                $this->pdf->SetXY(18, $y + 3);
                $this->pdf->SetFont('helvetica', 'I', 9);
                $this->pdf->SetTextColor(148, 163, 184);
                $this->pdf->MultiCell(174, 4, $module['description'], 0, 'L');
                $this->pdf->Ln(8);
            }

            // Module metadata (2 columns) - Dark theme
            $y = $this->pdf->GetY() + 2;

            // Left column
            $this->pdf->SetFillColor(20, 29, 47);
            $this->pdf->RoundedRect(15, $y, 87, 16, 2, '1111', 'F');

            $this->pdf->SetDrawColor(34, 211, 238);
            $this->pdf->SetLineWidth(0.5);
            $this->pdf->RoundedRect(15, $y, 87, 16, 2, '1111', 'D');

            $this->pdf->SetXY(18, $y + 4);
            $this->pdf->SetFont('helvetica', '', 7);
            $this->pdf->SetTextColor(148, 163, 184);
            $this->pdf->Cell(40, 4, 'TARGET DATE', 0, 0, 'L');
            $this->pdf->SetFont('helvetica', 'B', 9);
            $this->pdf->SetTextColor(34, 211, 238);
            $this->pdf->Cell(0, 4, date('M d, Y', strtotime($module['targetEndDate'])), 0, 1, 'L');

            $this->pdf->SetXY(18, $y + 9);
            $this->pdf->SetFont('helvetica', '', 7);
            $this->pdf->SetTextColor(148, 163, 184);
            $this->pdf->Cell(40, 4, 'TOTAL TASKS', 0, 0, 'L');
            $this->pdf->SetFont('helvetica', 'B', 9);
            $this->pdf->SetTextColor(255, 255, 255);
            $this->pdf->Cell(0, 4, $moduleStats['total'] . ' tasks', 0, 1, 'L');

            // Right column
            $this->pdf->SetFillColor(20, 29, 47);
            $this->pdf->RoundedRect(108, $y, 87, 16, 2, '1111', 'F');

            $this->pdf->SetDrawColor(34, 211, 238);
            $this->pdf->SetLineWidth(0.5);
            $this->pdf->RoundedRect(108, $y, 87, 16, 2, '1111', 'D');

            $this->pdf->SetXY(111, $y + 4);
            $this->pdf->SetFont('helvetica', '', 7);
            $this->pdf->SetTextColor(148, 163, 184);
            $this->pdf->Cell(40, 4, 'COMPLETED', 0, 0, 'L');
            $this->pdf->SetFont('helvetica', 'B', 9);
            $this->pdf->SetTextColor(16, 185, 129);
            $this->pdf->Cell(0, 4, $moduleStats['completed'] . ' tasks', 0, 1, 'L');

            $this->pdf->SetXY(111, $y + 9);
            $this->pdf->SetFont('helvetica', '', 7);
            $this->pdf->SetTextColor(148, 163, 184);
            $this->pdf->Cell(40, 4, 'PENDING', 0, 0, 'L');
            $this->pdf->SetFont('helvetica', 'B', 9);
            $this->pdf->SetTextColor(245, 158, 11);
            $this->pdf->Cell(0, 4, ($moduleStats['total'] - $moduleStats['completed']) . ' tasks', 0, 1, 'L');

            $this->pdf->Ln(6);

            // Premium progress bar for module - Dark theme
            $y = $this->pdf->GetY();
            $barWidth = 180;
            $barHeight = 12;
            $fillWidth = ($moduleStats['percentage'] / 100) * $barWidth;

            // Dark background
            $this->pdf->SetFillColor(30, 41, 59);
            $this->pdf->RoundedRect(15, $y, $barWidth, $barHeight, 2, '1111', 'F');

            // Progress fill
            if ($fillWidth > 0) {
                $this->pdf->SetFillColor($color[0], $color[1], $color[2]);
                $this->pdf->RoundedRect(15, $y, $fillWidth, $barHeight, 2, '1111', 'F');
            }

            // Glowing border
            $this->pdf->SetDrawColor($color[0], $color[1], $color[2]);
            $this->pdf->SetLineWidth(0.5);
            $this->pdf->RoundedRect(15, $y, $barWidth, $barHeight, 2, '1111', 'D');

            // Progress text (draw after background so it's visible)
            $this->pdf->SetXY(15, $y + 2);
            $this->pdf->SetFont('helvetica', 'B', 9);
            $this->pdf->SetTextColor(255, 255, 255);
            $this->pdf->Cell($barWidth, 8, $moduleStats['percentage'] . '% COMPLETE', 0, 1, 'C');


            $this->pdf->Ln(13);

            // Tasks Table (Dark Premium Design)
            if (!empty($module['subModules'])) {
                // Table Header - Dark
                $this->pdf->SetFillColor(20, 29, 47);
                $this->pdf->SetFont('helvetica', 'B', 8);
                $this->pdf->SetTextColor(34, 211, 238);

                $headerY = $this->pdf->GetY();
                $this->pdf->RoundedRect(15, $headerY, 180, 9, 2, '1111', 'F');

                $this->pdf->SetXY(15, $headerY + 2);
                $this->pdf->Cell(10, 6, '#', 0, 0, 'C');
                $this->pdf->Cell(75, 6, 'TASK NAME', 0, 0, 'L');
                $this->pdf->Cell(22, 6, 'HOURS', 0, 0, 'C');
                $this->pdf->Cell(28, 6, 'DUE DATE', 0, 0, 'C');
                $this->pdf->Cell(20, 6, 'PRIORITY', 0, 0, 'C');
                $this->pdf->Cell(25, 6, 'STATUS', 0, 1, 'C');

                $this->pdf->Ln(2);

                // Table Rows - Dark theme
                $this->pdf->SetFont('helvetica', '', 8);
                foreach ($module['subModules'] as $subIndex => $sub) {
                    // Alternate row colors (dark)
                    $rowColor = ($subIndex % 2 == 0) ? [20, 29, 47] : [30, 41, 59];
                    $this->pdf->SetFillColor($rowColor[0], $rowColor[1], $rowColor[2]);

                    $y = $this->pdf->GetY();

                    // Row background
                    $this->pdf->Rect(15, $y, 180, 8, 'F');

                    // Status indicator bar (left edge)
                    $statusColor = $sub['isComplete'] ? [16, 185, 129] : [245, 158, 11];
                    $this->pdf->SetFillColor($statusColor[0], $statusColor[1], $statusColor[2]);
                    $this->pdf->Rect(15, $y, 3, 8, 'F');

                    // Row data
                    $this->pdf->SetXY(15, $y + 1);
                    $this->pdf->SetTextColor(148, 163, 184);

                    $this->pdf->Cell(10, 6, str_pad($subIndex + 1, 2, '0', STR_PAD_LEFT), 0, 0, 'C');

                    $this->pdf->SetTextColor(203, 213, 225);
                    $this->pdf->Cell(75, 6, substr($sub['name'], 0, 45), 0, 0, 'L');

                    $this->pdf->SetFont('helvetica', 'B', 8);
                    $this->pdf->SetTextColor(255, 255, 255);
                    $this->pdf->Cell(22, 6, $sub['estimatedEffort'], 0, 0, 'C');

                    $this->pdf->SetFont('helvetica', '', 8);
                    $this->pdf->SetTextColor(148, 163, 184);
                    $this->pdf->Cell(28, 6, date('M d, Y', strtotime($sub['targetEndDate'])), 0, 0, 'C');

                    // Priority badge
                    $priority = $sub['priority'] ?? 'Medium';
                    $priorityColor = $priority === 'High' ? [239, 68, 68] : ($priority === 'Low' ? [16, 185, 129] : [245, 158, 11]);
                    $this->pdf->SetTextColor($priorityColor[0], $priorityColor[1], $priorityColor[2]);
                    $this->pdf->SetFont('helvetica', 'B', 7);
                    $this->pdf->Cell(20, 6, strtoupper($priority), 0, 0, 'C');

                    // Status badge - NO EMOJIS
                    $statusText = $sub['isComplete'] ? 'DONE' : 'PENDING';
                    $this->pdf->SetFont('helvetica', 'B', 7);
                    $this->pdf->SetTextColor($statusColor[0], $statusColor[1], $statusColor[2]);
                    $this->pdf->Cell(25, 6, $statusText, 0, 1, 'C');
                }
            }

            $this->pdf->Ln(12);
        }

        // Bottom accent bar
        $this->pdf->SetFillColor(34, 211, 238);
        $this->pdf->Rect(0, 293, 210, 4, 'F');
    }

    protected function addStatCard($label, $value, $r, $g, $b)
    {
        $this->pdf->SetFillColor(241, 245, 249);
        $this->pdf->Rect(15, $this->pdf->GetY(), 170, 12, 'F');

        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetTextColor($r, $g, $b);
        $this->pdf->Cell(100, 12, $label . ':', 0, 0, 'L');

        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 12, $value, 0, 1, 'R');
    }

    protected function addMetadataForReImport($project)
    {
        // Encode project data as base64
        $jsonData = json_encode($project);
        $base64Data = base64_encode($jsonData);

        // Store in PDF custom metadata/keywords (this is more reliable)
        $this->pdf->SetKeywords('ProjectPlanData:' . $base64Data);

        // NO EXTRA PAGE - Metadata is stored in Keywords field only
        Log::info('Metadata added to PDF. Base64 length: ' . strlen($base64Data));
    }

    protected function calculateProjectStats($project)
    {
        $total = 0;
        $completed = 0;
        $totalHours = 0;

        foreach ($project['modules'] as $module) {
            foreach ($module['subModules'] as $sub) {
                $total++;
                $totalHours += $sub['estimatedEffort'];
                if ($sub['isComplete']) {
                    $completed++;
                }
            }
        }

        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total > 0 ? round(($completed / $total) * 100) : 0,
            'totalHours' => $totalHours
        ];
    }

    protected function calculateModuleStats($module)
    {
        $total = count($module['subModules']);
        $completed = 0;

        foreach ($module['subModules'] as $sub) {
            if ($sub['isComplete']) {
                $completed++;
            }
        }

        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total > 0 ? round(($completed / $total) * 100) : 0
        ];
    }

    public function extractProjectFromPDF($pdfContent)
    {
        Log::info('PDF Content Length: ' . strlen($pdfContent));

        // Method 1: Try to extract from PDF metadata (Keywords field)
        $metadataPattern = '/\/Keywords\s*\((.*?)\)/s';
        if (preg_match($metadataPattern, $pdfContent, $metadataMatches)) {
            Log::info('Found Keywords metadata');
            $keywords = $metadataMatches[1];
            Log::info('Raw keywords (first 200): ' . substr($keywords, 0, 200));

            // Check for UTF-16 BOM to determine encoding
            $isUTF16BE = (substr($keywords, 0, 2) === "\xFE\xFF");
            $isUTF16LE = (substr($keywords, 0, 2) === "\xFF\xFE");
            $encoding = 'UTF-16BE'; // Default to Big Endian (TCPDF default)

            // Remove BOM
            if ($isUTF16BE || $isUTF16LE) {
                $keywords = substr($keywords, 2); // Remove 2-byte BOM
                $encoding = $isUTF16BE ? 'UTF-16BE' : 'UTF-16LE';
                Log::info('Removed BOM, encoding: ' . $encoding);
            }

            // Check if still has null bytes (UTF-16 encoded)
            if (strpos($keywords, "\x00") !== false) {
                Log::info('Detected UTF-16 encoding, converting to UTF-8');
                // Convert based on detected encoding
                $keywords = mb_convert_encoding($keywords, 'UTF-8', $encoding);
                Log::info('After UTF-16 conversion: ' . substr($keywords, 0, 200));
            }

            // Remove any remaining special characters
            $keywords = str_replace(["\xEF\xBB\xBF", "þÿ", "\xFE", "\xFF", "þ", "ÿ"], '', $keywords);
            Log::info('After cleanup (first 200): ' . substr($keywords, 0, 200));

            // Try to extract using regex
            $extractedData = null;

            if (preg_match('/ProjectPlanData:([A-Za-z0-9\+\/=]+)/', $keywords, $dataMatch)) {
                $extractedData = $dataMatch[1];
                Log::info('Regex extraction successful, length: ' . strlen($extractedData));
            } else {
                Log::warning('Regex extraction failed');
                Log::info('Hex dump of first 100 chars: ' . bin2hex(substr($keywords, 0, 100)));
            }

            if ($extractedData) {
                // Clean up any remaining artifacts
                $base64Data = preg_replace('/[^A-Za-z0-9\+\/=]/', '', $extractedData);
                Log::info('Cleaned base64 data length: ' . strlen($base64Data));

                $jsonString = base64_decode($base64Data);
                if ($jsonString !== false && strlen($jsonString) > 0) {
                    Log::info('Decoded JSON length: ' . strlen($jsonString));
                    $project = json_decode($jsonString, true);
                    if ($project && is_array($project)) {
                        Log::info('Successfully extracted project from PDF metadata');
                        return $project;
                    } else {
                        Log::warning('Failed to decode JSON from metadata: ' . json_last_error_msg());
                        Log::warning('First 100 chars of JSON: ' . substr($jsonString, 0, 100));
                    }
                } else {
                    Log::warning('Base64 decode failed for metadata');
                }
            }
        }

        // Method 2: Try to extract from page content
        $pattern = '/<<<PROJECT_DATA_BEGIN>>>(.*?)<<<PROJECT_DATA_END>>>/s';

        if (preg_match($pattern, $pdfContent, $matches)) {
            Log::info('Pattern matched! Raw match length: ' . strlen($matches[1]));

            // Remove whitespace and newlines from base64 data
            $base64Data = preg_replace('/\s+/', '', $matches[1]);
            Log::info('Base64 data length after cleanup: ' . strlen($base64Data));

            // Decode base64
            $jsonString = base64_decode($base64Data);

            if ($jsonString === false) {
                throw new \Exception('Failed to decode project data from PDF.');
            }

            Log::info('JSON decoded successfully, length: ' . strlen($jsonString));

            // Decode JSON
            $project = json_decode($jsonString, true);

            if ($project && is_array($project)) {
                Log::info('Project data extracted successfully from page content');
                return $project;
            } else {
                $jsonError = json_last_error_msg();
                throw new \Exception('Invalid project data format in PDF. JSON Error: ' . $jsonError);
            }
        }

        // Pattern didn't match - let's check what markers are in the PDF
        Log::warning('Pattern did not match. Checking for markers...');
        if (strpos($pdfContent, 'PROJECT_DATA_BEGIN') !== false) {
            Log::info('Found PROJECT_DATA_BEGIN marker');
        } else {
            Log::warning('PROJECT_DATA_BEGIN marker not found');
        }

        if (strpos($pdfContent, 'PROJECT_DATA_END') !== false) {
            Log::info('Found PROJECT_DATA_END marker');
        } else {
            Log::warning('PROJECT_DATA_END marker not found');
        }

        throw new \Exception('Could not extract project data from PDF. This PDF may not have been generated by Project Plan Generator.');
    }
}
