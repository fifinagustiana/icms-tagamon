@php
    $visibleTabs = collect($tabs ?? [])->filter(fn ($t) => $t['visible'] ?? true);
@endphp
@if($visibleTabs->count() > 1)
    <div class="flex flex-wrap gap-2 mb-5 pb-3 border-b border-[#E2E8F0]">
        @foreach($visibleTabs as $tab)
            <a href="{{ $tab['url'] }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ !empty($tab['active']) ? 'bg-[#0F172A] text-white border-[#0F172A] shadow-sm' : 'bg-white text-[#475569] border-[#E2E8F0] hover:bg-slate-50 hover:text-[#0F172A]' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
@endif
