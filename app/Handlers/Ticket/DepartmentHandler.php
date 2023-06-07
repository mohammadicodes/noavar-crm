<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Department;
use App\Commands\Ticket\DepartmentCommand;

Class DepartmentHandler
{


    public static function create(DepartmentCommand $command) {
        $Department = new Department();
        $Department->fill(arrayWithoutNull((array) $command));
        return $Department->save();
    }
    
    public static function update(DepartmentCommand $command) {
		$Department = Department::find($command->id);
        $Department->fill(arrayWithoutNull((array) $command));
        return $Department->save();
	}
	
	public static function delete(DepartmentCommand $command) {
        return Department::destroy($command->id);
    }
}