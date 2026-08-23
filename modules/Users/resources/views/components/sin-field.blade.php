@props(['masked', 'userId'])
<div>
    <label class="mb-1 block text-sm font-medium text-gray-700">SIN</label>

    @can('view-sensitive-employee-data')
        <div
            x-data="{
                revealed: false,
                value: @js($masked),
                async reveal() {
                    const response = await fetch('{{ route('users.reveal-sin', $userId) }}', {
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                    });
                    if (! response.ok) { return; }
                    const data = await response.json();
                    this.value = data.sin;
                    this.revealed = true;
                },
            }"
            class="flex items-center gap-3"
        >
            <span class="min-h-11 flex items-center rounded-lg border border-gray-300 px-3 py-2 font-mono text-base tabular-nums" x-text="value"></span>
            <button
                type="button"
                x-show="! revealed"
                @click="reveal"
                class="min-h-11 shrink-0 rounded-lg px-3 text-sm font-medium text-gray-600 hover:bg-gray-50"
            >
                Reveal
            </button>
        </div>
    @else
        {{-- No reveal control at all for a viewer lacking the ability —
             hide the action, don't disable it, per .claude/rules/blade-ui.md. --}}
        <span class="flex min-h-11 items-center rounded-lg border border-gray-300 px-3 py-2 font-mono text-base tabular-nums text-gray-500">{{ $masked }}</span>
    @endcan
</div>
