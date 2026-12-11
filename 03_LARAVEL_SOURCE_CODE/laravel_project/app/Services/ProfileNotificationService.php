<?php

namespace App\Services;

use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ProfileNotificationService
{
    public function notifyAccountCreated(User $user): void
    {
        $this->notify($user, 'Account created', 'Your employee account is ready. Contact HR if you did not expect this account.', 'security', route('profile.edit', absolute: false), 'account-created:'.$user->getKey());
    }

    public function notifySignInDetailsChanged(User $user): void
    {
        $this->notify($user, 'Sign-in details changed', 'The email address linked to your account was updated. Contact HR if you did not make this change.', 'security', route('profile.edit', absolute: false), 'sign-in-details-changed:'.$user->getKey().':'.Str::uuid());
    }

    public function notifyDepartmentStaffPromotion(User $user, Department $department): void
    {
        $this->notify(
            $user,
            'Promotion to department staff',
            'You have been promoted by the Admin. Congratulations, you are now the department staff.',
            'promotion',
            route('profile.show', absolute: false),
            'department-staff-promotion:'.$department->getKey().':'.$user->getKey().':'.Str::uuid(),
        );
    }

    public function notifyPasswordChanged(User $user, string $message): void
    {
        $this->notify($user, 'Password changed', $message, 'security', route('profile.edit', absolute: false), 'password-changed:'.$user->getKey().':'.Str::uuid());
    }

    public function notifyLeaveRequestSubmitted(LeaveRequest $leaveRequest): void
    {
        $employee = $leaveRequest->user()->firstOrFail();
        $recipients = User::query()->where('role', 'admin')->get();

        $department = Department::query()
            ->where('name', $employee->department)
            ->first();
        $staffUserId = $department?->getAttribute('staff_user_id');
        $staff = $staffUserId
            ? User::query()->whereKey($staffUserId)->where('role', 'staff')->first()
            : null;

        if ($staff) {
            $recipients->push($staff);
        }

        $leaveType = (string) $leaveRequest->getAttribute('leave_type');
        $message = "{$employee->name} submitted a {$leaveType} leave request.";
        $eventKey = 'leave-request-submitted:'.$leaveRequest->getKey();

        foreach ($recipients->unique('id') as $recipient) {
            if ($recipient->is($employee)) {
                continue;
            }

            $this->notify(
                $recipient,
                'New leave request',
                $message,
                'leave',
                $this->workspaceUrl($recipient),
                $eventKey,
            );
        }
    }

    public function notifyLeaveRequestReviewed(LeaveRequest $leaveRequest): void
    {
        $employee = $leaveRequest->user()->firstOrFail();
        $leaveType = (string) $leaveRequest->getAttribute('leave_type');
        $status = (string) $leaveRequest->getAttribute('status');
        $this->notify(
            $employee,
            'Leave request '.$status,
            "Your {$leaveType} leave request was {$status}.",
            'leave',
            $this->workspaceUrl($employee),
            'leave-request-reviewed:'.$leaveRequest->getKey().':'.$status,
        );
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $holidays
     * @param  Collection<int, array<string, mixed>>  $birthdays
     */
    public function syncUpcomingCalendarNotifications(
        User $user,
        Carbon $today,
        Collection $holidays,
        Collection $birthdays,
    ): void {
        $lastNotificationDate = $today->copy()->addDays(7);

        foreach ($holidays as $holiday) {
            $date = Carbon::parse($holiday['date']);
            if ($date->gt($lastNotificationDate)) {
                continue;
            }

            $this->notify(
                $user,
                'Upcoming holiday',
                "{$holiday['name']} is coming up on ".$date->format('M j').'.',
                'holiday',
                route('profile.show', absolute: false),
                'holiday:'.hash('sha256', $holiday['name'].'|'.$date->toDateString()),
            );
        }

        foreach ($birthdays as $birthday) {
            $date = Carbon::parse($birthday['date']);
            if ($date->gt($lastNotificationDate)) {
                continue;
            }

            $source = $birthday['notification_source'] ?? $birthday['name'];
            $this->notify(
                $user,
                'Upcoming birthday',
                "{$birthday['name']}'s birthday is coming up on ".$date->format('M j').'.',
                'birthday',
                route('profile.show', absolute: false),
                'birthday:'.hash('sha256', $source.'|'.$date->toDateString()),
            );
        }
    }

    private function notify(
        User $user,
        string $title,
        string $message,
        string $category,
        string $url,
        string $eventKey,
    ): void {
        if ($user->notifications()->where('data->event_key', $eventKey)->exists()) {
            return;
        }

        $user->notify(new InAppNotification($title, $message, $category, $url, $eventKey));
    }

    private function workspaceUrl(User $user): string
    {
        return match ($user->role) {
            'admin' => route('dashboard', absolute: false),
            'staff' => route('staff.workspace', ['section' => 'leave-requests'], absolute: false),
            default => route('employee.workspace', absolute: false).'#leave-request',
        };
    }
}
