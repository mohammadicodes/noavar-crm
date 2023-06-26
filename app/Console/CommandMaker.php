<?php

namespace App\Console;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;

abstract class CommandMaker extends GeneratorCommand
{
    protected $name;
    protected $description;
    protected $type;
    abstract protected function main(): void;
    protected $uses = '';
    protected $properties = '';
    protected $methods = '';
    protected $namespace = '';
    protected $typeName = 'class';

    /**
     * The type of class being generated.
     *
     * @var array
     */
    protected $params = [];

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub()
    {
        return base_path('stubs') . '/class.defatult.stub';
    }

    /**
     * Get the default namespace for the class.
     *
     * @param  string  $rootNamespace
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace)
    {
        return isset($this->namespace) ? $rootNamespace . '\\' . $this->namespace : $rootNamespace;
    }

    protected function getPath($name)
    {
        $name = Str::replaceFirst($this->rootNamespace(), '', $name);

        return $this->laravel['path'] . '/' . str_replace('\\', '/', $name) . $this->type . '.php';
    }

    protected function buildClass($name)
    {
        $stub = $this->files->get($this->getStub());

        $this->contentGenerator();

        return $this->replaceNamespace($stub, $name)->replaceParam($stub)->replaceClass($stub, $name);
    }

    protected function contentGenerator()
    {

        $this->main();

        $this->params['uses'] = $this->uses;
        $this->params['properties'] = $this->properties;
        $this->params['methods'] = $this->methods;
        $this->params['typeName'] = $this->typeName;
        $this->params['classType'] = $this->type;
        $this->params['name_space'] = $this->argument('namespace');
        $this->params['class_name'] = $this->argument('name');
    }

    protected function replaceParam(&$stub)
    {
        foreach ($this->params as $key => $value) {
            $stub = str_replace(["{{ $key }}", "{{$key}}"], $value, $stub);
        }

        return $this;
    }

    protected function propertyCreator(array $columns): string
    {
        $result = '';
        foreach ($columns as $key => $value) {
            $result .= <<<EOT
                public \$$value;

            EOT;
        }

        return $result;
    }
    
}