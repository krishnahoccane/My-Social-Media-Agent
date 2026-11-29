@php
$initialMessage = session('toast') ?? session('success') ?? session('error') ?? session('warning') ?? ($errors->any() ? $errors->first() : null);
$initialTone = (session('error') || $errors->any() || session('toast_tone') === 'danger') ? 'danger' : 'success';
@endphp

<div
    x-data="{
        toasts: [],
        init() {
            const initial = @js($initialMessage);
            const tone = @js($initialTone);
            if (initial) {
                this.push(initial, tone);
            }
        },
        push(message, tone = 'success') {
            if (!message) return;
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, tone });
            setTimeout(() => {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }, 3200);
        }
    }"
    x-on:toast.window="push($event.detail?.message ?? (Array.isArray($event.detail) ? $event.detail[0]?.message : ''), $event.detail?.type ?? $event.detail?.tone ?? (Array.isArray($event.detail) ? $event.detail[0]?.type : 'success'))"
    class="pointer-events-none fixed bottom-6 left-1/2 z-70 flex -translate-x-1/2 flex-col items-center gap-2 px-4"
>
    <template x-for="t in toasts" :key="t.id">
        <div
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="glass pointer-events-auto flex items-center gap-2.5 rounded-full px-4 py-2 text-sm text-white shadow-2xl shadow-black/60"
        >
            <span
                class="flex size-5 items-center justify-center rounded-full"
                :class="t.tone === 'danger' ? 'bg-coral-500/20 text-coral-400' : 'bg-mint-500/20 text-mint-400'"
            >
                <template x-if="t.tone === 'danger'">
                    <x-icon name="x" class="size-3.5" />
                </template>
                <template x-if="t.tone !== 'danger'">
                    <x-icon name="check" class="size-3.5" />
                </template>
            </span>
            <span x-text="t.message"></span>
        </div>
    </template>
</div>
