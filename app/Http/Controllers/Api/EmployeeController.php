<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    /** The Employee app's tabs this user may see. (The unfinished Timesheet tab is left out.) */
    public function viewableTabs(): array
    {
        return [
            ['id' => '1', 'tab' => 'myhours', 'name' => 'My Hours'],
            ['id' => '2', 'tab' => 'adminschedule', 'name' => 'Admin Schedule'],
            ['id' => '3', 'tab' => 'attendantschedule', 'name' => 'Attendant Schedule'],
            ['id' => '4', 'tab' => 'programmerschedule', 'name' => 'Programmer Schedule'],
        ];
    }

    /** The logged-in user, with their permission flags. */
    public function permissions(Request $request): User
    {
        return $request->user();
    }
}
