<?php

namespace App\Http\Controllers;

use App\Models\EmployeeShift;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminRosterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.roster.index', [
            'employees' => User::query()
                ->where('role', 'employee')
                ->orderBy('name')
                ->get(['id', 'name', 'employee_number', 'department']),
            'shifts' => EmployeeShift::query()
                ->with('user:id,name,employee_number,department')
                ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
                ->orderBy('shift_date')
                ->orderBy('start_time')
                ->get(),
        ]);
    }

    public function calendar(Request $request): View
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', Rule::in(['month', 'week', 'day', 'list'])],
            'week' => ['nullable', 'date_format:Y-m-d'],
            'department' => ['nullable', 'string', Rule::in(config('departments.list', []))],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'department'])],
        ]);
        $department = $validated['department'] ?? null;
        $search = trim($validated['search'] ?? '');
        $search = $search !== '' ? $search : null;
        $sort = $validated['sort'] ?? 'name_asc';
        $selectedDate = Carbon::createFromFormat(
            'Y-m-d',
            $validated['date'] ?? $validated['week'] ?? Carbon::today('Asia/Manila')->toDateString(),
            'Asia/Manila',
        );
        $viewMode = $validated['view'] ?? (
            isset($validated['week']) && ! isset($validated['date']) ? 'week' : 'month'
        );
        [$rangeStart, $rangeEnd] = match ($viewMode) {
            'month' => [
                $selectedDate->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY),
                $selectedDate->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY),
            ],
            'day' => [$selectedDate->copy()->startOfDay(), $selectedDate->copy()->endOfDay()],
            default => [
                $selectedDate->copy()->startOfWeek(Carbon::SUNDAY),
                $selectedDate->copy()->startOfWeek(Carbon::SUNDAY)->addDays(6)->endOfDay(),
            ],
        };
        $dayCount = (int) $rangeStart->diffInDays($rangeEnd) + 1;
        $days = collect(range(0, $dayCount - 1))
            ->map(fn (int $offset): Carbon => $rangeStart->copy()->addDays($offset));
        $employeeQuery = User::query()
            ->where('role', 'employee')
            ->when($department, fn ($query) => $query->where('department', $department))
            ->when($search, fn ($query) => $query->where(
                fn ($searchQuery) => $searchQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('employee_number', 'like', '%'.$search.'%'),
            ));
        $employees = match ($sort) {
            'name_desc' => $employeeQuery->orderByDesc('name')->get(['id', 'name', 'employee_number', 'department']),
            'department' => $employeeQuery
                ->orderBy('department')
                ->orderBy('name')
                ->get(['id', 'name', 'employee_number', 'department']),
            default => $employeeQuery->orderBy('name')->get(['id', 'name', 'employee_number', 'department']),
        };
        $filterQuery = array_filter([
            'department' => $department,
            'search' => $search,
            'sort' => $sort === 'name_asc' ? null : $sort,
        ], static fn ($value): bool => $value !== null && $value !== '');
        $shifts = EmployeeShift::query()
            ->with('user:id,name,employee_number,department')
            ->whereIn('user_id', $employees->pluck('id')->all())
            ->whereDate('shift_date', '>=', $rangeStart->toDateString())
            ->whereDate('shift_date', '<=', $rangeEnd->toDateString())
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->get();
        $shiftDateKey = static fn ($shift): string => Carbon::parse($shift->shift_date)->toDateString();
        $shiftsByDate = $shifts->groupBy($shiftDateKey);
        $shiftsByEmployeeAndDate = $shifts
            ->groupBy('user_id')
            ->map(fn ($employeeShifts) => $employeeShifts->groupBy($shiftDateKey));
        $previousDate = match ($viewMode) {
            'month' => $selectedDate->copy()->subMonthNoOverflow(),
            'day' => $selectedDate->copy()->subDay(),
            default => $selectedDate->copy()->subWeek(),
        };
        $nextDate = match ($viewMode) {
            'month' => $selectedDate->copy()->addMonthNoOverflow(),
            'day' => $selectedDate->copy()->addDay(),
            default => $selectedDate->copy()->addWeek(),
        };
        $periodTitle = match ($viewMode) {
            'month' => $selectedDate->format('F Y'),
            'day' => $selectedDate->format('l, F j, Y'),
            default => $rangeStart->format('M j').' – '.$rangeEnd->format('M j, Y'),
        };

        return view('admin.roster.calendar', [
            'days' => $days,
            'employees' => $employees,
            'departments' => config('departments.list', []),
            'department' => $department,
            'search' => $search,
            'sort' => $sort,
            'filterQuery' => $filterQuery,
            'shiftsByDate' => $shiftsByDate,
            'shiftsByEmployeeAndDate' => $shiftsByEmployeeAndDate,
            'shiftCount' => $shifts->count(),
            'today' => Carbon::today('Asia/Manila')->toDateString(),
            'selectedDate' => $selectedDate,
            'viewMode' => $viewMode,
            'periodTitle' => $periodTitle,
            'currentMonth' => $selectedDate->format('Y-m'),
            'previousDate' => $previousDate->toDateString(),
            'nextDate' => $nextDate->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validateShift($request);

        if ($this->hasOverlappingShift($validated)) {
            return back()
                ->withErrors(['start_time' => 'This shift overlaps another shift assigned to the employee.'])
                ->withInput();
        }

        EmployeeShift::create($validated);

        return redirect()
            ->route('admin.roster.manage')
            ->with('status', 'Shift assigned successfully.');
    }

    public function update(Request $request, EmployeeShift $shift): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validateShift($request);

        if ($this->hasOverlappingShift($validated, $shift)) {
            return back()
                ->withErrors(['start_time' => 'This shift overlaps another shift assigned to the employee.'])
                ->withInput();
        }

        $shift->update($validated);

        return redirect()
            ->route('admin.roster.manage')
            ->with('status', 'Shift updated successfully.');
    }

    public function destroy(Request $request, EmployeeShift $shift): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $shift->delete();

        return redirect()
            ->route('admin.roster.manage')
            ->with('status', 'Shift removed from the roster.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }

    /**
     * @return array{user_id: int, shift_date: string, start_time: string, end_time: string, notes: ?string}
     */
    private function validateShift(Request $request): array
    {
        $input = $request->all();

        foreach (['start_time', 'end_time'] as $field) {
            if (\is_string($input[$field] ?? null)) {
                $input[$field] = strtoupper(trim($input[$field]));
            }
        }

        $validated = validator($input, [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'employee')],
            'shift_date' => ['required', 'date', 'after_or_equal:'.Carbon::today('Asia/Manila')->toDateString()],
            'start_time' => ['required', 'date_format:h:i A'],
            'end_time' => ['required', 'date_format:h:i A'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'start_time.date_format' => 'The start time must include AM or PM, for example 08:00 AM.',
            'end_time.date_format' => 'The end time must include AM or PM, for example 04:00 PM.',
        ])->validate();

        $validated['start_time'] = Carbon::createFromFormat('h:i A', $validated['start_time'])->format('H:i');
        $validated['end_time'] = Carbon::createFromFormat('h:i A', $validated['end_time'])->format('H:i');

        if ($validated['end_time'] <= $validated['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'The end time must be after start time.',
            ]);
        }

        return $validated;
    }

    /**
     * @param  array{user_id: int, shift_date: string, start_time: string, end_time: string, notes: ?string}  $shift
     */
    private function hasOverlappingShift(array $shift, ?EmployeeShift $except = null): bool
    {
        $query = EmployeeShift::query()
            ->where('user_id', $shift['user_id'])
            ->whereDate('shift_date', $shift['shift_date'])
            ->where('start_time', '<', $shift['end_time'])
            ->where('end_time', '>', $shift['start_time']);

        if ($except) {
            $query->where('id', '!=', $except->id);
        }

        return $query->exists();
    }
}
