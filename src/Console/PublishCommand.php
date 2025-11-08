<?php

namespace SMMahfujurRahman\ProjectPlanGenerator\Console;

use Illuminate\Console\Command;

class PublishCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'projectplanner:publish {--force : Overwrite any existing files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish all Project Planner assets, views, and config files';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');

        $this->info('Publishing Project Planner assets...');
        $this->line('');

        // Publish config
        $this->info('📦 Publishing configuration...');
        $this->call('vendor:publish', [
            '--tag' => 'projectplanner-config',
            '--force' => $force
        ]);
        $this->line('');

        // Publish assets (CSS, JS)
        $this->info('🎨 Publishing assets (CSS, JS)...');
        $this->call('vendor:publish', [
            '--tag' => 'projectplanner-assets',
            '--force' => $force
        ]);
        $this->line('');

        $this->info('✅ All Project Planner assets published successfully!');
        $this->line('');
        $this->comment('📁 Views are served directly from the package (no publishing needed)');
        $this->comment('🌐 You can now access the Project Planner at: /project-planner');

        return Command::SUCCESS;
    }
}
