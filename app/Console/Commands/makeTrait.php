<?php

namespace App\Console\Commands;

use Symfony\Component\Console\Input\InputArgument;
use Illuminate\Support\Facades\File;

class MakeTrait extends \App\Console\CommandMaker
{
    protected $name = 'make:trait';
    protected $description = 'Create a new Trait';
    protected $type = 'Trait';
    protected $namespace = null;
    protected $typeName = 'trait';
    protected $classType = '';
    protected $fileName = '';

    protected function getPath($name)
    {
        return $this->argument('traitPath');
    }

    protected function getArguments()
    {
        return [
            ['name', InputArgument::REQUIRED, 'The name of the class'],
            ['fileName', InputArgument::REQUIRED, 'The fileName of the class'],
            ['content', InputArgument::REQUIRED, 'The content of the class'],
            ['namespace', InputArgument::REQUIRED, 'The namespace of the class'],
            ['traitPath', InputArgument::REQUIRED, 'The traitPath of the class'],
        ];
    }

    protected function contentGenerator()
    {

        $this->main();

        $this->params['uses'] = $this->uses;
        $this->params['properties'] = $this->properties;
        $this->params['methods'] = $this->methods;
        $this->params['typeName'] = $this->typeName;
        $this->params['classType'] = '';
        $this->params['name_space'] = $this->argument('namespace');
        $this->params['class_name'] = $this->argument('name');
    }

    protected function getDefaultNamespace($rootNamespace)
    {
        return $this->argument('namespace');
    }

    protected function main(): void
    {

        $fileName = $this->argument('fileName');
        $this->uses = "";
        $this->properties = "";
        $this->methods = $this->argument('content');
    }

}