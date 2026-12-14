<div
    x-data="{
        now: new Date(),
        init() {
            this.timer = setInterval(() => { this.now = new Date(); }, 1000);
        },
        destroy() {
            clearInterval(this.timer);
        },
        time() {
            return this.now.toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit', second: '2-digit',
                hour12: false, timeZone: 'Asia/Jakarta',
            });
        },
        date() {
            return this.now.toLocaleDateString('id-ID', {
                weekday: 'short', day: 'numeric', month: 'short', year: 'numeric',
                timeZone: 'Asia/Jakarta',
            });
        },
    }"
    class="hidden items-center gap-3 rounded-xl border border-gray-200 bg-white/80 px-3 py-1.5 text-xs text-gray-600 shadow-sm backdrop-blur dark:border-white/10 dark:bg-white/5 dark:text-gray-300 md:flex"
>
    <span class="relative flex h-2 w-2">
        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-70"></span>
        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
    </span>
    <span class="font-mono text-sm font-semibold tabular-nums text-primary-600 dark:text-primary-400" x-text="time()"></span>
    <span class="h-4 w-px bg-gray-200 dark:bg-white/10"></span>
    <span class="text-gray-500 dark:text-gray-400" x-text="date()"></span>
    <span class="rounded-md bg-primary-500/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">WIB</span>
</div>
