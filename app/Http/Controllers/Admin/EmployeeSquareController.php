<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\LinkSquareTeamMemberRequest;
use App\Models\Employee;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTeamSync;
use App\Services\Hr\SquareWageService;
use Illuminate\Http\Request;

class EmployeeSquareController extends Controller
{
    public function __construct(
        private SquareTeamSync $sync,
        private SquareWageService $wages,
    ) {}

    /** The Square card's contents, loaded after the profile so a slow or failing Square can't hold the page up. */
    public function show(Employee $employee)
    {
        $members = collect();
        $wageSetting = null;
        $error = null;

        try {
            $members = $this->sync->teamMembers();
            if ($employee->square_team_member_id) {
                $wageSetting = $this->wages->getWageSetting($employee);
            }
        } catch (SquareHrException $e) {
            $error = $e->getMessage();
        }

        $taken = Employee::withTrashed()->whereKeyNot($employee->id)->whereNotNull('square_team_member_id')->pluck('square_team_member_id')->flip();

        return view('admin.employees.partials.square-link', [
            'employee' => $employee,
            'error' => $error,
            'linked' => $members->get($employee->square_team_member_id),
            'wageSetting' => $wageSetting,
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

    public function updateWage(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'pay_type' => 'required|in:HOURLY,SALARY',
            'job_title' => 'required|string|max:100',
            'hourly_rate' => 'nullable|numeric|min:0|max:9999',
            'annual_rate' => 'nullable|numeric|min:0|max:9999999',
            'weekly_hours' => 'nullable|integer|min:1|max:168',
            'is_overtime_exempt' => 'nullable|boolean',
        ]);

        try {
            $this->wages->updateWageSetting($employee, [
                ...$validated,
                'is_overtime_exempt' => $request->boolean('is_overtime_exempt'),
            ]);
        } catch (SquareHrException $e) {
            return $this->back($employee)->withErrors(['square_wage' => $e->getMessage()]);
        }

        return $this->back($employee)->with('success', 'Square wage setting updated.');
    }

    private function back(Employee $employee)
    {
        return redirect()->route('admin.employees.show', $employee);
    }
}
