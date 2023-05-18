<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class DeleteCQRS extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:CQRS {name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'delete files (Commands, Handlers, Queries, Repositories)';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */

    public function handle()
    {
        $name = $this->argument('name');
        
        $nameSpaceArr = explode('\\', $name);
        $name = array_pop($nameSpaceArr);
        $nameSpace = implode('\\', $nameSpaceArr);

        if ($nameSpace != '') $nameSpace = '\\' . $nameSpace;

        $filesystem = new Filesystem;

        $CommandsPath = app_path("Commands{$nameSpace}");
        $CommandsPathFile = "$CommandsPath/{$name}Command.php";
        $HandlersPath = app_path("Handlers{$nameSpace}");
        $HandlersPathFile = "$HandlersPath/{$name}Handler.php";
        $QueriesPath = app_path("Queries{$nameSpace}");
        $QueriesPathFile = "$QueriesPath/{$name}Query.php";
        $RepositoriesPath = app_path("Repositories{$nameSpace}");
        $RepositoriesPathFile = "$RepositoriesPath/{$name}Repository.php";

        $filesystem->delete([$CommandsPathFile, $HandlersPathFile, $QueriesPathFile, $RepositoriesPathFile]);

        $this->deleteFolderWhenEmpty($nameSpaceArr);

        $this->info($name . ' - CQRS classes delete successfully!');
        return 1;
    }
    
    private function deleteFolderWhenEmpty(array $folderPaths){
        if(count($folderPaths) > 0) {
            $CQRS_Folders = ['Commands', 'Handlers', 'Queries', 'Repositories'];
            $filesystem = new Filesystem;
            for ($i = 0; $i <= count($folderPaths); $i++) {
                for ($j = 0; $j < count($CQRS_Folders); $j++) {
                    $thisFolder = app_path($CQRS_Folders[$j] . DIRECTORY_SEPARATOR . implode('\\', $folderPaths));
                    if ($filesystem->isDirectory($thisFolder) && $filesystem->allFiles($thisFolder) == []) {
                        $filesystem->deleteDirectory($thisFolder);
                    }
                }
                array_pop($folderPaths);
            }
        }
    }
}
