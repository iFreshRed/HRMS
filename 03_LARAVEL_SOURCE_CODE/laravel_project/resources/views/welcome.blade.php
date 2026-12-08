<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PeopleSphere - Dashboard</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/peoplesphere.js') }}?v={{ hash_file('sha256', public_path('js/peoplesphere.js')) }}" defer></script>
</head>
<body>
<div class="app">
    @include('partials.people-sidebar', ['workspaceBaseUrl' => '', 'activeSection' => 'dashboard'])

    <main class="main">
        <header class="topbar">
            <div>
                <a class="page-back-link" id="pageBackLink" href="#employees" hidden>&larr; Back to employees</a>
                <h1 id="pageTitle">Good morning, {{ auth()->user()?->name ?? 'Admin' }}</h1>
                <p class="subtitle" id="pageSubtitle">A calm look at your people today.</p>
            </div>
            <div class="actions" id="headerActions">
                <label class="search" aria-label="Search employees">
                    <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                    <input type="search" data-workspace-search placeholder="Search employees">
                </label>
                <button class="primary header-action" type="button" data-header-action="add-employee">Add employee</button>
            </div>
        </header>

        <div id="workspaceContent">
        <section class="stats" aria-label="Workforce summary">
            <article class="stat"><span class="stat-label">Total employees</span><strong class="stat-value">32</strong></article>
            <article class="stat present"><span class="stat-label">Present today</span><strong class="stat-value">24</strong></article>
            <article class="stat leave"><span class="stat-label">On leave</span><strong class="stat-value">4</strong></article>
            <article class="stat pending"><span class="stat-label">Pending leave requests</span><strong class="stat-value">3</strong></article>
        </section>

        <section class="grid">
            <article class="card">
                <div class="card-heading"><h2>Attendance this week</h2></div>
                <div class="chart">
                    <div class="bar-wrap"><div class="bar" style="height:128px"></div><span class="day">Mon</span></div>
                    <div class="bar-wrap"><div class="bar" style="height:137px"></div><span class="day">Tue</span></div>
                    <div class="bar-wrap"><div class="bar" style="height:124px"></div><span class="day">Wed</span></div>
                    <div class="bar-wrap"><div class="bar" style="height:133px"></div><span class="day">Thu</span></div>
                    <div class="bar-wrap"><div class="bar light" style="height:109px"></div><span class="day">Fri</span></div>
                </div>
            </article>

            <article class="card">
                <div class="card-heading"><h2>Pending leave requests</h2></div>
                <div class="leave-list">
                    <div class="leave">
                        <div class="leave-avatar">MA</div>
                        <div><div class="leave-name">Mary Faith Alicaway</div><div class="leave-detail">Vacation · Dec 15–19</div></div>
                        <button class="review" type="button" data-request="Mary Faith Alicaway">Review</button>
                    </div>
                    <div class="leave">
                        <div class="leave-avatar">NC</div>
                        <div><div class="leave-name">Nathaniel Rolando Castellano</div><div class="leave-detail">Sick leave · Dec 9</div></div>
                        <button class="review" type="button" data-request="Nathaniel Rolando Castellano">Review</button>
                    </div>
                    <div class="leave">
                        <div class="leave-avatar">JL</div>
                        <div><div class="leave-name">John Christian Lopez</div><div class="leave-detail">Personal · Dec 12</div></div>
                        <button class="review" type="button" data-request="John Christian Lopez">Review</button>
                    </div>
                </div>
            </article>

            <article class="card departments-card">
                <div class="card-heading"><h2>Headcount by department</h2></div>
                <div class="departments">
                    <div class="dept"><span class="dept-name">CCS</span><div class="track"><div class="fill" style="width:100%"></div></div><strong class="dept-count">6</strong></div>
                    <div class="dept"><span class="dept-name">NURSING</span><div class="track"><div class="fill" style="width:100%"></div></div><strong class="dept-count">6</strong></div>
                    <div class="dept"><span class="dept-name">CUSTOMS</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                    <div class="dept"><span class="dept-name">TOURISM</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                    <div class="dept"><span class="dept-name">CTE</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                    <div class="dept"><span class="dept-name">CRIMINOLOGY</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                </div>
            </article>
        </section>
        </div>
    </main>
</div>

<div class="modal-backdrop" id="reviewModal" role="dialog" aria-modal="true" aria-labelledby="reviewModalTitle">
    <div class="modal">
        <div class="modal-header">
            <h2 id="reviewModalTitle">Review leave request</h2>
            <button class="close-modal" type="button" aria-label="Close modal">&times;</button>
        </div>
        <p id="reviewMessage" style="color:var(--muted);font-size:13px;line-height:1.6;margin:0 0 20px"></p>
        <div class="modal-actions" style="grid-column:auto;display:flex;justify-content:flex-end;gap:8px">
            <button class="secondary" id="viewDashboardLeaveReason" type="button">View reason</button>
            <button class="secondary" id="declineRequest" type="button">Decline</button>
            <button class="primary" id="approveRequest" type="button">Approve</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="leaveDetailModal" role="dialog" aria-modal="true" aria-labelledby="leaveDetailTitle">
    <div class="modal leave-detail-modal">
        <div class="modal-header">
            <h2 id="leaveDetailTitle">Leave request details</h2>
            <button class="close-modal" type="button" aria-label="Close leave request details">&times;</button>
        </div>
        <p class="leave-detail-employee" id="leaveDetailEmployee"></p>
        <div class="leave-detail-grid" id="leaveDetailFields"></div>
    </div>
</div>

<div class="modal-backdrop" id="payrollDetailModal" role="dialog" aria-modal="true" aria-labelledby="payrollDetailTitle">
    <div class="modal payroll-detail-modal">
        <div class="modal-header">
            <h2 id="payrollDetailTitle">Payroll record</h2>
            <button class="close-modal" type="button" aria-label="Close payroll record">&times;</button>
        </div>
        <p class="payroll-detail-employee" id="payrollDetailEmployee"></p>
        <div class="payroll-detail-grid" id="payrollDetailFields"></div>
    </div>
</div>

<div class="modal-backdrop" id="reportPreviewModal" role="dialog" aria-modal="true" aria-labelledby="reportPreviewTitle">
    <div class="modal report-preview-modal">
        <div class="modal-header">
            <div>
                <h2 id="reportPreviewTitle">Report preview</h2>
                <p class="report-preview-summary" id="reportPreviewSummary"></p>
            </div>
            <button class="close-modal" type="button" aria-label="Close report preview">&times;</button>
        </div>
        <div class="table-footer report-preview-footer">
            <span id="reportPreviewFooter"></span>
            <div class="pagination" id="reportPreviewPagination"></div>
        </div>
        <div class="table-scroll report-preview-table" id="reportPreviewTable"></div>
    </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>


</body>
</html>
