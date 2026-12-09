{{-- Unified Toast & Fallback Dialog System (Tailwind + Alpine.js, zero native alert/confirm) --}}
<div x-data="{
        toasts: [],
        addToast(detail) {
            const id = Date.now() + '-' + Math.random().toString(36).slice(2, 7);
            const type = ['success', 'error', 'warning', 'info'].includes(detail.type) ? detail.type : 'info';
            const duration = detail.duration ?? (type === 'error' ? 5000 : 3500);
            this.toasts.push({ id, type, title: detail.title || '', message: detail.message || '' });
            if (duration > 0) {
                setTimeout(() => this.removeToast(id), duration);
            }
        },
        removeToast(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        }
     }"
     @toast.window="addToast($event.detail || {})"
     class="pointer-events-none fixed bottom-4 right-4 z-[99999] flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-2.5"
     aria-live="polite"
     aria-atomic="true">
    <template x-for="t in toasts" :key="t.id">
        <div role="status"
             class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white/95 p-3.5 text-slate-800 shadow-lg backdrop-blur-md transition-all dark:bg-slate-800/95 dark:text-slate-100"
             :class="{
                'border-emerald-200 dark:border-emerald-800/70': t.type === 'success',
                'border-rose-200 dark:border-rose-800/70': t.type === 'error',
                'border-amber-200 dark:border-amber-800/70': t.type === 'warning',
                'border-sky-200 dark:border-sky-800/70': t.type === 'info'
             }"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-2 scale-95">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm"
                  :class="{
                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400': t.type === 'success',
                    'bg-rose-500/15 text-rose-600 dark:text-rose-400': t.type === 'error',
                    'bg-amber-500/20 text-amber-600 dark:text-amber-400': t.type === 'warning',
                    'bg-sky-500/15 text-sky-600 dark:text-sky-400': t.type === 'info'
                  }">
                <i class="ri" :class="{
                    'ri-checkbox-circle-fill': t.type === 'success',
                    'ri-close-circle-fill': t.type === 'error',
                    'ri-error-warning-fill': t.type === 'warning',
                    'ri-information-fill': t.type === 'info'
                }" aria-hidden="true"></i>
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p x-show="t.title" x-text="t.title" class="mb-0.5 text-xs font-bold text-slate-900 dark:text-white"></p>
                <p x-text="t.message" class="text-xs font-medium leading-relaxed text-slate-600 dark:text-slate-300"></p>
            </div>
            <button type="button"
                    @click="removeToast(t.id)"
                    aria-label="Tutup notifikasi"
                    class="inline-flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-700 dark:hover:text-slate-200">
                <i class="ri ri-close-line text-[0.7rem]" aria-hidden="true"></i>
            </button>
        </div>
    </template>
</div>

{{-- Fallback Alpine Dialog (hanya aktif jika SweetAlert2 belum termuat) --}}
<div x-data="{
        open: false,
        mode: 'alert',
        title: 'Informasi',
        message: '',
        icon: 'info',
        okText: 'OK',
        cancelText: 'Batal',
        inputType: 'text',
        inputValue: '',
        inputPlaceholder: '',
        _resolve: null,
        show(detail) {
            this.mode = detail.mode || 'alert';
            this.title = detail.title || (this.mode === 'confirm' ? 'Konfirmasi' : (this.mode === 'prompt' ? 'Input' : 'Informasi'));
            this.message = detail.message || '';
            this.icon = detail.icon || (this.mode === 'confirm' ? 'warning' : (this.mode === 'prompt' ? 'question' : 'info'));
            this.okText = detail.okText || (this.mode === 'confirm' ? 'Ya, lanjutkan' : 'OK');
            this.cancelText = detail.cancelText || 'Batal';
            this.inputType = detail.inputType || 'text';
            this.inputValue = detail.defaultValue ?? '';
            this.inputPlaceholder = detail.placeholder || '';
            this._resolve = detail.resolve || null;
            this.open = true;
        },
        close(result) {
            this.open = false;
            if (typeof this._resolve === 'function') {
                const value = this.mode === 'prompt' ? (result ? this.inputValue : null) : result;
                this._resolve(value);
                this._resolve = null;
            }
        }
     }"
     @cbt-dialog.window="show($event.detail || {})"
     @keydown.escape.window="if (open) close(false)"
     x-focus-trap
     x-show="open"
     x-cloak
     x-transition.opacity.duration.150ms
     class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
     role="dialog"
     aria-modal="true">
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-2xl dark:border-slate-700 dark:bg-slate-800">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full text-xl"
             :class="{
                'bg-emerald-500/15 text-emerald-600': icon === 'success',
                'bg-rose-500/15 text-rose-600': icon === 'error',
                'bg-amber-500/20 text-amber-600': icon === 'warning',
                'bg-sky-500/15 text-sky-600': icon === 'info' || icon === 'question'
             }">
            <i class="ri" :class="{
                'ri-checkbox-circle-fill': icon === 'success',
                'ri-close-circle-fill': icon === 'error',
                'ri-error-warning-fill': icon === 'warning',
                'ri-question-fill': icon === 'question',
                'ri-information-fill': icon === 'info'
            }" aria-hidden="true"></i>
        </div>
        <h3 x-text="title" class="text-base font-bold text-slate-900 dark:text-white"></h3>
        <p x-text="message" class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300"></p>
        <div x-show="mode === 'prompt'" class="mt-4 text-left">
            <input :type="inputType" x-model="inputValue" :placeholder="inputPlaceholder"
                   @keydown.enter.prevent="close(true)"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-xs focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
        </div>
        <div class="mt-5 flex items-center justify-center gap-2.5">
            <button x-show="mode === 'confirm' || mode === 'prompt'" type="button" @click="close(false)" x-text="cancelText"
                    class="cursor-pointer rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200 dark:hover:bg-slate-600"></button>
            <button type="button" @click="close(true)" x-text="okText"
                    class="cursor-pointer rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700"></button>
        </div>
    </div>
</div>

<script>
(function () {
    window.cbtToast = function (type, message, title) {
        window.dispatchEvent(new CustomEvent('toast', {
            detail: { type: type || 'info', message: message || '', title: title || '' }
        }));
    };

    window.cbtAlert = function (message, opts) {
        opts = opts || {};
        if (window.Swal) {
            return Swal.fire({
                title             : opts.title || 'Informasi',
                text              : message,
                icon              : opts.icon || 'info',
                confirmButtonText : opts.okText || 'OK',
                confirmButtonColor: '#0b5fef'
            }).then(function () { return true; });
        }
        return new Promise(function (resolve) {
            window.dispatchEvent(new CustomEvent('cbt-dialog', {
                detail: {
                    mode   : 'alert',
                    title  : opts.title || 'Informasi',
                    message: message,
                    icon   : opts.icon || 'info',
                    okText : opts.okText || 'OK',
                    resolve: resolve
                }
            }));
        });
    };

    window.cbtConfirm = function (message, opts) {
        opts = opts || {};
        if (window.Swal) {
            return Swal.fire({
                title             : opts.title || 'Konfirmasi',
                text              : message,
                icon              : opts.icon || 'warning',
                showCancelButton  : true,
                confirmButtonText : opts.okText || 'Ya, lanjutkan',
                cancelButtonText  : opts.cancelText || 'Batal',
                confirmButtonColor: '#0b5fef',
                cancelButtonColor : '#64748b',
                reverseButtons    : true,
                focusCancel       : true
            }).then(function (r) { return !!r.isConfirmed; });
        }
        return new Promise(function (resolve) {
            window.dispatchEvent(new CustomEvent('cbt-dialog', {
                detail: {
                    mode      : 'confirm',
                    title     : opts.title || 'Konfirmasi',
                    message   : message,
                    icon      : opts.icon || 'warning',
                    okText    : opts.okText || 'Ya, lanjutkan',
                    cancelText: opts.cancelText || 'Batal',
                    resolve   : resolve
                }
            }));
        });
    };

    window.cbtPrompt = function (message, opts) {
        opts = opts || {};
        if (window.Swal) {
            return Swal.fire({
                title             : opts.title || 'Input',
                text              : message,
                input             : opts.inputType || 'text',
                inputValue        : opts.defaultValue ?? '',
                inputPlaceholder  : opts.placeholder || '',
                icon              : opts.icon || 'question',
                showCancelButton  : true,
                confirmButtonText : opts.okText || 'Simpan',
                cancelButtonText  : opts.cancelText || 'Batal',
                confirmButtonColor: '#0b5fef',
                cancelButtonColor : '#64748b',
                reverseButtons    : true
            }).then(function (r) { return r.isConfirmed ? r.value : null; });
        }
        return new Promise(function (resolve) {
            window.dispatchEvent(new CustomEvent('cbt-dialog', {
                detail: {
                    mode        : 'prompt',
                    title       : opts.title || 'Input',
                    message     : message,
                    icon        : opts.icon || 'question',
                    okText      : opts.okText || 'Simpan',
                    cancelText  : opts.cancelText || 'Batal',
                    inputType   : opts.inputType || 'text',
                    defaultValue: opts.defaultValue ?? '',
                    placeholder : opts.placeholder || '',
                    resolve     : resolve
                }
            }));
        });
    };
})();
</script>
