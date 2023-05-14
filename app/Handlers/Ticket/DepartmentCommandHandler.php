<?php
namespace App\Handlers\Ticket;

use App\Commands\Ticket\DepartmentCreateCommand;
use App\Commands\Ticket\DepartmentUpdateCommand;
use App\Commands\Ticket\DepartmentDeleteCommand;
use App\Models\Ticket\Department;

class DepartmentCommandHandler {
    
    public static function create(DepartmentCreateCommand $command) {
        $Department = new Department();
        $Department->fill((array) $command);
        return $Department->save();
    }
    
    public static function update(DepartmentUpdateCommand $command) {
		$Department = Department::find($command->id);
        $Department->fill((array) $command);
        return $Department->save();
	}
	
	public static function delete(DepartmentDeleteCommand $command) {
        return Department::destroy($command->id);
    }
}