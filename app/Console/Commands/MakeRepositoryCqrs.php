<?php

namespace App\Console\Commands;

class MakeRepositoryCqrs extends \App\Console\CommandMaker
{
    protected $name = 'make:repository_cqrs';
    protected $description = 'Create a new Repository for CQRS';
    protected $type = 'Repository';
    protected $namespace = 'Repositories';
    protected $typeName = 'Class';

    protected function main(): void
    {
        $name = $this->argument('name');
        $this->uses = "use App\\Queries\\{$name}Query;";

        $name = basename($name);

        $this->properties = "   private \${$name}Query;";

        $fill = "\$$name->" . "fill(arrayWithoutNull((array) \$command))";
        $save = "\$$name->" . "save()";

        $methods = <<<EOT
    public function __construct({$name}Query \${$name}Query)
    {
        \$this->{$name}Query = \${$name}Query;
    }

    public function all()
    {
        return \$this->{$name}Query->all();
    }

    public function findById(\$id)
    {
        return \$this->{$name}Query->findById(\$id);
    }
EOT;

        $this->methods = $methods;
    }
}