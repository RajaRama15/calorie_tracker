<x-layouts.guest title="Daftar Akun Pelatih">
    <header class="flex flex-col items-center text-center mb-6 relative z-10">
        <x-nutricoach-logo class="w-14 h-14 rounded-2xl shadow-sm mb-3" />
        <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Daftar Akun Pelatih</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-1 max-w-sm">
            Mulai kelola program nutrisi dan pantau grafik deret waktu atlet binaan Anda.
        </p>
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

        <form action="{{ route('register.store') }}" class="flex flex-col gap-4" method="POST">
            @csrf

            <div class="space-y-1.5">
                <label class="block font-label-lg text-label-lg text-on-surface" for="name">Nama Lengkap</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">person</span>
                    <input
                        class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="name"
                        name="name"
                        placeholder="Andi Pratama"
                        required
                        type="text"
                        value="{{ old('name') }}"
                    >
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block font-label-lg text-label-lg text-on-surface" for="email">Email</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">mail</span>
                    <input
                        class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="email"
                        name="email"
                        placeholder="andi.coach@email.com"
                        required
                        type="email"
                        value="{{ old('email') }}"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface" for="password">Kata Sandi</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">lock</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                            id="password"
                            name="password"
                            placeholder="Min. 8 karakter"
                            required
                            type="password"
                        >
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface" for="password_confirmation">Konfirmasi Sandi</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">lock_reset</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Ulangi sandi"
                            required
                            type="password"
                        >
                    </div>
                </div>
            </div>

            <div class="pt-2 border-t border-outline-variant/40 flex flex-col gap-4">
                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface" for="certification">Sertifikasi / Kredensial (Opsional)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">workspace_premium</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                            id="certification"
                            name="certification"
                            placeholder="Contoh: CSCS • Sports Nutritionist"
                            type="text"
                            value="{{ old('certification') }}"
                        >
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface" for="gym_name">Nama Gym / Komunitas (Opsional)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">fitness_center</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                            id="gym_name"
                            name="gym_name"
                            placeholder="Contoh: Pro Gym Menteng"
                            type="text"
                            value="{{ old('gym_name') }}"
                        >
                    </div>
                    <p class="font-body-sm text-body-sm text-on-surface-variant flex items-start gap-1.5 pt-1">
                        <span class="material-symbols-outlined text-primary text-[16px] shrink-0 mt-0.5">info</span>
                        <span>Kode referral unik akan dibuat otomatis setelah akun terdaftar untuk menautkan atlet Anda.</span>
                    </p>
                </div>
            </div>

            <button
                class="w-full h-12 mt-2 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg font-bold shadow-sm hover:bg-primary active:scale-[0.98] transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer"
                type="submit"
            >
                <span>Buat Akun Pelatih</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </form>
    </div>

    <div class="text-center mt-6">
        <p class="font-body-md text-body-md text-on-surface-variant">
            Sudah memiliki akun?
            <a class="font-label-lg text-label-lg text-primary font-bold hover:underline ml-1" href="{{ route('login') }}">
                Masuk
            </a>
        </p>
    </div>
</x-layouts.guest>
