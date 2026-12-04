@extends('layouts.app')
@section('title', 'Help Center')
@section('eyebrow', 'Portal Documentation')
@section('page-title', 'FRC Accounting Help Center')
@section('page-description', 'Har module ki step-by-step guide, roles & permissions rules, aur instant search (Roman Urdu & English).')
@section('content')
<div class="row g-4">
    <div class="col-lg-3">
        <div class="card sticky-top" style="top: 1rem;">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3">Modules</h2>
                @foreach($grouped as $categoryKey => $items)
                    <div class="mb-3">
                        <div class="small fw-semibold text-muted mb-1">{{ $categories[$categoryKey] ?? $categoryKey }}</div>
                        <ul class="list-unstyled mb-0">
                            @foreach($items as $item)
                                <li class="mb-1">
                                    <a href="{{ route('help.show', $item['slug']) }}" class="text-decoration-none small d-block py-1 px-2 rounded help-nav-link">
                                        {{ $item['title'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('help.index') }}" class="row g-2 align-items-center mb-3">
                    @if($selectedRole)
                        <input type="hidden" name="role" value="{{ $selectedRole }}">
                    @endif
                    <div class="col">
                        <input
                            type="search"
                            name="q"
                            value="{{ $query }}"
                            class="form-control form-control-lg"
                            placeholder="Search karein (maslan: bill reverse, 150000 limit, salary payment, bank rec, zakat, close year)..."
                            aria-label="Search Help Center"
                        >
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary btn-lg">Search</button>
                        @if($query !== '')
                            <a href="{{ route('help.index', $selectedRole ? ['role' => $selectedRole] : []) }}" class="btn btn-outline-secondary btn-lg">Clear</a>
                        @endif
                    </div>
                </form>

                <div class="help-role-bar" aria-label="Filter guides by role">
                    <span class="help-role-bar-label">Role-wise View:</span>
                    <a href="{{ route('help.index', $makerCheckerOnly ? ['maker_checker' => 1] : []) }}" class="help-role-pill {{ $selectedRole === null ? 'active' : '' }}">
                        All Roles
                    </a>
                    @foreach(array_keys($roleProfiles) as $roleName)
                        <a
                            href="{{ route('help.index', array_filter(['role' => $roleName, 'maker_checker' => $makerCheckerOnly ? 1 : null])) }}"
                            class="help-role-pill {{ $selectedRole === $roleName ? 'active' : '' }}"
                        >
                            {{ $roleName }}@if($userPrimaryRole === $roleName) <span class="help-role-you">You</span>@endif
                        </a>
                    @endforeach
                    <a
                        href="{{ route('help.index', array_filter(['role' => $selectedRole, 'maker_checker' => $makerCheckerOnly ? null : 1])) }}"
                        class="help-role-pill help-mc-filter {{ $makerCheckerOnly ? 'active' : '' }}"
                    >
                        Maker-Checker Modules Only
                    </a>
                </div>
            </div>
        </div>

        @if($selectedRoleProfile)
            <div class="card help-role-summary-card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                        <div>
                            <span class="help-related-badge">Role Guide</span>
                            <h2 class="h5 mb-1">{{ $selectedRole }}</h2>
                        </div>
                        <a href="{{ route('help.index') }}" class="btn btn-sm btn-outline-secondary">Show All Guides</a>
                    </div>
                    <p class="small text-muted mb-3">{{ $selectedRoleProfile['summary'] }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="help-role-box allow">
                                <strong>Allowed Actions</strong>
                                <p class="small mb-0 mt-1">{{ $selectedRoleProfile['can_do'] }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="help-role-box deny">
                                <strong>Restrictions / Not Allowed</strong>
                                <p class="small mb-0 mt-1">{{ $selectedRoleProfile['cannot_do'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($query !== '')
            <div class="mb-4">
                <h2 class="h5 mb-3">Search Results for "{{ $query }}" ({{ count($results) }})</h2>
                @forelse($results as $item)
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <span class="badge text-bg-light border mb-1">{{ $item['category'] }}</span>
                                    <h3 class="h6 mb-1">
                                        <a href="{{ $item['help_url'] }}" class="text-decoration-none">{{ $item['title'] }}</a>
                                    </h3>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="{{ $item['help_url'] }}" class="btn btn-sm btn-outline-primary">Read Guide</a>
                                    @if($item['open_url'])
                                        <a href="{{ $item['open_url'] }}" class="btn btn-sm btn-primary">Open Screen</a>
                                    @endif
                                </div>
                            </div>
                            @if($item['matched_question'])
                                <div class="small fw-semibold text-dark mt-2">Q: {{ $item['matched_question'] }}</div>
                            @endif
                            <p class="small text-muted mb-0 mt-1">{{ $item['answer'] }}</p>
                        </div>
                    </div>
                @empty
                    <div class="alert alert-info mb-0">
                        "{{ $query }}" ke liye koi exact match nahi mila. Short keyword try karein (maslan <strong>journal</strong>, <strong>bill</strong>, <strong>payroll</strong>, <strong>cash flow</strong>, <strong>audit</strong>).
                    </div>
                @endforelse
            </div>
        @endif

        @foreach($grouped as $categoryKey => $items)
            <div class="mb-4">
                <h2 class="h5 mb-3">{{ $categories[$categoryKey] ?? $categoryKey }}</h2>
                <div class="row g-3">
                    @foreach($items as $item)
                        @php($openUrl = $helpService->permittedPrimaryUrl($item, auth()->user()))
                        @php($mcMode = $item['workflow']['maker_checker'] ?? 'none')
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h3 class="h6 mb-0">
                                            <a href="{{ route('help.show', $item['slug']) }}" class="text-decoration-none">{{ $item['title'] }}</a>
                                        </h3>
                                        @if($mcMode === 'strict')
                                            <span class="help-wf-pill is-strict">Maker-Checker</span>
                                        @elseif($mcMode === 'partial')
                                            <span class="help-wf-pill is-partial">Partial M-C</span>
                                        @endif
                                    </div>
                                    <p class="small text-muted mb-3 mt-1">{{ $item['summary'] }}</p>
                                    <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
                                        <a href="{{ route('help.show', $item['slug']) }}" class="btn btn-sm btn-outline-primary">Read Guide</a>
                                        @if($openUrl)
                                            <a href="{{ $openUrl }}" class="btn btn-sm btn-link text-decoration-none p-0">Open Screen &rarr;</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
