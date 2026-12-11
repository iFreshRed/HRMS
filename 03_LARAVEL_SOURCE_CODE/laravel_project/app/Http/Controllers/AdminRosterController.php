<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DepartmentStaffAccess;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminRosterController extends Controller
{
    use DepartmentStaffAccess;

    public function index(Request $request): View
    {
        $workspaceDepartment = $this->authorizeCompanyRoster($request);
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $searchTerm = '%'.$search.'%';

        return view('admin.roster.index', [
            'workspaceDepartment' => $workspaceDepartment,
            'workspaceBaseUrl' => $workspaceDepartment
                ? route('staff.workspace', absolute: false)
                : route('dashboard', absolute: false),
            'activeSection' => $workspaceDepartment ? 'shifts' : 'roster',
            'departments' => Department::query()
                ->when($workspaceDepartment, fn ($query) => $query->whereKey($workspaceDepartment->id))
                ->orderBy('name')
                ->get(['id', 'name']),
            'employees' => User::query()
                ->whereIn('role', $workspaceDepartment ? ['employee'] : ['employee', 'staff'])
                ->when($workspaceDepartment, fn ($query) => $query->where('department', $workspaceDepartment->name))
                ->orderBy('name')
                ->get(['id', 'name', 'employee_number', 'department', 'role']),
            'shifts' => EmployeeShift::query()
                ->with('user:id,name,employee_number,department')
                ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
                ->when($workspaceDepartment, fn ($query) => $query->whereHas(
                    'user',
                    fn ($userQuery) => $userQuery
                        ->where('role', 'employee')
                        ->where('department', $workspaceDepartment->name),
                ))
                ->when($search !== '', function ($query) use ($searchTerm): void {
                    $query->where(function ($query) use ($searchTerm): void {
                        $query->whereHas('user', function ($userQuery) use ($searchTerm): void {
                            $userQuery->where('name', 'like', $searchTerm)
                                ->orWhere('employee_number', 'like', $searchTerm)
                                ->orWhere('department', 'like', $searchTerm);
                        })
                            ->orWhere('work', 'like', $searchTerm)
                            ->orWhere('notes', 'like', $searchTerm)
                            ->orWhere('shift_date', 'like', $searchTerm);
                    });
                })
                ->orderBy('shift_date')
                ->orderBy('start_time')
                ->orderBy('id')
                ->paginate(30)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function calendar(Request $request): View
    {
        $workspaceDepartment = $this->authorizeCompanyRoster($request);

        $allowedDepartments = $workspaceDepartment
            ? [$workspaceDepartment->name]
            : Department::query()->pluck('name')->all();
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', Rule::in(['month', 'week', 'day', 'list'])],
            'week' => ['nullable', 'date_format:Y-m-d'],
            'department' => ['nullable', 'string', Rule::in($allowedDepartments)],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'department'])],
        ]);
        $department = $workspaceDepartment?->name ?? ($validated['department'] ?? null);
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
            ->whereIn('role', $workspaceDepartment ? ['employee'] : ['employee', 'staff'])
            ->when($workspaceDepartment, fn ($query) => $query->where('department', $workspaceDepartment->name))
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
            'workspaceDepartment' => $workspaceDepartment,
            'workspaceBaseUrl' => $workspaceDepartment
                ? route('staff.workspace', absolute: false)
                : route('dashboard', absolute: false),
            'activeSection' => $workspaceDepartment ? 'shifts' : 'roster',
            'days' => $days,
            'employees' => $employees,
            'departments' => Department::query()
                ->when($workspaceDepartment, fn ($query) => $query->whereKey($workspaceDepartment->id))
                ->orderBy('name')
                ->pluck('name'),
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

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $department = $this->authorizeRosterManager($request);
        $validated = $this->validateShift($request, $department);

        if ($this->hasOverlappingShift($validated)) {
            return back()
                ->withErrors(['start_time' => 'This shift overlaps another shift assigned to the employee.'])
                ->withInput();
        }

        $shift = EmployeeShift::create($validated)->load('user:id,name,employee_number,department');

        if ($request->expectsJson()) {
            return response()->json($this->serializeShift($shift), 201);
        }

        return $this->redirectToRoster()
            ->with('status', 'Shift assigned successfully.');
    }

    public function storeRecurring(Request $request): JsonResponse|RedirectResponse
    {
        $department = $this->authorizeRosterManager($request);

        $input = $request->all();
        $departmentName = $department?->name ?? (\is_string($input['department'] ?? null) ? $input['department'] : null);
        $input['department'] = $departmentName;

        foreach (['morning_start', 'morning_end', 'afternoon_start', 'afternoon_end'] as $field) {
            if (\is_string($input[$field] ?? null)) {
                $input[$field] = strtoupper(trim($input[$field]));
            }
        }

        $validated = validator($input, [
            'department' => ['required', 'string', Rule::exists('departments', 'name')],
            'user_id' => ['required', 'integer', $this->departmentUserRule(
                $departmentName,
                $request->user()->role === 'admin',
            )],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.Carbon::today('Asia/Manila')->toDateString()],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'morning_start' => ['required', 'date_format:h:i A'],
            'morning_end' => ['required', 'date_format:h:i A'],
            'afternoon_start' => ['required', 'date_format:h:i A'],
            'afternoon_end' => ['required', 'date_format:h:i A'],
            'work' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:120'],
        ])->validate();

        $startDate = Carbon::createFromFormat('Y-m-d', $validated['start_date'], 'Asia/Manila')->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $validated['end_date'], 'Asia/Manila')->startOfDay();

        if ($startDate->diffInDays($endDate) > 364) {
            throw ValidationException::withMessages([
                'end_date' => 'Choose a schedule range of no more than 365 days.',
            ]);
        }

        $times = [];
        foreach (['morning_start', 'morning_end', 'afternoon_start', 'afternoon_end'] as $field) {
            $times[$field] = Carbon::createFromFormat('h:i A', $validated[$field])->format('H:i');
        }

        if (
            $times['morning_start'] >= $times['morning_end']
            || $times['morning_end'] >= $times['afternoon_start']
            || $times['afternoon_start'] >= $times['afternoon_end']
        ) {
            throw ValidationException::withMessages([
                'afternoon_start' => 'Set four times in order, with a break between the morning and afternoon work periods.',
            ]);
        }

        $dates = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($date->isWeekday()) {
                $dates[] = $date->toDateString();
            }
        }

        if ($dates === []) {
            throw ValidationException::withMessages([
                'start_date' => 'The selected date range must include at least one weekday.',
            ]);
        }

        $createdCount = DB::transaction(function () use ($validated, $times, $dates): int {
            $existingShifts = EmployeeShift::query()
                ->where('user_id', $validated['user_id'])
                ->whereBetween('shift_date', [$dates[0], $dates[array_key_last($dates)]])
                ->lockForUpdate()
                ->get()
                ->groupBy(fn (EmployeeShift $shift): string => $shift->shift_date->toDateString());
            $rows = [];
            $conflicts = [];
            $now = now();

            foreach ($dates as $date) {
                $candidate = [
                    'user_id' => $validated['user_id'],
                    'shift_date' => $date,
                    'start_time' => $times['morning_start'],
                    'break_start_time' => $times['morning_end'],
                    'break_end_time' => $times['afternoon_start'],
                    'end_time' => $times['afternoon_end'],
                ];

                $overlaps = false;
                foreach ($existingShifts->get($date, collect()) as $existingShift) {
                    if ($this->schedulesOverlap($candidate, $existingShift)) {
                        $overlaps = true;
                        break;
                    }
                }

                if ($overlaps) {
                    $conflicts[] = Carbon::parse($date)->format('M j, Y');

                    continue;
                }

                $rows[] = [
                    ...$candidate,
                    'work' => $validated['work'],
                    'notes' => $validated['notes'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($conflicts !== []) {
                throw ValidationException::withMessages([
                    'start_date' => 'The employee already has overlapping work on: '.implode(', ', array_slice($conflicts, 0, 5)).'. No shifts were saved.',
                ]);
            }

            EmployeeShift::query()->insert($rows);

            return count($rows);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Monthly schedule assigned: '.$createdCount.' weekday shifts created.',
                'scheduled_days' => $createdCount,
            ], 201);
        }

        return $this->redirectToRoster()
            ->with('status', 'Monthly schedule assigned: '.$createdCount.' weekday shifts created.');
    }

    public function update(Request $request, EmployeeShift $shift): RedirectResponse|JsonResponse
    {
        $department = $this->authorizeRosterManager($request);
        $this->ensureDepartmentUser($department, $shift->user);
        $validated = $this->validateShift($request, $department);

        if ($this->hasOverlappingShift($validated, $shift)) {
            return back()
                ->withErrors(['start_time' => 'This shift overlaps another shift assigned to the employee.'])
                ->withInput();
        }

        $shift->update($validated);
        $shift->load('user:id,name,employee_number,department');

        if ($request->expectsJson()) {
            return response()->json($this->serializeShift($shift));
        }

        return $this->redirectToRoster()
            ->with('status', 'Shift updated successfully.');
    }

    public function destroy(Request $request, EmployeeShift $shift): RedirectResponse|JsonResponse
    {
        $department = $this->authorizeRosterManager($request);
        $this->ensureDepartmentUser($department, $shift->user);
        $shift->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Shift removed from the roster.']);
        }

        return $this->redirectToRoster()
            ->with('status', 'Shift removed from the roster.');
    }

    private function authorizeCompanyRoster(Request $request): ?Department
    {
        return $this->authorizeAdminOrStaff($request);
    }

    private function authorizeRosterManager(Request $request): ?Department
    {
        return $this->authorizeAdminOrStaff($request);
    }

    private function redirectToRoster(): RedirectResponse
    {
        return redirect()->route('admin.roster.manage');
    }

    /**
     * @return array{user_id: int, shift_date: string, start_time: string, end_time: string, break_start_time?: ?string, break_end_time?: ?string, work: string, notes: ?string}
     */
    private function validateShift(Request $request, ?Department $department = null): array
    {
        $input = $request->all();
        $departmentName = $department?->name ?? ($input['department'] ?? null);

        if ($department) {
            $input['department'] = $department->name;
        }

        foreach (['start_time', 'end_time', 'break_start_time', 'break_end_time'] as $field) {
            if (\is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
                if ($department && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $input[$field])) {
                    $input[$field] = Carbon::createFromFormat('H:i', $input[$field])->format('h:i A');
                } else {
                    $input[$field] = strtoupper($input[$field]);
                }
            }
        }

        $validated = validator($input, [
            'department' => ['required', 'string', Rule::exists('departments', 'name')],
            'user_id' => ['required', 'integer', $this->departmentUserRule(
                $departmentName,
                $request->user()->role === 'admin',
            )],
            'shift_date' => ['required', 'date', 'after_or_equal:'.Carbon::today('Asia/Manila')->toDateString()],
            'start_time' => ['required', 'date_format:h:i A'],
            'end_time' => ['required', 'date_format:h:i A'],
            'break_start_time' => ['nullable', 'date_format:h:i A'],
            'break_end_time' => ['nullable', 'date_format:h:i A'],
            'work' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:120'],
        ], [
            'start_time.date_format' => 'The start time must include AM or PM, for example 08:00 AM.',
            'end_time.date_format' => 'The end time must include AM or PM, for example 04:00 PM.',
        ])->validate();

        unset($validated['department']);
        $validated['start_time'] = Carbon::createFromFormat('h:i A', $validated['start_time'])->format('H:i');
        $validated['end_time'] = Carbon::createFromFormat('h:i A', $validated['end_time'])->format('H:i');

        if ($validated['end_time'] <= $validated['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'The end time must be after start time.',
            ]);
        }

        $hasBreakStart = filled($validated['break_start_time'] ?? null);
        $hasBreakEnd = filled($validated['break_end_time'] ?? null);

        if ($hasBreakStart !== $hasBreakEnd) {
            throw ValidationException::withMessages([
                'break_start_time' => 'Set both break times or leave both blank.',
            ]);
        }

        if ($hasBreakStart && $hasBreakEnd) {
            $validated['break_start_time'] = Carbon::createFromFormat('h:i A', $validated['break_start_time'])->format('H:i');
            $validated['break_end_time'] = Carbon::createFromFormat('h:i A', $validated['break_end_time'])->format('H:i');

            if (
                $validated['start_time'] >= $validated['break_start_time']
                || $validated['break_start_time'] >= $validated['break_end_time']
                || $validated['break_end_time'] >= $validated['end_time']
            ) {
                throw ValidationException::withMessages([
                    'break_start_time' => 'Break times must fall between the start and end of the shift.',
                ]);
            }
        } elseif ($hasBreakStart || $hasBreakEnd) {
            $validated['break_start_time'] = null;
            $validated['break_end_time'] = null;
        }

        return $validated;
    }

    private function departmentUserRule(?string $departmentName, bool $includeStaff = false): Exists
    {
        return Rule::exists('users', 'id')->where(
            fn ($query) => $query
                ->whereIn('role', $includeStaff ? ['employee', 'staff'] : ['employee'])
                ->where('department', $departmentName),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeShift(EmployeeShift $shift): array
    {
        return [
            'id' => $shift->id,
            'user_id' => $shift->user_id,
            'employee' => $shift->user->name,
            'shift_date' => $shift->shift_date->toDateString(),
            'start_time' => Carbon::parse($shift->start_time)->format('h:i A'),
            'end_time' => Carbon::parse($shift->end_time)->format('h:i A'),
            'break_start_time' => $shift->break_start_time
                ? Carbon::parse($shift->break_start_time)->format('h:i A')
                : null,
            'break_end_time' => $shift->break_end_time
                ? Carbon::parse($shift->break_end_time)->format('h:i A')
                : null,
            'work' => $shift->work,
            'notes' => $shift->notes,
        ];
    }

    /**
     * @param  array{user_id: int, shift_date: string, start_time: string, end_time: string, break_start_time?: ?string, break_end_time?: ?string, work: string, notes: ?string}  $shift
     */
    private function hasOverlappingShift(array $shift, ?EmployeeShift $except = null): bool
    {
        $query = EmployeeShift::query()
            ->where('user_id', $shift['user_id'])
            ->whereDate('shift_date', $shift['shift_date']);

        if ($except) {
            $query->where('id', '!=', $except->id);
        }

        foreach ($query->get() as $existing) {
            if ($this->schedulesOverlap($shift, $existing)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{start_time: string, end_time: string, break_start_time?: ?string, break_end_time?: ?string}  $candidate
     */
    private function schedulesOverlap(array $candidate, EmployeeShift $existing): bool
    {
        $candidateIntervals = $this->workIntervals(
            $candidate['start_time'],
            $candidate['end_time'],
            $candidate['break_start_time'] ?? null,
            $candidate['break_end_time'] ?? null,
        );
        $existingIntervals = $this->workIntervals(
            $existing->start_time,
            $existing->end_time,
            $existing->break_start_time,
            $existing->break_end_time,
        );

        foreach ($candidateIntervals as [$candidateStart, $candidateEnd]) {
            foreach ($existingIntervals as [$existingStart, $existingEnd]) {
                if ($candidateStart < $existingEnd && $candidateEnd > $existingStart) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function workIntervals(
        string $start,
        string $end,
        ?string $breakStart,
        ?string $breakEnd,
    ): array {
        if (! $breakStart || ! $breakEnd) {
            return [[substr($start, 0, 5), substr($end, 0, 5)]];
        }

        return [
            [substr($start, 0, 5), substr($breakStart, 0, 5)],
            [substr($breakEnd, 0, 5), substr($end, 0, 5)],
        ];
    }
}
