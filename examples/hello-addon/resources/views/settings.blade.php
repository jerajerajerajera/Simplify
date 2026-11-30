{{-- No <form>: in Simplify settings this sits inside Simplify's own form. Save comes from the title bar. --}}
<div data-simplify-unsaved="data" data-simplify-save="save">
    {{ $this->form }}

    @if ($problem)
        <p>
            Could not save the text.
            {{-- Explain's button goes here when Explain is installed; without it this renders nothing. --}}
            {{ \Filament\Support\Facades\FilamentView::renderHook('simplify::problem.actions', scopes: ['simplify-problem', 'simplify-problem:'.$problem]) }}
        </p>
    @endif
</div>
