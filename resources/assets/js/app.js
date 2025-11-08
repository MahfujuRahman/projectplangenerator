// ============================================================================
// PROJECT PLANNER - LOCALSTORAGE MANAGEMENT SYSTEM
// No Database Required - All data stored in browser localStorage
// ============================================================================

class ProjectPlanner {
  constructor() {
    this.config = window.PROJECT_PLANNER_CONFIG || {};
    this.storageKey = (this.config.storage?.keyPrefix || 'project_planner_') + 'data';
    this.projects = this.loadProjects();
    this.selectedProjectId = null;
    this.editingProject = null;
    this.charts = {}; // Store chart instances
    this.init();
  }

  // ============================================================================
  // NOTIFICATION HELPER
  // ============================================================================

  notify(message, type = 'success') {
    const config = {
      text: message,
      duration: 3000,
      close: true,
      gravity: 'top',
      position: 'right',
      stopOnFocus: true,
      style: {
        borderRadius: '8px',
        fontWeight: '500',
      }
    };

    if (type === 'success') {
      config.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
    } else if (type === 'error') {
      config.style.background = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)';
    } else if (type === 'warning') {
      config.style.background = 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)';
    } else if (type === 'info') {
      config.style.background = 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)';
    }

    if (window.Toastify) {
      Toastify(config).showToast();
    } else {
      alert(message);
    }
  }

  async confirmAction(message, title = 'Are you sure?', type = 'warning') {
    if (window.Swal) {
      const result = await Swal.fire({
        title: title,
        text: message,
        icon: type,
        showCancelButton: true,
        confirmButtonColor: type === 'warning' ? '#f59e0b' : '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, do it!',
        cancelButtonText: 'Cancel',
        background: '#1e293b',
        color: '#f1f5f9',
        customClass: {
          popup: 'swal-dark-popup',
          confirmButton: 'swal-confirm-btn',
          cancelButton: 'swal-cancel-btn'
        }
      });
      return result.isConfirmed;
    } else {
      return confirm(message);
    }
  }

  // ============================================================================
  // LOCALSTORAGE METHODS
  // ============================================================================

  loadProjects() {
    try {
      const stored = localStorage.getItem(this.storageKey);
      if (stored) {
        return JSON.parse(stored);
      }
    } catch (e) {
      console.error('Error loading projects from localStorage:', e);
    }

    // Default initial data
    return this.getDefaultProjects();
  }

  getDefaultProjects() {
    return [
      {
        id: this.generateId(),
        name: "Website Redesign",
        description: "Complete overhaul of corporate website with modern design",
        status: "active",
        startDate: "2025-10-01",
        targetEndDate: "2025-12-15",
        actualEndDate: null,
        budget: 50000,
        team: 5,
        modules: [
          {
            id: this.generateId(),
            name: "Design System",
            description: "Create comprehensive design system",
            targetEndDate: "2025-11-15",
            status: "completed",
            expanded: true,
            subModules: [
              { id: this.generateId(), name: "Color Palette", estimatedEffort: 8, targetEndDate: "2025-11-05", status: "completed", isComplete: true },
              { id: this.generateId(), name: "Typography", estimatedEffort: 16, targetEndDate: "2025-11-08", status: "completed", isComplete: true },
              { id: this.generateId(), name: "Component Library", estimatedEffort: 40, targetEndDate: "2025-11-12", status: "completed", isComplete: true },
            ]
          },
          {
            id: this.generateId(),
            name: "Frontend Development",
            description: "Build responsive frontend",
            targetEndDate: "2025-12-05",
            status: "in-progress",
            expanded: false,
            subModules: [
              { id: this.generateId(), name: "Layout Development", estimatedEffort: 40, targetEndDate: "2025-11-20", status: "completed", isComplete: true },
              { id: this.generateId(), name: "Component Integration", estimatedEffort: 48, targetEndDate: "2025-11-25", status: "completed", isComplete: true },
              { id: this.generateId(), name: "API Integration", estimatedEffort: 40, targetEndDate: "2025-12-01", status: "in-progress", isComplete: false },
            ]
          }
        ]
      }
    ];
  }

  saveProjects() {
    try {
      localStorage.setItem(this.storageKey, JSON.stringify(this.projects));
      return true;
    } catch (e) {
      console.error('Error saving projects to localStorage:', e);
      this.notify('Error saving data. localStorage may be full or disabled.', 'error');
      return false;
    }
  }

  async clearAllData() {
    const confirmed1 = await this.confirmAction(
      'This will delete ALL project data permanently!',
      '⚠️ WARNING',
      'warning'
    );

    if (confirmed1) {
      const confirmed2 = await this.confirmAction(
        'This action cannot be undone.',
        'Final Confirmation',
        'error'
      );

      if (confirmed2) {
        localStorage.removeItem(this.storageKey);
        this.projects = [];
        this.selectedProjectId = null;
        this.render();
        this.notify('All project data has been deleted.', 'success');
      }
    }
  }

  generateId() {
    return 'id_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
  }

  // ============================================================================
  // IMPORT/EXPORT METHODS
  // ============================================================================

  async exportToPDF(projectId) {
    const project = this.projects.find(p => p.id === projectId);
    if (!project) {
      this.notify('Project not found!', 'error');
      return;
    }

    try {
      this.notify('Generating professional PDF...', 'info');

      const response = await fetch('/project-planner/export/pdf', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ project })
      });

      if (!response.ok) {
        const errorData = await response.json();
        throw new Error(errorData.message || 'Failed to generate PDF');
      }

      // Get the PDF blob
      const blob = await response.blob();

      // Create download link
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Project_Plan_${project.name.replace(/[^A-Za-z0-9\-_]/g, '_')}_${new Date().toISOString().split('T')[0]}.pdf`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      window.URL.revokeObjectURL(url);

      this.notify('Professional PDF generated successfully!', 'success');
    } catch (error) {
      console.error('PDF Export Error:', error);
      this.notify('Failed to generate PDF: ' + error.message, 'error');
    }
  }

  async importFromPDF(file) {
    try {
      this.notify('Parsing PDF file...', 'info');

      const formData = new FormData();
      formData.append('file', file);

      const response = await fetch('/project-planner/import/pdf', {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || 'Failed to import PDF');
      }

      // Check if project with same ID already exists
      const existingIndex = this.projects.findIndex(p => p.id === data.project.id);

      if (existingIndex >= 0) {
        // Ask for confirmation to overwrite
        const shouldReplace = await this.confirmAction(
          `A project with the same ID already exists. Do you want to replace it?`,
          'Duplicate Project',
          'warning'
        );

        if (shouldReplace) {
          this.projects[existingIndex] = data.project;
        } else {
          // Create a new ID for the imported project
          data.project.id = this.generateId();
          data.project.name += ' (Imported)';
          this.projects.push(data.project);
        }
      } else {
        this.projects.push(data.project);
      }

      this.saveProjects();
      return data.project;
    } catch (error) {
      console.error('PDF Import Error:', error);
      throw error;
    }
  }

  downloadFile(content, filename, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
  }

  generatePDFContent(project, stats) {
    const now = new Date();
    const dateStr = now.toLocaleDateString();
    const timeStr = now.toLocaleTimeString();

    let content = `
╔════════════════════════════════════════════════════════════════════╗
║                     PROJECT PLANNING REPORT                        ║
║                    Professional Proposal Document                  ║
╚════════════════════════════════════════════════════════════════════╝

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
PROJECT OVERVIEW
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Project Name:        ${project.name}
Status:              ${project.status.toUpperCase()}
Description:         ${project.description}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
TIMELINE & MILESTONES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Start Date:          ${project.startDate}
Target End Date:     ${project.targetEndDate}
Actual End Date:     ${project.actualEndDate || 'In Progress'}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
FINANCIAL ANALYSIS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Total Project Budget:     $${project.budget.toLocaleString()}
Team Size:                ${project.team} members
Budget per Member:        $${Math.round(project.budget / project.team).toLocaleString()}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
PROJECT PROGRESS TRACKING
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Overall Progress:    ${stats.percentage}%
Completed Tasks:     ${stats.completed}/${stats.total}

Progress Visualization:
${"█".repeat(Math.round(stats.percentage / 5))}${"░".repeat(20 - Math.round(stats.percentage / 5))} ${stats.percentage}%

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
DETAILED MODULES BREAKDOWN
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
`;

    project.modules.forEach((module, idx) => {
      const moduleStats = this.calculateModuleCompletion(module);
      content += `\n[MODULE ${idx + 1}] ${module.name}\n`;
      content += `${"─".repeat(70)}\n`;
      content += `Description:     ${module.description || 'N/A'}\n`;
      content += `Status:          ${module.status.toUpperCase()}\n`;
      content += `Target Date:     ${module.targetEndDate}\n`;
      content += `Progress:        ${moduleStats.percentage}%\n`;
      content += `Completion:      ${moduleStats.completed}/${moduleStats.total} tasks\n\n`;

      content += `Sub-Modules:\n`;
      module.subModules.forEach((sub, subIdx) => {
        const status = sub.isComplete ? "✓ COMPLETED" : "○ PENDING";
        content += `  ${subIdx + 1}. ${sub.name}\n`;
        content += `     Status:          ${status}\n`;
        content += `     Due Date:        ${sub.targetEndDate}\n`;
        content += `     Estimated Effort: ${sub.estimatedEffort} hours\n\n`;
      });
    });

    content += `
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Document Generated: ${dateStr} at ${timeStr}
Powered by Project Plan Generator
`;

    return content;
  }

  // ============================================================================
  // CALCULATION METHODS
  // ============================================================================

  calculateProjectCompletion(project) {
    let totalSubModules = 0;
    let completedSubModules = 0;

    project.modules.forEach(module => {
      totalSubModules += module.subModules.length;
      completedSubModules += module.subModules.filter(sm => sm.isComplete).length;
    });

    return {
      total: totalSubModules,
      completed: completedSubModules,
      percentage: totalSubModules > 0 ? Math.round((completedSubModules / totalSubModules) * 100) : 0
    };
  }

  calculateModuleCompletion(module) {
    const total = module.subModules.length;
    const completed = module.subModules.filter(sm => sm.isComplete).length;
    return {
      total,
      completed,
      percentage: total > 0 ? Math.round((completed / total) * 100) : 0
    };
  }

  // ============================================================================
  // PROJECT CRUD OPERATIONS
  // ============================================================================

  createProject(projectData) {
    const newProject = {
      id: this.generateId(),
      name: projectData.name || "New Project",
      description: projectData.description || "",
      status: projectData.status || "planning",
      startDate: projectData.startDate || new Date().toISOString().split('T')[0],
      targetEndDate: projectData.targetEndDate || "",
      actualEndDate: null,
      budget: projectData.budget || 0,
      team: projectData.team || 1,
      modules: []
    };
    this.projects.push(newProject);
    this.saveProjects();
    return newProject;
  }

  updateProject(projectId, updates) {
    const projectIndex = this.projects.findIndex(p => p.id === projectId);
    if (projectIndex !== -1) {
      this.projects[projectIndex] = { ...this.projects[projectIndex], ...updates };
      this.saveProjects();
      return this.projects[projectIndex];
    }
    return null;
  }

  async deleteProject(projectId) {
    const confirmed = await this.confirmAction(
      'This will permanently delete the project and all its data.',
      'Delete Project?',
      'warning'
    );

    if (confirmed) {
      this.projects = this.projects.filter(p => p.id !== projectId);
      this.saveProjects();
      if (this.selectedProjectId === projectId) {
        this.selectedProjectId = null;
      }
      this.notify('Project deleted successfully!', 'success');
      this.render();
    }
  }

  // ============================================================================
  // MODULE CRUD OPERATIONS
  // ============================================================================

  addModule(projectId, moduleData) {
    const project = this.projects.find(p => p.id === projectId);
    if (project) {
      const newModule = {
        id: this.generateId(),
        name: moduleData.name || "New Module",
        description: moduleData.description || "",
        targetEndDate: moduleData.targetEndDate || "",
        status: "pending",
        expanded: true,
        subModules: []
      };
      project.modules.push(newModule);
      this.saveProjects();
      return newModule;
    }
    return null;
  }

  async deleteModule(projectId, moduleId) {
    const confirmed = await this.confirmAction(
      'This will delete the module and all its sub-modules.',
      'Delete Module?',
      'warning'
    );

    if (confirmed) {
      const project = this.projects.find(p => p.id === projectId);
      if (project) {
        project.modules = project.modules.filter(m => m.id !== moduleId);
        this.saveProjects();
        this.notify('Module deleted successfully!', 'success');
        this.render();
      }
    }
  }

  // ============================================================================
  // SUBMODULE CRUD OPERATIONS
  // ============================================================================

  addSubModule(projectId, moduleId, subModuleData) {
    const project = this.projects.find(p => p.id === projectId);
    if (project) {
      const module = project.modules.find(m => m.id === moduleId);
      if (module) {
        const newSubModule = {
          id: this.generateId(),
          name: subModuleData.name || "New Task",
          estimatedEffort: subModuleData.estimatedEffort || 0,
          targetEndDate: subModuleData.targetEndDate || "",
          status: "pending",
          isComplete: false
        };
        module.subModules.push(newSubModule);
        this.saveProjects();
        return newSubModule;
      }
    }
    return null;
  }

  toggleSubModuleComplete(projectId, moduleId, subModuleId) {
    const project = this.projects.find(p => p.id === projectId);
    if (project) {
      const module = project.modules.find(m => m.id === moduleId);
      if (module) {
        const subModule = module.subModules.find(sm => sm.id === subModuleId);
        if (subModule) {
          subModule.isComplete = !subModule.isComplete;
          subModule.status = subModule.isComplete ? "completed" : "pending";
          this.saveProjects();
          this.render();
          return subModule;
        }
      }
    }
    return null;
  }

  async deleteSubModule(projectId, moduleId, subModuleId) {
    const confirmed = await this.confirmAction(
      'This will permanently delete this sub-module.',
      'Delete Sub-Module?',
      'warning'
    );

    if (confirmed) {
      const project = this.projects.find(p => p.id === projectId);
      if (project) {
        const module = project.modules.find(m => m.id === moduleId);
        if (module) {
          module.subModules = module.subModules.filter(sm => sm.id !== subModuleId);
          this.saveProjects();
          this.notify('Sub-module deleted successfully!', 'success');
          this.render();
        }
      }
    }
  }

  // ============================================================================
  // UI RENDERING
  // ============================================================================

  init() {
    // Clear any existing modals
    const existingModal = document.getElementById('modal');
    if (existingModal) {
      existingModal.remove();
    }

    this.render();
    if (window.lucide) {
      lucide.createIcons();
    }
  }

  render() {
    const app = document.getElementById('app');
    if (!app) {
      console.error('App element not found');
      return;
    }

    if (this.selectedProjectId) {
      app.innerHTML = this.renderProjectDetail();
      // Initialize charts after rendering project detail
      setTimeout(() => this.initializeCharts(), 150);
    } else {
      app.innerHTML = this.renderDashboard();
    }

    if (window.lucide) {
      lucide.createIcons();
    }

    this.attachEventListeners();
  }

  renderDashboard() {
    const activeProjects = this.projects.filter(p => p.status === 'active').length;
    const totalBudget = this.projects.reduce((sum, p) => sum + p.budget, 0);
    const totalTeam = this.projects.reduce((sum, p) => sum + p.team, 0);
    const avgProgress = this.projects.length > 0
      ? Math.round(this.projects.reduce((sum, p) => sum + this.calculateProjectCompletion(p).percentage, 0) / this.projects.length)
      : 0;

    const createEnabled = this.config.features?.create_project !== false;
    const importEnabled = this.config.features?.import_data !== false;

    return `
      <header class="sticky top-0 z-50 border-b border-slate-700 bg-slate-900/80 backdrop-blur">
        <div class="mx-auto max-w-7xl px-6 py-6">
          <div class="flex items-center justify-between">
            <div>
              <h1 class="text-3xl font-bold text-white">${this.config.appName || 'Project Dashboard'}</h1>
              <p class="mt-1 text-sm text-slate-400">Manage and track all your projects</p>
            </div>
            <div class="flex gap-2">
              ${importEnabled ? `
                <label class="btn btn-secondary cursor-pointer">
                  <i data-lucide="file-text" class="w-4 h-4"></i>
                  Import PDF
                  <input type="file" accept=".pdf" onchange="planner.handleFileUpload(event, 'pdf')" class="hidden">
                </label>
              ` : ''}
              ${createEnabled ? `
                <button onclick="planner.showCreateProjectModal()" class="btn btn-primary">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                  New Project
                </button>
              ` : ''}
              <button onclick="planner.clearAllData()" class="btn btn-danger btn-sm">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                Clear All
              </button>
            </div>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-7xl px-6 py-8">
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="card p-6">
            <div class="flex items-start justify-between">
              <div>
                <p class="text-sm font-medium text-slate-400">Active Projects</p>
                <p class="mt-2 text-2xl font-bold text-white">${activeProjects}</p>
              </div>
              <i data-lucide="trending-up" class="w-5 h-5 text-blue-400"></i>
            </div>
          </div>
          <div class="card p-6">
            <div class="flex items-start justify-between">
              <div>
                <p class="text-sm font-medium text-slate-400">Total Budget</p>
                <p class="mt-2 text-2xl font-bold text-white">$${totalBudget.toLocaleString()}</p>
              </div>
              <i data-lucide="dollar-sign" class="w-5 h-5 text-emerald-400"></i>
            </div>
          </div>
          <div class="card p-6">
            <div class="flex items-start justify-between">
              <div>
                <p class="text-sm font-medium text-slate-400">Team Members</p>
                <p class="mt-2 text-2xl font-bold text-white">${totalTeam}</p>
              </div>
              <i data-lucide="users" class="w-5 h-5 text-purple-400"></i>
            </div>
          </div>
          <div class="card p-6">
            <div class="flex items-start justify-between">
              <div>
                <p class="text-sm font-medium text-slate-400">Avg Progress</p>
                <p class="mt-2 text-2xl font-bold text-white">${avgProgress}%</p>
              </div>
              <i data-lucide="calendar" class="w-5 h-5 text-orange-400"></i>
            </div>
          </div>
        </div>

        <div class="card overflow-hidden">
          <div class="border-b border-slate-700 p-6">
            <h2 class="text-xl font-bold text-white">Projects</h2>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b border-slate-700 bg-slate-900/50">
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Project Name</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Status</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Progress</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Budget</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Team</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Due Date</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase">Actions</th>
                </tr>
              </thead>
              <tbody>
                ${this.renderProjectRows()}
              </tbody>
            </table>
          </div>
        </div>
      </main>
    `;
  }

  renderProjectRows() {
    if (this.projects.length === 0) {
      return `
        <tr>
          <td colspan="7" class="px-6 py-8 text-center text-slate-400">
            No projects yet. Create your first project or import from PDF to get started!
          </td>
        </tr>
      `;
    }

    const deleteEnabled = this.config.features?.delete_project !== false;

    return this.projects.map(project => {
      const stats = this.calculateProjectCompletion(project);
      return `
        <tr class="border-b border-slate-700 hover:bg-slate-700/30 transition-colors">
          <td class="px-6 py-4">
            <div>
              <p class="font-medium text-white">${project.name}</p>
              <p class="mt-1 text-xs text-slate-500">${project.description.substring(0, 50)}${project.description.length > 50 ? '...' : ''}</p>
            </div>
          </td>
          <td class="px-6 py-4">
            <span class="status-badge status-${project.status}">${project.status.charAt(0).toUpperCase() + project.status.slice(1)}</span>
          </td>
          <td class="px-6 py-4">
            <div class="flex items-center gap-2">
              <div class="progress-bar w-24">
                <div class="progress-fill" style="width: ${stats.percentage}%"></div>
              </div>
              <span class="text-xs font-medium text-white">${stats.percentage}%</span>
            </div>
          </td>
          <td class="px-6 py-4">
            <p class="text-sm font-medium text-white">$${project.budget.toLocaleString()}</p>
          </td>
          <td class="px-6 py-4">
            <p class="text-sm font-medium text-white">${project.team}</p>
          </td>
          <td class="px-6 py-4">
            <p class="text-sm text-slate-400">${this.formatDate(project.targetEndDate)}</p>
          </td>
          <td class="px-6 py-4">
            <div class="flex gap-2">
              <button onclick="planner.viewProject('${project.id}')" class="inline-flex items-center gap-2 rounded-lg bg-blue-600/20 px-3 py-2 text-sm font-medium text-blue-400 hover:bg-blue-600/30 transition-colors">
                <i data-lucide="eye" class="w-4 h-4"></i>
                View
              </button>
              ${deleteEnabled ? `
                <button onclick="planner.deleteProject('${project.id}')" class="inline-flex items-center gap-2 rounded-lg bg-red-600/20 px-3 py-2 text-sm font-medium text-red-400 hover:bg-red-600/30 transition-colors">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
              ` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  renderProjectDetail() {
    const project = this.projects.find(p => p.id === this.selectedProjectId);
    if (!project) {
      this.selectedProjectId = null;
      this.render();
      return '';
    }

    const stats = this.calculateProjectCompletion(project);
    const editEnabled = this.config.features?.edit_project !== false;
    const exportPdfEnabled = this.config.features?.export_pdf !== false;
    const exportExcelEnabled = this.config.features?.export_excel !== false;

    return `
      <header class="sticky top-0 z-50 border-b border-slate-700 bg-slate-900/80 backdrop-blur">
        <div class="mx-auto max-w-7xl px-6 py-6">
          <button onclick="planner.backToDashboard()" class="mb-4 flex items-center gap-2 text-blue-400 hover:text-blue-300">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back to Projects
          </button>
          <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
              <h1 class="text-3xl font-bold text-white">${project.name}</h1>
              <p class="mt-1 text-sm text-slate-400">${project.description}</p>
            </div>
            <div class="flex gap-2 flex-wrap">
              ${editEnabled ? `
                <button onclick="planner.showEditProjectModal('${project.id}')" class="btn btn-secondary btn-sm">
                  <i data-lucide="edit-2" class="w-4 h-4"></i>
                  Edit
                </button>
              ` : ''}
              ${exportPdfEnabled ? `
                <button onclick="window.open('/project-planner/pdf-preview?project_id=${project.id}', '_blank')" class="btn btn-secondary btn-sm">
                  <i data-lucide="eye" class="w-4 h-4"></i>
                  Preview
                </button>
                <button onclick="planner.exportToPDF('${project.id}')" class="btn btn-success btn-sm">
                  <i data-lucide="download" class="w-4 h-4"></i>
                  Download PDF
                </button>
              ` : ''}
            </div>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-7xl px-6 py-8">
        ${this.renderProjectStats(project, stats)}
        ${this.config.features?.charts !== false ? this.renderProjectCharts(project) : ''}
        ${this.renderModulesList(project)}
      </main>
    `;
  }

  renderProjectStats(project, stats) {
    return `
      <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-6">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-400">Status</p>
              <p class="mt-2 text-xl font-bold text-white capitalize">${project.status}</p>
            </div>
            <i data-lucide="trending-up" class="w-5 h-5 text-blue-400"></i>
          </div>
        </div>
        <div class="card p-6">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-400">Total Budget</p>
              <p class="mt-2 text-xl font-bold text-white">$${project.budget.toLocaleString()}</p>
            </div>
            <i data-lucide="dollar-sign" class="w-5 h-5 text-emerald-400"></i>
          </div>
        </div>
        <div class="card p-6">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-400">Team Members</p>
              <p class="mt-2 text-xl font-bold text-white">${project.team}</p>
            </div>
            <i data-lucide="users" class="w-5 h-5 text-purple-400"></i>
          </div>
        </div>
        <div class="card p-6">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-400">Progress</p>
              <p class="mt-2 text-xl font-bold text-white">${stats.percentage}%</p>
            </div>
            <i data-lucide="calendar" class="w-5 h-5 text-orange-400"></i>
          </div>
        </div>
      </div>
    `;
  }

  renderProjectCharts(project) {
    return `
      <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card p-6">
          <h3 class="mb-4 text-sm font-semibold text-white">Module Progress</h3>
          <div style="position: relative; height: 300px;">
            <canvas id="moduleProgressChart"></canvas>
          </div>
        </div>
        <div class="card p-6">
          <h3 class="mb-4 text-sm font-semibold text-white">Task Completion</h3>
          <div style="position: relative; height: 300px;">
            <canvas id="taskCompletionChart"></canvas>
          </div>
        </div>
      </div>
    `;
  }

  initializeCharts() {
    if (!this.selectedProjectId) return;

    const project = this.projects.find(p => p.id === this.selectedProjectId);
    if (!project) return;

    // Check if Chart.js is loaded
    if (!window.Chart) {
      console.error('Chart.js is not loaded');
      return;
    }

    const stats = this.calculateProjectCompletion(project);

    // Destroy existing charts
    if (this.charts.moduleChart) {
      this.charts.moduleChart.destroy();
      this.charts.moduleChart = null;
    }
    if (this.charts.taskChart) {
      this.charts.taskChart.destroy();
      this.charts.taskChart = null;
    }

    // Module Progress Chart
    const moduleCtx = document.getElementById('moduleProgressChart');
    if (moduleCtx) {
      try {
        this.charts.moduleChart = new Chart(moduleCtx, {
          type: 'bar',
          data: {
            labels: project.modules.map(m => m.name.substring(0, 15)),
            datasets: [{
              label: 'Progress %',
              data: project.modules.map(m => this.calculateModuleCompletion(m).percentage),
              backgroundColor: 'rgba(59, 130, 246, 0.8)',
              borderColor: 'rgba(59, 130, 246, 1)',
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
              y: {
                beginAtZero: true,
                max: 100,
                grid: { color: 'rgba(71, 85, 105, 0.3)' },
                ticks: { color: '#94a3b8' }
              },
              x: {
                grid: { color: 'rgba(71, 85, 105, 0.3)' },
                ticks: { color: '#94a3b8' }
              }
            },
            plugins: {
              legend: { labels: { color: '#94a3b8' } }
            }
          }
        });
      } catch (error) {
        console.error('Error creating module chart:', error);
      }
    }

    // Task Completion Chart
    const taskCtx = document.getElementById('taskCompletionChart');
    if (taskCtx) {
      try {
        this.charts.taskChart = new Chart(taskCtx, {
          type: 'doughnut',
          data: {
            labels: ['Completed', 'Remaining'],
            datasets: [{
              data: [stats.completed, stats.total - stats.completed],
              backgroundColor: ['rgba(16, 185, 129, 0.8)', 'rgba(71, 85, 105, 0.5)'],
              borderColor: ['rgba(16, 185, 129, 1)', 'rgba(71, 85, 105, 1)'],
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
              legend: {
                labels: { color: '#94a3b8' },
                position: 'bottom'
              }
            }
          }
        });
      } catch (error) {
        console.error('Error creating task chart:', error);
      }
    }
  }

  renderModulesList(project) {
    return `
      <div class="card overflow-hidden">
        <div class="border-b border-slate-700 p-6">
          <h2 class="text-xl font-bold text-white">Modules & Tasks</h2>
        </div>

        <div class="divide-y divide-slate-700">
          ${project.modules.map(module => this.renderModule(project.id, module)).join('')}
        </div>

        <div class="border-t border-slate-700 bg-slate-900/50 px-6 py-4">
          <button onclick="planner.showAddModuleModal('${project.id}')" class="flex items-center gap-2 text-sm font-medium text-blue-400 hover:text-blue-300">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Add Module
          </button>
        </div>
      </div>
    `;
  }

  renderModule(projectId, module) {
    const stats = this.calculateModuleCompletion(module);
    const expandedClass = module.expanded ? '' : 'rotate-90';

    return `
      <div>
        <div class="flex items-center justify-between px-6 py-4 hover:bg-slate-700/50 transition-colors">
          <button onclick="planner.toggleModule('${projectId}', '${module.id}')" class="flex items-center gap-3 flex-1 text-left">
            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform ${expandedClass}"></i>
            <div class="flex-1">
              <h3 class="font-semibold text-white">${module.name}</h3>
              <div class="mt-1 flex items-center gap-4 flex-wrap">
                <div class="flex items-center gap-2">
                  <div class="progress-bar w-40">
                    <div class="progress-fill" style="width: ${stats.percentage}%"></div>
                  </div>
                  <span class="text-xs font-medium text-slate-400">${stats.completed}/${stats.total}</span>
                </div>
                <span class="text-xs text-slate-500">Due: ${this.formatDate(module.targetEndDate)}</span>
              </div>
            </div>
          </button>
          <div class="flex items-center gap-2">
            <span class="text-sm font-semibold text-emerald-400">${stats.percentage}%</span>
            <button onclick="planner.deleteModule('${projectId}', '${module.id}')" class="ml-2 text-red-400 hover:text-red-300">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        ${module.expanded ? this.renderSubModules(projectId, module) : ''}
      </div>
    `;
  }

  renderSubModules(projectId, module) {
    return `
      <div class="space-y-0 bg-slate-900/50">
        ${module.subModules.map(sub => `
          <div class="flex items-center justify-between px-6 py-3 border-l-4 ${sub.isComplete ? 'border-emerald-500' : 'border-slate-600'} hover:bg-slate-700/50 transition-colors">
            <button onclick="planner.toggleSubModuleComplete('${projectId}', '${module.id}', '${sub.id}')" class="flex items-center gap-3 flex-1 text-left">
              <i data-lucide="${sub.isComplete ? 'check-circle-2' : 'circle'}" class="w-4 h-4 ${sub.isComplete ? 'text-emerald-400' : 'text-slate-500'} shrink-0"></i>
              <div>
                <span class="text-sm block ${sub.isComplete ? 'line-through text-slate-500' : 'text-slate-300'}">${sub.name}</span>
                <span class="text-xs text-slate-500">${sub.estimatedEffort}h • ${this.formatDate(sub.targetEndDate)}</span>
              </div>
            </button>
            <div class="flex items-center gap-2">
              <span class="status-badge status-${sub.status}">${sub.status}</span>
              <button onclick="planner.deleteSubModule('${projectId}', '${module.id}', '${sub.id}')" class="text-red-400 hover:text-red-300">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </div>
          </div>
        `).join('')}

        <button onclick="planner.showAddSubModuleModal('${projectId}', '${module.id}')" class="w-full px-6 py-3 text-left text-sm text-blue-400 hover:bg-slate-700/50 font-medium flex items-center gap-2">
          <i data-lucide="plus" class="w-4 h-4"></i>
          Add Sub-Module
        </button>
      </div>
    `;
  }

  // ============================================================================
  // EVENT HANDLERS
  // ============================================================================

  attachEventListeners() {
    // Event listeners handled by onclick attributes
  }

  async handleFileUpload(event, type = 'pdf') {
    const file = event.target.files[0];
    if (!file) return;

    try {
      if (type === 'pdf' && (file.type === 'application/pdf' || file.name.endsWith('.pdf'))) {
        const project = await this.importFromPDF(file);
        this.notify(`Successfully imported project from PDF: ${project.name}`, 'success');
        this.render();
      } else {
        this.notify('Please select a valid PDF file', 'warning');
      }
    } catch (error) {
      this.notify(`Error importing PDF: ${error.message}`, 'error');
      console.error('Import error:', error);
    }

    // Reset input
    event.target.value = '';
  }

  viewProject(projectId) {
    const project = this.projects.find(p => p.id === projectId);
    if (project) {
      project.modules.forEach(m => {
        if (m.expanded === undefined) m.expanded = true;
      });
    }
    this.selectedProjectId = projectId;
    this.render();
  }

  backToDashboard() {
    this.selectedProjectId = null;
    this.render();
  }

  toggleModule(projectId, moduleId) {
    const project = this.projects.find(p => p.id === projectId);
    if (project) {
      const module = project.modules.find(m => m.id === moduleId);
      if (module) {
        module.expanded = !module.expanded;
        this.render();
      }
    }
  }

  // ============================================================================
  // MODAL METHODS
  // ============================================================================

  showCreateProjectModal() {
    const today = new Date().toISOString().split('T')[0];

    const modal = this.createModal('Create New Project', `
      <div class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Project Name *</label>
          <input type="text" id="projectName" class="input-field" placeholder="Enter project name">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Description</label>
          <textarea id="projectDescription" class="input-field" rows="3" placeholder="Enter project description"></textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Start Date</label>
            <input type="date" id="projectStartDate" class="input-field" value="${today}">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Target End Date</label>
            <input type="date" id="projectTargetDate" class="input-field">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Budget ($)</label>
            <input type="number" id="projectBudget" class="input-field" placeholder="0" value="0">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Team Size</label>
            <input type="number" id="projectTeam" class="input-field" placeholder="1" value="1">
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Status</label>
          <select id="projectStatus" class="select-field">
            <option value="planning">Planning</option>
            <option value="active" selected>Active</option>
            <option value="on-hold">On Hold</option>
            <option value="completed">Completed</option>
          </select>
        </div>
      </div>
    `, () => {
      const name = document.getElementById('projectName').value;
      const description = document.getElementById('projectDescription').value;
      const startDate = document.getElementById('projectStartDate').value;
      const targetEndDate = document.getElementById('projectTargetDate').value;
      const budget = parseInt(document.getElementById('projectBudget').value) || 0;
      const team = parseInt(document.getElementById('projectTeam').value) || 1;
      const status = document.getElementById('projectStatus').value;

      if (!name.trim()) {
        this.notify('Please enter a project name', 'warning');
        return;
      }

      this.createProject({ name, description, startDate, targetEndDate, budget, team, status });
      this.closeModal();
      this.notify('Project created successfully!', 'success');
      this.render();
    });
  }

  showEditProjectModal(projectId) {
    const project = this.projects.find(p => p.id === projectId);
    if (!project) return;

    const modal = this.createModal('Edit Project', `
      <div class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Project Name *</label>
          <input type="text" id="projectName" class="input-field" value="${project.name}">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Description</label>
          <textarea id="projectDescription" class="input-field" rows="3">${project.description}</textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Start Date</label>
            <input type="date" id="projectStartDate" class="input-field" value="${project.startDate}">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Target End Date</label>
            <input type="date" id="projectTargetDate" class="input-field" value="${project.targetEndDate}">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Budget ($)</label>
            <input type="number" id="projectBudget" class="input-field" value="${project.budget}">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Team Size</label>
            <input type="number" id="projectTeam" class="input-field" value="${project.team}">
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Status</label>
          <select id="projectStatus" class="select-field">
            <option value="planning" ${project.status === 'planning' ? 'selected' : ''}>Planning</option>
            <option value="active" ${project.status === 'active' ? 'selected' : ''}>Active</option>
            <option value="on-hold" ${project.status === 'on-hold' ? 'selected' : ''}>On Hold</option>
            <option value="completed" ${project.status === 'completed' ? 'selected' : ''}>Completed</option>
          </select>
        </div>
      </div>
    `, () => {
      const name = document.getElementById('projectName').value;
      const description = document.getElementById('projectDescription').value;
      const startDate = document.getElementById('projectStartDate').value;
      const targetEndDate = document.getElementById('projectTargetDate').value;
      const budget = parseInt(document.getElementById('projectBudget').value) || 0;
      const team = parseInt(document.getElementById('projectTeam').value) || 1;
      const status = document.getElementById('projectStatus').value;

      if (!name.trim()) {
        this.notify('Please enter a project name', 'warning');
        return;
      }

      this.updateProject(projectId, { name, description, startDate, targetEndDate, budget, team, status });
      this.closeModal();
      this.notify('Project updated successfully!', 'success');
      this.render();
    });
  }

  showAddModuleModal(projectId) {
    const modal = this.createModal('Add Module', `
      <div class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Module Name *</label>
          <input type="text" id="moduleName" class="input-field" placeholder="Enter module name">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Description</label>
          <textarea id="moduleDescription" class="input-field" rows="2" placeholder="Enter module description"></textarea>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Target End Date</label>
          <input type="date" id="moduleTargetDate" class="input-field">
        </div>
      </div>
    `, () => {
      const name = document.getElementById('moduleName').value;
      const description = document.getElementById('moduleDescription').value;
      const targetEndDate = document.getElementById('moduleTargetDate').value;

      if (!name.trim()) {
        this.notify('Please enter a module name', 'warning');
        return;
      }

      this.addModule(projectId, { name, description, targetEndDate });
      this.closeModal();
      this.notify('Module added successfully!', 'success');
      this.render();
    });
  }

  showAddSubModuleModal(projectId, moduleId) {
    const modal = this.createModal('Add Sub-Module', `
      <div class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Task Name *</label>
          <input type="text" id="subModuleName" class="input-field" placeholder="Enter task name">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Estimated Effort (hours)</label>
          <input type="number" id="subModuleEffort" class="input-field" placeholder="0" value="0">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-400 mb-1">Target End Date</label>
          <input type="date" id="subModuleTargetDate" class="input-field">
        </div>
      </div>
    `, () => {
      const name = document.getElementById('subModuleName').value;
      const estimatedEffort = parseInt(document.getElementById('subModuleEffort').value) || 0;
      const targetEndDate = document.getElementById('subModuleTargetDate').value;

      if (!name.trim()) {
        this.notify('Please enter a task name', 'warning');
        return;
      }

      this.addSubModule(projectId, moduleId, { name, estimatedEffort, targetEndDate });
      this.closeModal();
      this.notify('Sub-module added successfully!', 'success');
      this.render();
    });
  }

  createModal(title, content, onSave) {
    const modalHtml = `
      <div id="modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm fade-in">
        <div class="card w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
          <h2 class="text-xl font-bold text-white mb-4">${title}</h2>
          ${content}
          <div class="flex gap-2 mt-6">
            <button onclick="planner.saveModal()" class="btn btn-primary flex-1">Save</button>
            <button onclick="planner.closeModal()" class="btn btn-secondary flex-1">Cancel</button>
          </div>
        </div>
      </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHtml);
    this.currentModalSaveHandler = onSave;

    if (window.lucide) {
      lucide.createIcons();
    }
  }

  saveModal() {
    if (this.currentModalSaveHandler) {
      this.currentModalSaveHandler();
    }
  }

  closeModal() {
    const modal = document.getElementById('modal');
    if (modal) {
      modal.remove();
    }
    this.currentModalSaveHandler = null;
  }

  // ============================================================================
  // UTILITY METHODS
  // ============================================================================

  formatDate(dateString) {
    if (!dateString) return 'Not set';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  }
}

// ============================================================================
// INITIALIZE APPLICATION
// ============================================================================

let planner;
document.addEventListener('DOMContentLoaded', () => {
  try {
    planner = new ProjectPlanner();
  } catch (error) {
    console.error('Error initializing ProjectPlanner:', error);
  }
});
