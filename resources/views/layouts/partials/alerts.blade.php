@if (session('status'))
    <div
        role="status"
        class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 border-l-4 border-l-emerald-600 bg-white px-4 py-3.5 text-xs font-medium text-[var(--ink)] shadow-2xs sm:text-sm"
    >
        <svg aria-hidden="true" class="mt-0.5 h-4.5 w-4.5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
        </svg>
        <span class="min-w-0 flex-1">{{ session('status') }}</span>
    </div>
@endif

@if ($errors->any())
    <div
        role="alert"
        class="mb-5 rounded-xl border border-rose-200 border-l-4 border-l-rose-600 bg-white px-4 py-3.5 text-xs text-rose-800 shadow-2xs sm:text-sm"
    >
        <div class="flex items-start gap-2.5">
            <svg aria-hidden="true" class="mt-0.5 h-4.5 w-4.5 shrink-0 text-rose-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <div class="min-w-0 flex-1">
                <p class="font-bold text-rose-900">Terdapat kendala pada permintaan Anda:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
