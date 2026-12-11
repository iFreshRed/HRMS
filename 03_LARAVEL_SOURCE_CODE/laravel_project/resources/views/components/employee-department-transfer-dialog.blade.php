@props(['departments'])

<dialog
    class="account-password-dialog"
    id="employeeDepartmentTransferDialog"
    aria-labelledby="employeeDepartmentTransferTitle"
    aria-describedby="employeeDepartmentTransferDescription"
    data-open-on-load="{{ $errors->has('department') && old('employee_id') ? 'true' : 'false' }}"
>
    <form
        class="account-password-form"
        id="employeeDepartmentTransferForm"
        method="POST"
        action=""
        data-department-update-url-template="{{ route('employees.department.update', ['employee' => '__EMPLOYEE_ID__'], absolute: false) }}"
    >
        @csrf
        @method('PATCH')
        <input id="departmentTransferEmployeeId" name="employee_id" type="hidden" value="{{ old('employee_id') }}">
        <input id="departmentTransferEmployeeName" name="employee_name" type="hidden" value="{{ old('employee_name') }}">
        <input id="departmentTransferCurrentDepartment" name="current_department" type="hidden" value="{{ old('current_department') }}">

        <header class="account-password-heading">
            <div>
                <p class="account-management-eyebrow">Employee record</p>
                <h2 id="employeeDepartmentTransferTitle">Transfer department</h2>
            </div>
            <button class="account-password-close" type="button" data-close-department-transfer aria-label="Close dialog">&times;</button>
        </header>

        <p class="account-password-description" id="employeeDepartmentTransferDescription">
            Move <strong data-transfer-employee-name>this employee</strong> from
            <strong data-transfer-current-department>their current department</strong> to another active department.
        </p>

        <label class="account-password-field" for="employeeTransferDepartment">
            <span>New department</span>
            <select id="employeeTransferDepartment" class="employee-transfer-department-select" name="department" required>
                <option value="" disabled @selected(old('department') === null || old('department') === '')>Choose an active department</option>
                @foreach ($departments as $department)
                    @if ($department !== old('current_department'))
                        <option value="{{ $department }}" @selected(old('department') === $department)>{{ $department }}</option>
                    @endif
                @endforeach
            </select>
            @error('department')
                <span class="field-error" role="alert">{{ $message }}</span>
            @enderror
        </label>

        <footer class="account-password-actions">
            <button class="secondary" type="button" data-close-department-transfer>Cancel</button>
            <button class="primary" type="submit" @disabled($departments->isEmpty())>Transfer employee</button>
        </footer>
    </form>
</dialog>
