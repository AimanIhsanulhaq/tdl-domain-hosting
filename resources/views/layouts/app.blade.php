<x-layouts::app.sidebar :title="$title ?? null">
    <div class="min-w-0 flex-1">
        {{ $slot }}
    </div>
</x-layouts::app.sidebar>
