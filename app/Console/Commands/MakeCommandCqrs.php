<?php

namespace App\Console\Commands;

class MakeCommandCqrs extends \App\Console\CommandMaker
{
    protected $name = 'make:command_cqrs';
    protected $description = 'Create a new Command for CQRS';
    protected $type = 'Command';
    protected $typeName = 'Class';
    protected $namespace = 'Commands';

    protected function main() : void
    {
        $name = $this->argument('name');       
        $modelString = "App\\Models\\{$name}";
        $properties = '';
        if (class_exists($modelString)) {
            $model = new $modelString();
            $modelFields = count($model->getAttributes()) > 0 ? $model->getAttributes() : \DB::getSchemaBuilder()->getColumnListing($model->getTable());

            $properties = $this->propertyCreator($modelFields);
        }

        $this->properties = $properties;
    }
}