<x-layouts.guest title="Masuk ke NutriCoach">
    <header class="flex flex-col items-center text-center mb-6 relative z-10">
        <div class="relative flex items-center justify-center mb-4">
            <div class="absolute inset-0 bg-primary-container/20 rounded-2xl blur-lg"></div>
            <x-nutricoach-logo class="relative w-16 h-16 rounded-2xl shadow-sm" />
        </div>
        <h1 class="font-headline-lg text-headline-lg text-on-surface dark:text-white tracking-tight">Masuk ke NutriCoach</h1>
        <p class="font-body-md text-body-md text-on-surface-variant dark:text-[#94a3b8] mt-1.5 max-w-xs">
            Lanjutkan progres nutrisi dan kebugaranmu bersama pelatih terpercaya.
        </p>
        <div class="inline-flex items-center gap-1.5 mt-3 px-3 py-1 bg-surface-container-low dark:bg-[#1e293b] rounded-full border border-outline-variant/30 dark:border-white/10">
            <span class="material-symbols-outlined material-symbols-filled text-primary dark:text-[#34d399] text-[16px]">shield_person</span>
            <span class="font-label-md text-label-md text-primary dark:text-[#34d399]">Portal Akses Klien &amp; Pelatih</span>
        </div>
    </header>

    <div class="w-full bg-surface-container-lowest dark:bg-[#1e293b] rounded-2xl p-6 card-elevation border border-outline-variant/40 dark:border-white/10 relative z-10">
        @if ($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-error-container/70 dark:bg-rose-950/60 border border-error/20 dark:border-rose-500/30 text-on-error-container dark:text-rose-200 font-body-sm text-body-sm flex items-start gap-2.5" role="alert">
                <span class="material-symbols-outlined text-error dark:text-rose-400 text-[18px] shrink-0 mt-0.5">error</span>
                <div>
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" class="flex flex-col gap-4" method="POST">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label class="font-label-lg text-label-lg text-on-surface dark:text-white flex items-center justify-between" for="email">
                    <span>Alamat Email</span>
                    <span class="font-label-sm text-label-sm text-outline dark:text-[#94a3b8] font-normal">Wajib diisi</span>
                </label>
                <div class="relative flex items-center group">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant dark:text-[#94a3b8] group-focus-within:text-primary dark:group-focus-within:text-[#34d399] text-[20px]">alternate_email</span>
                    <input
                        autocomplete="email"
                        autofocus
                        class="w-full h-12 pl-11 pr-4 bg-surface-container-low dark:bg-[#0f172a] text-on-surface dark:text-white font-body-lg text-body-lg rounded-xl border border-outline-variant/50 dark:border-white/10 focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:border-primary-container focus:outline-none focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="email"
                        name="email"
                        placeholder="budi@nutricoach.id"
                        required
                        type="email"
                        value="{{ old('email') }}"
                    >
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="font-label-lg text-label-lg text-on-surface dark:text-white" for="password">Kata Sandi</label>
                <div class="relative flex items-center group">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant dark:text-[#94a3b8] group-focus-within:text-primary dark:group-focus-within:text-[#34d399] text-[20px]">lock</span>
                    <input
                        autocomplete="current-password"
                        class="w-full h-12 pl-11 pr-12 bg-surface-container-low dark:bg-[#0f172a] text-on-surface dark:text-white font-body-lg text-body-lg rounded-xl border border-outline-variant/50 dark:border-white/10 focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:border-primary-container focus:outline-none focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        required
                        type="password"
                    >
                    <button
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute right-2.5 w-8 h-8 flex items-center justify-center text-outline dark:text-[#94a3b8] hover:text-on-surface dark:hover:text-white rounded-lg transition-colors cursor-pointer"
                        onclick="const p=document.getElementById('password');const i=document.getElementById('pwd-icon');if(p.type==='password'){p.type='text';i.textContent='visibility_off';}else{p.type='password';i.textContent='visibility';}"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-[20px]" id="pwd-icon">visibility</span>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input
                        @checked(old('remember', true))
                        class="w-4 h-4 rounded text-primary accent-primary cursor-pointer"
                        name="remember"
                        type="checkbox"
                        value="1"
                    >
                    <span class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] font-medium">Ingat Saya</span>
                </label>
            </div>

            <button
                class="w-full h-12 mt-1 bg-primary-container text-on-primary font-label-lg text-label-lg rounded-xl font-bold flex items-center justify-center gap-2 shadow-sm hover:bg-primary active:scale-[0.98] transition-all duration-200 cursor-pointer"
                type="submit"
            >
                <span>Masuk Sekarang</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </form>

        <!-- Demo Quick-Fill Helper (Atlet & Pelatih) -->
        <div class="mt-5 pt-4 border-t border-outline-variant/30 dark:border-white/10 space-y-2.5">
            <p class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] uppercase tracking-wider">
                Akun Demo Seeder (Klik untuk Isi Otomatis)
            </p>
            <div class="grid grid-cols-2 gap-2.5">
                <button
                    class="p-2.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container dark:hover:bg-[#151f38] border border-outline-variant/30 dark:border-white/10 text-left transition-colors cursor-pointer"
                    onclick="document.getElementById('email').value='budi@nutricoach.id';document.getElementById('password').value='password';"
                    type="button"
                >
                    <span class="font-label-sm text-label-sm text-primary dark:text-[#34d399] block">ATLET (MOBILE UI)</span>
                    <span class="font-body-sm text-body-sm text-on-surface dark:text-white font-semibold truncate block">Budi Santoso</span>
                </button>
                <button
                    class="p-2.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container dark:hover:bg-[#151f38] border border-outline-variant/30 dark:border-white/10 text-left transition-colors cursor-pointer"
                    onclick="document.getElementById('email').value='andi.coach@nutricoach.id';document.getElementById('password').value='password';"
                    type="button"
                >
                    <span class="font-label-sm text-label-sm text-secondary dark:text-[#6ee7b7] block">PELATIH (WEB)</span>
                    <span class="font-body-sm text-body-sm text-on-surface dark:text-white font-semibold truncate block">Coach Andi</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Registration Invitation & Referral Coach Hook -->
    <div class="flex flex-col items-center gap-4 mt-6 text-center relative z-10">
        <p class="font-body-md text-body-md text-on-surface-variant dark:text-[#94a3b8]">
            Belum memiliki akun?
            <a class="font-label-lg text-label-lg text-primary dark:text-[#34d399] font-bold hover:underline ml-1" href="{{ route('register') }}">
                Daftar Akun Baru
            </a>
        </p>

        <a
            class="group w-full bg-surface-container-lowest dark:bg-[#1e293b] hover:bg-surface-container-low dark:hover:bg-[#283548] border border-outline-variant/40 dark:border-white/10 rounded-xl p-3.5 flex items-center justify-between text-left transition-all duration-200 shadow-xs"
            href="{{ route('register', ['role' => 'client']) }}"
        >
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-secondary-container dark:bg-[#10b981]/20 flex items-center justify-center text-on-secondary-container dark:text-[#34d399] shrink-0">
                    <span class="material-symbols-outlined material-symbols-filled text-[18px]">sports_score</span>
                </div>
                <div class="flex flex-col">
                    <span class="font-label-sm text-label-sm text-secondary dark:text-[#34d399] font-bold uppercase tracking-wider">Undangan Pelatih</span>
                    <span class="font-body-sm text-body-sm text-on-surface dark:text-white font-medium">Punya kode referral pelatih?</span>
                </div>
            </div>
            <div class="flex items-center text-primary dark:text-[#34d399] group-hover:translate-x-0.5 transition-transform">
                <span class="font-label-md text-label-md font-bold mr-0.5">Hubungkan</span>
                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
            </div>
        </a>
    </div>
</x-layouts.guest>
