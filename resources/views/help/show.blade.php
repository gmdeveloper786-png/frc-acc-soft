@extends('layouts.app')
@section('title', $article['title'].' — Help Center')
@section('eyebrow', $categories[$article['category']] ?? 'Help Center')
@section('page-title', $article['title'])
@section('page-description', $article['summary'])
@section('page-actions')
    <a href="{{ route('help.index') }}" class="btn btn-outline-secondary btn-sm">&larr; All Guides</a>
    @if($openUrl)
        <a href="{{ $openUrl }}" class="btn btn-primary btn-sm">Open Screen</a>
    @endif
@endsection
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
                                    <a
                                        href="{{ route('help.show', $item['slug']) }}"
                                        class="text-decoration-none small d-block py-1 px-2 rounded help-nav-link {{ $item['slug'] === $article['slug'] ? 'active fw-semibold bg-light text-primary' : '' }}"
                                    >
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
        @if(!empty($article['screens']))
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Screens &amp; Sidebar Tabs Covered</h2>
                    <div class="row g-3">
                        @foreach($article['screens'] as $screen)
                            @php
                                $screenPerm = $screen['permission'] ?? null;
                                $canOpenScreen = !empty($screen['route']) && (empty($screenPerm) || auth()->user()->can($screenPerm));
                            @endphp
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <strong class="small">{{ $screen['name'] }}</strong>
                                        @if($canOpenScreen)
                                            <a href="{{ route($screen['route'], $screen['route_params'] ?? []) }}" class="btn btn-sm btn-link p-0 text-decoration-none">Open &rarr;</a>
                                        @endif
                                    </div>
                                    <p class="small text-muted mb-0">{{ $screen['description'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if(!empty($article['workflow']))
            @php($wf = $article['workflow'])
            @php($mcMode = $wf['maker_checker'] ?? 'none')
            <div class="card help-workflow-card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h2 class="h5 mb-0">Workflow &amp; Maker-Checker Lifecycle</h2>
                        <span class="help-wf-pill {{ $mcMode === 'strict' ? 'is-strict' : ($mcMode === 'partial' ? 'is-partial' : 'is-direct') }}">
                            {{ $wf['badge'] ?? 'Workflow' }}
                        </span>
                    </div>

                    @if(!empty($wf['stages']))
                        <div class="help-wf-flow mb-3" role="list" aria-label="Workflow stages">
                            @foreach($wf['stages'] as $stage)
                                <div class="help-wf-stage" role="listitem">
                                    <span class="help-wf-step-num">{{ $loop->iteration }}</span>
                                    <div>
                                        <strong>{{ $stage['label'] }}</strong>
                                        <small>{{ $stage['actor'] }}</small>
                                    </div>
                                </div>
                                @if(!$loop->last)
                                    <span class="help-wf-arrow" aria-hidden="true">&rarr;</span>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    <div class="row g-2 mb-2 small">
                        <div class="col-md-6">
                            <div class="help-wf-actor-box">
                                <span class="text-muted">Maker (Create / Submit):</span>
                                <strong>{{ $wf['maker'] ?? '—' }}</strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="help-wf-actor-box">
                                <span class="text-muted">Checker (Approve / Review):</span>
                                <strong>{{ $wf['checker'] ?? '—' }}</strong>
                            </div>
                        </div>
                    </div>

                    @if(!empty($wf['note']))
                        <p class="small text-muted mb-0 mt-2">{{ $wf['note'] }}</p>
                    @endif
                </div>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <span class="small text-muted fw-semibold">Relevant Roles:</span>
                    @foreach($article['roles'] ?? [] as $roleName)
                        <span class="badge text-bg-light border">{{ $roleName }}</span>
                    @endforeach
                </div>

                <h2 class="h5 mb-3">Step-by-Step Guide</h2>
                <ol class="mb-0">
                    @foreach($article['steps'] ?? [] as $step)
                        <li class="mb-2">{{ $step }}</li>
                    @endforeach
                </ol>
            </div>
        </div>

        @if(!empty($article['rules']))
            <div class="card border-warning-subtle mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Important Accounting &amp; Security Rules</h2>
                    <ul class="mb-0">
                        @foreach($article['rules'] as $rule)
                            <li class="mb-2">{{ $rule }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if(!empty($article['faqs']))
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Frequently Asked Questions (FAQs)</h2>
                    @foreach($article['faqs'] as $faq)
                        <div class="mb-3 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="fw-semibold mb-1">Q: {{ $faq['q'] }}</div>
                            <div class="text-muted small">{{ $faq['a'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!empty($relatedModules))
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2 mb-3">
                        <h2 class="h5 mb-0">Connected Modules &amp; Workflow Links</h2>
                        <span class="small text-muted">Yeh module doosre kin modules se link hota hai</span>
                    </div>
                    <div class="row g-3">
                        @foreach($relatedModules as $related)
                            <div class="col-md-6">
                                <a href="{{ route('help.show', $related['slug']) }}" class="help-related-card">
                                    <div class="help-related-top">
                                        <span class="help-related-badge">{{ $related['category'] }}</span>
                                        <span class="help-related-arrow" aria-hidden="true">&rarr;</span>
                                    </div>
                                    <div class="help-related-title">{{ $related['title'] }}</div>
                                    <p class="help-related-desc mb-0">{{ $related['relation'] }}</p>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
