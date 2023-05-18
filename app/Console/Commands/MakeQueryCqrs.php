<?php

namespace App\Console\Commands;

class MakeQueryCqrs extends \App\Console\CommandMaker
{
    protected $name = 'make:query_cqrs';
    protected $description = 'Create a new Command for CQRS';
    protected $type = 'Query';
    protected $namespace = 'Queries';
    protected $typeName = 'Class';

    protected function main(): void
    {
        $name = $this->argument('name');
        $this->uses = "use App\\Models\\{$name};";

        $name = basename($name);
        $functions = <<<EOT
            public function all()
            {
                return $name::all();
            }
        
            public function findById(\$id)
            {
                return $name::find(\$id);
            }
        EOT;

        $this->properties = '';
        $this->methods = $functions;
    }
}