<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\ProfileNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

class EmployeeLeaveRequestController extends Controller
{
    public function store(Request $request, ProfileNotificationService $profileNotifications): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['employee', 'staff'], true), 403);

        $validatedAction = $request->validate([
            'intent' => ['required', Rule::in(['draft', 'submit'])],
            'draft_id' => ['nullable', 'integer'],
        ]);

        if ($validatedAction['intent'] === 'draft') {
            return $this->saveDraft(
                $request,
                isset($validatedAction['draft_id']) ? (int) $validatedAction['draft_id'] : null
            );
        }

        $validated = $request->validate([
            'leave_type' => ['required', Rule::in(['Vacation', 'Sick leave', 'Personal'])],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $daysRequested = (int) Carbon::parse($validated['start_date'])
            ->diffInDays(Carbon::parse($validated['end_date'])) + 1;

        $attributes = [
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days_requested' => $daysRequested,
            'reason' => $validated['reason'],
            'status' => 'Pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];

        $draft = $this->findDraft(
            $request,
            isset($validatedAction['draft_id']) ? (int) $validatedAction['draft_id'] : null
        );
        if ($draft) {
            $draft->update($attributes);
            $leaveRequest = $draft;
        } else {
            $leaveRequest = $request->user()->leaveRequests()->create($attributes);
        }
        $profileNotifications->notifyLeaveRequestSubmitted($leaveRequest);

        return $this->leaveWorkspaceRedirect('leave-request-submitted');
    }

    private function saveDraft(Request $request, ?int $draftId): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'leave_type' => ['nullable', Rule::in(['Vacation', 'Sick leave', 'Personal'])],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $validator->after(function (ValidatorInstance $validator): void {
            $data = $validator->getData();
            $hasContent = false;

            foreach (['leave_type', 'start_date', 'end_date', 'reason'] as $field) {
                if (isset($data[$field]) && trim((string) $data[$field]) !== '') {
                    $hasContent = true;
                    break;
                }
            }

            if (! $hasContent) {
                $validator->errors()->add('reason', 'Add some details before saving a draft.');
            }

            if (
                isset($data['start_date'], $data['end_date'])
                && ! $validator->errors()->has('start_date')
                && ! $validator->errors()->has('end_date')
                && $data['end_date'] < $data['start_date']
            ) {
                $validator->errors()->add('end_date', 'The end date must be on or after the start date.');
            }
        });

        $validated = $validator->validate();
        $draft = $this->findDraft($request, $draftId);
        $attributes = [
            'leave_type' => $validated['leave_type'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'days_requested' => isset($validated['start_date'], $validated['end_date'])
                ? (int) Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) + 1
                : null,
            'reason' => $validated['reason'] ?? null,
            'status' => 'Draft',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];

        if ($draft) {
            $draft->update($attributes);
        } else {
            $request->user()->leaveRequests()->create($attributes);
        }

        return $this->leaveWorkspaceRedirect('leave-draft-saved');
    }

    private function findDraft(Request $request, ?int $draftId): ?LeaveRequest
    {
        if ($draftId === null) {
            return null;
        }

        return $request->user()
            ->leaveRequests()
            ->where('status', 'Draft')
            ->findOrFail($draftId);
    }

    private function leaveWorkspaceRedirect(string $status): RedirectResponse
    {
        if (auth()->user()->role === 'staff') {
            return redirect()
                ->route('staff.workspace', ['section' => 'leave-requests'])
                ->with('status', $status);
        }

        return redirect()
            ->to(route('employee.workspace', [], false).'#leave-request')
            ->with('status', $status);
    }
}
