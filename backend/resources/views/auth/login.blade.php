<x-layouts.guest title="Masuk Pelatih">
    <header class="flex flex-col items-center text-center mb-6 relative z-10">
        <div class="relative flex items-center justify-center mb-4">
            <div class="absolute inset-0 bg-primary-container/20 rounded-2xl blur-lg"></div>
            <x-nutricoach-logo class="relative w-16 h-16 rounded-2xl shadow-sm" />
        </div>
        <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Masuk ke NutriCoach</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-1.5 max-w-xs">
            Pantau kepatuhan nutrisi dan analitik performa atlet binaan Anda secara presisi.
        </p>
        <div class="inline-flex items-center gap-1.5 mt-3 px-3 py-1 bg-surface-container-low rounded-full border border-outline-variant/30">
            <span class="material-symbols-outlined material-symbols-filled text-primary text-[16px]">shield_person</span>
            <span class="font-label-md text-label-md text-primary">Dasbor Web Pelatih (Coach)</span>
        </div>
    </header>

    <div class="w-full bg-surface-container-lowest rounded-2xl p-6 sm:p-7 card-elevation border border-outline-variant/40 relative z-10">
        @if ($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-error-container/70 border border-error/20 text-on-error-container font-body-sm text-body-sm flex items-start gap-2.5" role="alert">
                <span class="material-symbols-outlined text-error text-[18px] shrink-0 mt-0.5">error</span>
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
                <label class="font-label-lg text-label-lg text-on-surface flex items-center justify-between" for="email">
                    <span>Email Pelatih</span>
                    <span class="font-label-sm text-label-sm text-outline font-normal">Wajib diisi</span>
                </label>
                <div class="relative flex items-center group">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant group-focus-within:text-primary text-[20px]">mail</span>
                    <input
                        autocomplete="email"
                        autofocus
                        class="w-full h-12 pl-11 pr-4 bg-surface-container-low text-on-surface font-body-lg text-body-lg rounded-xl border border-outline-variant/50 focus:bg-surface-container-lowest focus:border-primary-container focus:outline-none focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="email"
                        name="email"
                        placeholder="andi.coach@nutricoach.id"
                        required
                        type="email"
                        value="{{ old('email') }}"
                    >
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="font-label-lg text-label-lg text-on-surface" for="password">Kata Sandi</label>
                <div class="relative flex items-center group">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant group-focus-within:text-primary text-[20px]">lock</span>
                    <input
                        autocomplete="current-password"
                        class="w-full h-12 pl-11 pr-12 bg-surface-container-low text-on-surface font-body-lg text-body-lg rounded-xl border border-outline-variant/50 focus:bg-surface-container-lowest focus:border-primary-container focus:outline-none focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        required
                        type="password"
                    >
                    <button
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute right-2.5 w-8 h-8 flex items-center justify-center text-outline hover:text-on-surface rounded-lg transition-colors"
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
                    <span class="font-body-sm text-body-sm text-on-surface-variant font-medium">Ingat sesi saya</span>
                </label>
            </div>

            <button
                class="w-full h-12 mt-1 bg-primary-container text-on-primary font-label-lg text-label-lg rounded-xl font-bold flex items-center justify-center gap-2 shadow-sm hover:bg-primary active:scale-[0.98] transition-all duration-200 cursor-pointer"
                type="submit"
            >
                <span>Masuk ke Dasbor</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </form>

        <!-- Demo Quick-Fill Helper -->
        <div class="mt-5 pt-4 border-t border-outline-variant/30 flex items-center justify-between gap-2">
            <div class="text-left">
                <p class="font-label-sm text-label-sm text-secondary uppercase">Akun Contoh Seeder</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant">andi.coach@nutricoach.id</p>
            </div>
            <button
                class="px-3 py-1.5 rounded-lg bg-surface-container-low hover:bg-surface-container text-primary font-label-md text-label-md transition-colors cursor-pointer"
                onclick="document.getElementById('email').value='andi.coach@nutricoach.id';document.getElementById('password').value='password';"
                type="button"
            >
                Isi Otomatis
            </button>
        </div>
    </div>

    <div class="text-center mt-6">
        <p class="font-body-md text-body-md text-on-surface-variant">
            Belum memiliki akun pelatih?
            <a class="font-label-lg text-label-lg text-primary font-bold hover:underline ml-1" href="{{ route('register') }}">
                Daftar Akun Pelatih
            </a>
        </p>
    </div>
</x-layouts.guest>
