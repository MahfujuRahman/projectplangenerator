<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PDF Preview - Development</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        h1 {
            color: #22d3ee;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .info {
            background: #1e293b;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #22d3ee;
            margin-bottom: 20px;
        }
        .info ul {
            margin-left: 20px;
            margin-top: 10px;
        }
        .info li {
            margin: 5px 0;
        }
        .controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 12px 24px;
            background: #22d3ee;
            color: #0f172a;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover {
            background: #06b6d4;
            transform: translateY(-2px);
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-secondary {
            background: #475569;
            color: #fff;
        }
        .btn-secondary:hover {
            background: #334155;
        }
        iframe {
            width: 100%;
            height: calc(100vh - 240px);
            border: 2px solid #334155;
            border-radius: 8px;
            background: #fff;
        }
        .code {
            background: #1e293b;
            padding: 4px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: #22d3ee;
        }
        .status {
            padding: 10px 20px;
            background: #1e293b;
            border-radius: 6px;
            font-size: 14px;
        }
        .error {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: none;
        }
        .loading {
            display: none;
            text-align: center;
            padding: 40px;
            color: #22d3ee;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📄 PDF Preview - Development Mode</h1>

        <div class="info">
            <p><strong>How to use:</strong></p>
            <ul>
                <li>Open your project planner at <span class="code">/project-planner</span></li>
                <li>Create or select a project</li>
                <li>Click "Preview PDF" button to see it here</li>
                <li>Edit <span class="code">package/src/Services/PdfService.php</span></li>
                <li>Run <span class="code">composer dump-autoload</span> in terminal</li>
                <li>Click "Refresh Preview" to see changes instantly</li>
            </ul>
        </div>

        <div class="error" id="error"></div>

        <div class="controls">
            <button class="btn" id="refreshBtn">🔄 Refresh Preview</button>
            <button class="btn btn-secondary" id="downloadBtn" disabled>📥 Download PDF</button>
            <a href="/project-planner" class="btn btn-secondary">← Back to Planner</a>
            <div class="status" id="status">Waiting for project data...</div>
        </div>

        <div class="loading" id="loading">
            <h2>⏳ Generating PDF Preview...</h2>
            <p>Please wait...</p>
        </div>

        <iframe id="pdfFrame" src="about:blank"></iframe>
    </div>

    <script>
        let currentProjectData = null;
        let lastPdfBlob = null;
        let lastPdfBlobUrl = null;

        // Load PDF preview
        async function loadPdfPreview() {
            const projectData = localStorage.getItem('project_planner_data');

            console.log('Loading PDF preview...');
            console.log('Raw localStorage data:', projectData);

            if (!projectData) {
                showError('No project found. Please create a project first at /project-planner');
                document.getElementById('status').textContent = 'No project data found';
                return;
            }

            try {
                const allProjects = JSON.parse(projectData);

                console.log('Parsed project data:', allProjects);

                // Check if it's an array of projects
                if (Array.isArray(allProjects)) {
                    if (allProjects.length === 0) {
                        showError('No projects found. Please create a project first at /project-planner');
                        document.getElementById('status').textContent = 'No projects in storage';
                        return;
                    }
                    // Prefer project id passed via URL (so preview shows the project the user clicked)
                        const params = new URLSearchParams(window.location.search);
                        const requestedId = params.get('project_id');

                        if (requestedId) {
                            const found = allProjects.find(p => p.id === requestedId);
                            if (found) {
                                currentProjectData = found;
                                console.log('Using project from URL param:', requestedId, found);
                            } else {
                                // Fallback to first project if requested id not found
                                currentProjectData = allProjects[0];
                                console.warn('Project id from URL not found, falling back to first project:', requestedId);
                            }
                        } else {
                            // Use the first project (or you could add project selection UI)
                            currentProjectData = allProjects[0];
                            console.log('Using first project:', currentProjectData);
                        }
                } else if (typeof allProjects === 'object') {
                    // Single project object
                    currentProjectData = allProjects;
                } else {
                    throw new Error('Invalid project data structure');
                }

                if (!currentProjectData || typeof currentProjectData !== 'object') {
                    throw new Error('Invalid project data');
                }

                document.getElementById('status').textContent = `Project: ${currentProjectData.name || 'Unnamed Project'}`;
                document.getElementById('loading').style.display = 'block';
                document.getElementById('pdfFrame').style.display = 'none';
                hideError();

                console.log('Fetching PDF via AJAX...');

                // Use fetch to get PDF as base64 JSON payload
                const response = await fetch('{{ route("projectplanner.pdf.preview") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        project: currentProjectData
                    })
                });

                console.log('Response status:', response.status);
                const headers = {};
                response.headers.forEach((value, key) => {
                    headers[key] = value;
                });
                console.log('Response headers:', headers);

                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('Server error response:', errorText);
                    throw new Error(`Server error: ${response.status} - ${errorText}`);
                }

                // Parse JSON response
                const data = await response.json();
                console.log('Server response payload keys:', Object.keys(data));

                if (!data.pdf_base64) {
                    throw new Error('PDF data missing in response');
                }

                // Decode base64 string to binary
                const byteCharacters = atob(data.pdf_base64);
                const byteNumbers = new Array(byteCharacters.length);
                for (let i = 0; i < byteCharacters.length; i++) {
                    byteNumbers[i] = byteCharacters.charCodeAt(i);
                }
                const byteArray = new Uint8Array(byteNumbers);

                // Create blob from binary data
                const blob = new Blob([byteArray], { type: 'application/pdf' });
                console.log('PDF blob rebuilt:', blob.size, 'bytes');

                // Release prior blob URL to prevent memory leaks
                if (lastPdfBlobUrl) {
                    URL.revokeObjectURL(lastPdfBlobUrl);
                }

                lastPdfBlob = blob;

                // Create blob URL
                const blobUrl = URL.createObjectURL(blob);
                lastPdfBlobUrl = blobUrl;
                console.log('Blob URL created:', blobUrl);

                // Set iframe source
                const iframe = document.getElementById('pdfFrame');
                iframe.src = blobUrl;

                // Show iframe
                document.getElementById('loading').style.display = 'none';
                document.getElementById('pdfFrame').style.display = 'block';
                document.getElementById('downloadBtn').disabled = false;

                console.log('PDF loaded successfully');

            } catch (error) {
                console.error('Error:', error);
                showError('Error loading project data: ' + error.message);
                document.getElementById('loading').style.display = 'none';
            }
        }

        function showError(message) {
            const errorDiv = document.getElementById('error');
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
        }

        function hideError() {
            document.getElementById('error').style.display = 'none';
        }

        // Refresh button
        document.getElementById('refreshBtn').addEventListener('click', () => {
            loadPdfPreview();
        });

        // Download button
        document.getElementById('downloadBtn').addEventListener('click', () => {
            if (!lastPdfBlob) {
                showError('Nothing to download yet. Generate the preview first.');
                return;
            }

            const downloadUrl = lastPdfBlobUrl || URL.createObjectURL(lastPdfBlob);
            const anchor = document.createElement('a');
            anchor.href = downloadUrl;
            anchor.download = `${(currentProjectData?.name || 'project-preview').replace(/[^a-z0-9\-_. ]+/gi, '')}.pdf`;
            document.body.appendChild(anchor);
            anchor.click();
            document.body.removeChild(anchor);

            // If we had to create a fresh URL, schedule cleanup
            if (!lastPdfBlobUrl) {
                setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
            }
        });

        // Auto-load on page load
        window.addEventListener('load', () => {
            loadPdfPreview();
        });

        // Listen for storage changes (if project updated in another tab)
        window.addEventListener('storage', (e) => {
            if (e.key === 'project_planner_data') {
                loadPdfPreview();
            }
        });
    </script>
</body>
</html>
