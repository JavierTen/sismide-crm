@php
    $notice = \App\Models\PurchaseProgram::missingBudgetsNotice(\App\Support\YearContext::effectiveYear());
@endphp

@if ($notice)
    <div role="status" style="display:flex;gap:.6rem;align-items:flex-start;border:1px solid rgb(var(--warning-400));background:rgba(var(--warning-400),0.12);border-radius:.6rem;padding:.7rem .9rem;font-size:.875rem;">
        <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width:1.25rem;height:1.25rem;flex:none;color:rgb(var(--warning-600));" />
        <span>{{ $notice }}</span>
    </div>
@endif
