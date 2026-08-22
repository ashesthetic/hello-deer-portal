@props([])
<div
    x-data="{
        toasts: [],
        push(type, message) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type, message });
            setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 4000);
        },
    }"
    x-init="
        @if (session('success')) push('success', @js(session('success'))); @endif
        @if (session('error')) push('error', @js(session('error'))); @endif
        window.addEventListener('toast', (e) => push(e.detail.type ?? 'success', e.detail.message));
    "
    class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 md:inset-x-auto md:right-4 md:items-end"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition
            class="pointer-events-auto w-full max-w-sm rounded-lg px-4 py-3 text-sm font-medium text-white shadow-lg md:w-auto"
            :class="toast.type === 'error' ? 'bg-red-600' : 'bg-gray-900'"
            x-text="toast.message"
        ></div>
    </template>
</div>
