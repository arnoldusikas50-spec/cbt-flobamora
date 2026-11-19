{{-- footer.blade.php
     Menutup <div class="container-fluid"> dan <div class="app-content"> yang
     dibuka di layouts/cbt_admin.blade.php, lalu menampilkan footer bar. --}}
                </div>{{-- /.container-fluid --}}
            </div>{{-- /.app-content --}}

            <footer class="app-footer" role="contentinfo">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-1">
                    <span>
                        <strong class="text-slate-700">CBT Portal</strong>
                        <span class="text-slate-400 mx-1">·</span>
                        v{{ config('cbt.version') }}
                        <span class="text-slate-400 mx-1">·</span>
                        by <a href="https://ikasmedia.com" target="_blank" rel="noopener"
                              class="font-semibold" style="color:var(--ynex-primary-light);text-decoration:none;">Ikasmedia</a>
                    </span>
                    <span class="hidden sm:inline text-slate-400" style="font-size:.72rem;">
                        PHP&nbsp;<strong class="text-slate-600">{{ PHP_VERSION }}</strong>
                        <span class="mx-1">·</span>
                        Laravel&nbsp;<strong class="text-slate-600">{{ app()->version() }}</strong>
                    </span>
                </div>
            </footer>

        </main>{{-- /.app-main --}}
    </div>{{-- /.app-wrapper --}}
