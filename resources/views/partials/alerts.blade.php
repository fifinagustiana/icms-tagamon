@if(session('success'))
    <div class="mb-5 flex items-center gap-3 rounded-2xl border-2 border-[#10B981] bg-[#ECFDF5] px-4 py-3.5 text-sm font-bold text-[#065F46] shadow-[3px_3px_0px_#0F172A]">
        <div class="w-8 h-8 rounded-xl bg-[#D1FAE5] border border-[#6EE7B7] flex items-center justify-center shrink-0 text-[#10B981]">
            @include('partials.icon', ['name'=>'truck','class'=>'w-4 h-4'])
        </div>
        <div>
            <span class="block text-xs font-bold text-[#059669] uppercase tracking-wider">Sukses!</span>
            <span>{{ session('success') }}</span>
        </div>
    </div>
@endif

@if(session('error'))
    <div class="mb-5 flex items-center gap-3 rounded-2xl border-2 border-[#EF4444] bg-[#FEF2F2] px-4 py-3.5 text-sm font-bold text-[#991B1B] shadow-[3px_3px_0px_#0F172A]">
        <div class="w-8 h-8 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] flex items-center justify-center shrink-0 text-[#EF4444]">
            @include('partials.icon', ['name'=>'alert-triangle','class'=>'w-4 h-4'])
        </div>
        <div>
            <span class="block text-xs font-bold text-[#DC2626] uppercase tracking-wider">Perhatian!</span>
            <span>{{ session('error') }}</span>
        </div>
    </div>
@endif

@if($errors->any())
    <div class="mb-5 rounded-2xl border-2 border-[#EF4444] bg-[#FEF2F2] p-4 text-sm font-semibold text-[#991B1B] shadow-[3px_3px_0px_#0F172A]">
        <p class="font-display font-bold text-base mb-2 flex items-center gap-2 text-[#991B1B]">
            @include('partials.icon', ['name'=>'cone','class'=>'w-5 h-5 text-[#EF4444]'])
            Ups, ada kendala pada input data:
        </p>
        <ul class="list-disc list-inside space-y-1 pl-1 text-xs font-bold">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
