<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DepartmentStaffAccess;
use App\Models\LeaveRequest;
use App\Services\ProfileNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminLeaveRequestController extends Controller
{
    use DepartmentStaffAccess;

    public function update(
        Request $request,
        LeaveRequest $leaveRequest,
        ProfileNotificationService $profileNotifications,
    ): JsonResponse {
        $department = $this->authorizeAdminOrStaff($request);
        if ($department) {
            abort_unless($leaveRequest->user->department === $department->name, 404);
            abort_unless($leaveRequest->user_id !== $request->user()->id, 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['Approved', 'Rejected'])],
        ]);

        if ($leaveRequest->status !== 'Pending') {
            return response()->json([
                'message' => 'This leave request has already been reviewed.',
            ], 409);
        }

        $leaveRequest->update([
            'status' => $validated['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        $profileNotifications->notifyLeaveRequestReviewed($leaveRequest);

        return response()->json([
            'status' => $leaveRequest->status,
        ]);
    }
}
