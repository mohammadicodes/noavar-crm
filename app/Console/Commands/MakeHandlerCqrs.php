<?php

namespace App\Console\Commands;

class MakeHandlerCqrs extends \App\Console\CommandMaker
{
    protected $name = 'make:handler_cqrs';
    protected $description = 'Create a new Handler for CQRS';
    protected $type = 'Handler';
    protected $namespace = 'Handlers';
    protected $typeName = 'Class';

    protected function main(): void
    {
        $name = $this->argument('name');
        $this->uses = "use App\\Models\\{$name};";
        $this->uses .= "\n";
        $this->uses .= "use App\\Commands\\{$name}Command;";

        $name = basename($name);

        $fill = "\$$name->" . "fill(arrayWithoutNull((array) \$command))";
        $save = "\$$name->" . "save()";

        $methods = <<<EOT
    public static function create({$name}Command \$command) {
        \$$name = new $name();
        $fill;
        return $save;
    }
    
    public static function update({$name}Command \$command) {
		\$$name = $name::find(\$command->id);
        $fill;
        return $save;
	}
	
	public static function delete({$name}Command \$command) {
        return $name::destroy(\$command->id);
    }
EOT;

        $this->methods = $methods;
    }
}