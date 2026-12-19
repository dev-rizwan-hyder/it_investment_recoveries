<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\LinkSquareTeamMemberRequest;
use App\Models\Employee;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTeamSync;

class EmployeeSquareController extends Controller
{
    public function __construct(private SquareTeamSync $sync) {}

    /** The Square card's contents, loaded after the profile so a slow or failing Square can't hold the page up. */
    public function show(Employee $employee)
    {
        $members = collect();
        $error = null;

        try {
            $members = $this->sync->teamMembers();
        } catch (SquareHrException $e) {
            $error = $e->getMessage();
        }

        $taken = Employee::withTrashed()->whereKeyNot($employee->id)->whereNotNull('square_team_member_id')->pluck('square_team_member_id')->flip();

        return view('admin.employees.partials.square-link', [
            'employee' => $employee,
            'error' => $error,
            'linked' => $members->get($employee->square_team_member_id),
            'choices' => $members->filter(fn ($member) => $member['active'] && ! $taken->has($member['id']))->sortBy('name'),
        ]);
    }

    public function update(LinkSquareTeamMemberRequest $request, Employee $employee)
    {
        try {
            $this->sync->link($employee, $request->validated('square_team_member_id'), $this->sync->teamMembers());
        } catch (SquareHrException $e) {
            return $this->back($employee)->withErrors(['square_team_member_id' => $e->getMessage()]);
        }

        return $this->back($employee)->with('success', 'Linked to Square.');
    }

    public function destroy(Employee $employee)
    {
        $this->sync->unlink($employee);

        return $this->back($employee)->with('success', 'Unlinked from Square. Auto-link is off for this employee.');
    }

    public function unlock(Employee $employee)
    {
        $this->sync->unlockAutoLink($employee);

        return $this->back($employee)->with('success', 'Auto-link turned back on.');
    }

    private function back(Employee $employee)
    {
        return redirect()->route('admin.employees.show', $employee);
    }
}
