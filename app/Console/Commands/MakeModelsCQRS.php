<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;

class MakeModelsCQRS extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:cqrs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create multiple commands in one go (CQRS) - (Commands, Handlers, Queries, Repositories) By All Models';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $this->info('Creating multiple commands CQRS ...');
        $files = File::allFiles(app_path('Models'));
        $i = 0;
        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $i++;
                $name = str_replace(app_path('Models') . DIRECTORY_SEPARATOR, '', str_replace('.php', '', $file->getRealPath()));
                $flagCreateClass = false;

                $classFile = "Commands\\{$name}Command";
                if (!file_exists(app_path("$classFile.php"))) {
                    Artisan::call('make:command_cqrs', ['name' => $name]);
                    $this->line("make:command_cqrs $name (created successfully)");
                    $flagCreateClass = true;
                }

                $classFile = "Handlers\\{$name}Handler";
                if (!file_exists(app_path("$classFile.php"))) {
                    Artisan::call('make:handler_cqrs', ['name' => $name]);
                    $this->line("make:handler_cqrs $name (created successfully)");
                    $flagCreateClass = true;
                }

                $classFile = "Queries\\{$name}Query";
                if (!file_exists(app_path("$classFile.php"))) {
                    Artisan::call('make:query_cqrs', ['name' => $name]);
                    $this->line("make:query_cqrs $name (created successfully)");
                    $flagCreateClass = true;
                }

                $classFile = "Repositories\\{$name}Repository";
                if (!file_exists(app_path("$classFile.php"))) {
                    Artisan::call('make:repository_cqrs', ['name' => $name]);
                    $this->line("make:repository_cqrs $name (created successfully)");
                    $flagCreateClass = true;
                }

                if($flagCreateClass) $this->comment("$i- $name finish ---------");
            }
        }
        $this->info('CQRS created successfully.');

        return true;
    }
}