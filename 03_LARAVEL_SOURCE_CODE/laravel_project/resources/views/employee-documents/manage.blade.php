<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Employee documents - PeopleSphere</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
</head>
<body class="account-management-page employee-document-management-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => $workspaceBaseUrl,
        'activeSection' => $activeSection,
        'workspaceDepartment' => $workspaceDepartment,
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <p class="account-management-eyebrow">PeopleSphere · Employee files</p>
                <h1>Employee documents</h1>
                <p class="subtitle">Share and manage files for {{ $employee->name }}.</p>
            </div>
            <a class="secondary employee-document-back" href="{{ $backUrl }}">{{ $backLabel }}</a>
        </header>

        @if (session('status'))
            <p class="account-alert" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="account-management-error" role="alert">
                <p>Please check the document details and try again.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="employee-form-card account-management-card employee-document-upload-card" aria-labelledby="employeeDocumentUploadTitle">
            <p class="account-management-eyebrow">Share a file</p>
            <h2 id="employeeDocumentUploadTitle">Upload a document for {{ $employee->name }}</h2>
            <p class="employee-home-panel-note">The employee can view and download files shared here. Files are stored privately.</p>

            <form
                class="employee-document-upload-form"
                method="POST"
                action="{{ route('employees.documents.store', ['employee' => $employee->id], absolute: false) }}"
                enctype="multipart/form-data"
            >
                @csrf
                <label>
                    <span>Document title</span>
                    <input type="text" name="title" value="{{ old('title') }}" maxlength="120" required>
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label>
                    <span>Category <small>(optional)</small></span>
                    <input type="text" name="category" value="{{ old('category') }}" maxlength="80" placeholder="e.g. Contract, ID, Certificate">
                    @error('category') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label class="employee-document-file-field">
                    <span>File</span>
                    <input
                        type="file"
                        name="document"
                        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                        required
                    >
                    <small>PDF, DOC, DOCX, JPG, or PNG · Maximum 10 MB</small>
                    @error('document') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <button class="primary employee-document-upload-button" type="submit">Upload document</button>
            </form>
        </section>

        <section class="employee-form-card account-management-card employee-document-list-card" aria-labelledby="employeeDocumentListTitle">
            <div class="account-management-list-heading">
                <div>
                    <p class="account-management-eyebrow">Shared files</p>
                    <h2 id="employeeDocumentListTitle">Documents for {{ $employee->name }}</h2>
                </div>
                <span>{{ $documents->count() }} {{ \Illuminate\Support\Str::plural('document', $documents->count()) }}</span>
            </div>

            <div class="staff-table-wrap">
                <table class="staff-data-table employee-document-table">
                    <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>File name</th>
                        <th>Uploaded by</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td>{{ $document->title }}</td>
                            <td>{{ $document->category ?: '—' }}</td>
                            <td>{{ $document->original_name }}</td>
                            <td>{{ $document->uploader?->name ?: 'Former account' }}</td>
                            <td><time datetime="{{ $document->created_at->toIso8601String() }}">{{ $document->created_at->format('M j, Y') }}</time></td>
                            <td>
                                <div class="employee-document-actions">
                                    <a
                                        class="account-position-trigger"
                                        href="{{ route('employee-documents.download', ['document' => $document->id], absolute: false) }}"
                                    >Download</a>
                                    <form
                                        method="POST"
                                        action="{{ route('employee-documents.destroy', ['document' => $document->id], absolute: false) }}"
                                        data-document-delete-form
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="employee-document-delete" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="account-management-empty" colspan="6">No documents have been shared with this employee yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script>
    document.querySelectorAll('[data-document-delete-form]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm('Delete this employee document?')) event.preventDefault();
        });
    });
</script>
</body>
</html>
