{{-- footer.blade.php
     Menutup pembungkus konten dan <div class="app-content"> yang dibuka di
     layouts/cbt_admin.blade.php, lalu menampilkan footer bar. --}}
                </div>{{-- /pembungkus konten --}}
            </div>{{-- /.app-content --}}

            <footer class="block mt-auto px-4 sm:px-6 lg:px-8 pt-4 pb-4 text-xs border-t border-slate-200/80 dark:border-slate-800 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md transition-colors" role="contentinfo">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2 flex-wrap text-xs">
                        <strong class="font-bold text-slate-800 dark:text-slate-100 font-heading tracking-tight">CBTAps</strong>
                        <span class="text-slate-300 dark:text-slate-700">·</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                            v{{ config('cbt.version') }}
                        </span>
                        <span class="text-slate-300 dark:text-slate-700">·</span>
                        <span class="text-slate-500 dark:text-slate-400">
                            by <a href="https://ikasmedia.com" target="_blank" rel="noopener"
                                  class="font-semibold text-primary-600 dark:text-primary-400 hover:underline">Ikasmedia</a>
                        </span>
                    </div>
                    <div class="hidden sm:flex items-center gap-2.5 text-xs text-slate-400 dark:text-slate-500">
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <i class="ri ri-cpu-line text-slate-400" aria-hidden="true"></i>
                            PHP <strong class="text-slate-600 dark:text-slate-300 font-mono">{{ PHP_VERSION }}</strong>
                        </span>
                        <span class="text-slate-300 dark:text-slate-700">·</span>
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            Laravel <strong class="text-slate-600 dark:text-slate-300 font-mono">{{ app()->version() }}</strong>
                        </span>
                    </div>
                </div>
            </footer>

        </main>{{-- /.app-main --}}
    </div>{{-- /.app-wrapper --}}
