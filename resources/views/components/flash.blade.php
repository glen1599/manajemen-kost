@if (session('status'))
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-primary-line bg-primary-soft px-4 py-3 text-sm text-primary">
        <x-lucide-circle-check class="mt-0.5 size-5 shrink-0" />
        <p>{{ session('status') }}</p>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger">
        <x-lucide-circle-alert class="mt-0.5 size-5 shrink-0" />
        <p>{{ session('error') }}</p>
    </div>
@endif
