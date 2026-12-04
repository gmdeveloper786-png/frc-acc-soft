@php
    $helpService = app(\App\Services\HelpCenterService::class);
    $quickSuggestions = $helpService->quickSuggestions($contextualHelp['slug'] ?? null);
@endphp
<div
    class="help-assistant d-print-none"
    data-help-assistant
    data-search-url="{{ route('help.search') }}"
    data-help-index-url="{{ route('help.index') }}"
>
    <div class="help-assistant-panel" data-help-panel hidden role="dialog" aria-label="FRC Local Help Assistant">
        <div class="help-assistant-header">
            <div>
                <strong>FRC Help Assistant</strong>
                <small>Verified portal guides (local &amp; offline)</small>
            </div>
            <button type="button" class="help-assistant-close" data-help-close aria-label="Close help assistant">&times;</button>
        </div>

        <div class="help-assistant-body">
            <div class="help-assistant-context">
                <span class="help-assistant-context-label">Current screen guide:</span>
                <a href="{{ route('help.show', $contextualHelp['slug']) }}">{{ $contextualHelp['title'] }} &rarr;</a>
            </div>

            <form class="help-assistant-form" data-help-form>
                <input
                    type="search"
                    class="form-control form-control-sm"
                    data-help-input
                    placeholder="Sawal poochein (maslan: bill reverse, 150000, salary)..."
                    aria-label="Ask portal help question"
                    autocomplete="off"
                >
                <button type="submit" class="btn btn-primary btn-sm">Ask</button>
            </form>

            <div class="help-assistant-suggestions" data-help-suggestions>
                <div class="help-assistant-section-label">Quick Questions</div>
                @foreach($quickSuggestions as $suggestion)
                    <button type="button" class="help-suggestion-chip" data-help-chip="{{ $suggestion }}">
                        {{ $suggestion }}
                    </button>
                @endforeach
            </div>

            <div class="help-assistant-results" data-help-results hidden></div>
        </div>

        <div class="help-assistant-footer">
            <a href="{{ route('help.index') }}">Open Full Help Center &rarr;</a>
        </div>
    </div>

    <button
        type="button"
        class="help-assistant-fab"
        data-help-toggle
        aria-expanded="false"
        aria-label="Open FRC Help Assistant"
    >
        <span class="help-assistant-fab-icon" aria-hidden="true">?</span>
        <span>Help Assistant</span>
    </button>
</div>
