<x-layouts.guest title="Daftar Akun NutriCoach">
    @php
        $selectedRole = old('role', $initialRole ?? 'client');
        $selectedGoal = old('goal', 'cutting');
    @endphp

    <header class="flex flex-col items-center text-center mb-5 relative z-10">
        <x-nutricoach-logo class="w-14 h-14 rounded-2xl shadow-sm mb-3" />
        <h1 class="font-headline-lg text-headline-lg text-on-surface dark:text-white tracking-tight">Buat Akun NutriCoach</h1>
        <p class="font-body-md text-body-md text-on-surface-variant dark:text-[#94a3b8] mt-1 max-w-sm">
            Pilih peran Anda untuk memulai perjalanan nutrisi dan performa yang terukur.
        </p>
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

        <form action="{{ route('register.store') }}" class="flex flex-col gap-4" method="POST">
            @csrf
            <input id="role-input" name="role" type="hidden" value="{{ $selectedRole }}">

            <!-- Pemilih Peran (Atlet vs Pelatih) -->
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8] mb-2">Daftar Sebagai</label>
                <div class="grid grid-cols-2 gap-3">
                    <!-- Card: Atlet / Klien -->
                    <button
                        class="role-card relative flex flex-col items-start p-3.5 rounded-xl text-left active:scale-[0.98] transition-all duration-200 cursor-pointer"
                        id="role-card-client"
                        onclick="selectRegisterRole('client')"
                        type="button"
                    >
                        <div class="flex items-center justify-between w-full mb-2.5">
                            <div class="role-icon-box w-10 h-10 rounded-lg flex items-center justify-center">
                                <span class="material-symbols-outlined">directions_run</span>
                            </div>
                            <span class="role-check material-symbols-outlined material-symbols-filled text-primary-container">check_circle</span>
                        </div>
                        <span class="font-headline-sm text-headline-sm font-bold text-on-surface dark:text-white leading-snug">Atlet</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] mt-0.5">Pantau makro &amp; target</span>
                    </button>

                    <!-- Card: Pelatih / Coach -->
                    <button
                        class="role-card relative flex flex-col items-start p-3.5 rounded-xl text-left active:scale-[0.98] transition-all duration-200 cursor-pointer"
                        id="role-card-coach"
                        onclick="selectRegisterRole('coach')"
                        type="button"
                    >
                        <div class="flex items-center justify-between w-full mb-2.5">
                            <div class="role-icon-box w-10 h-10 rounded-lg flex items-center justify-center">
                                <span class="material-symbols-outlined">sports</span>
                            </div>
                            <span class="role-check material-symbols-outlined material-symbols-filled text-primary-container">check_circle</span>
                        </div>
                        <span class="font-headline-sm text-headline-sm font-bold text-on-surface dark:text-white leading-snug">Pelatih</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] mt-0.5">Kelola program klien</span>
                    </button>
                </div>
            </div>

            <!-- Nama Lengkap -->
            <div class="space-y-1.5">
                <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="name">Nama Lengkap</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">person</span>
                    <input
                        class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="name"
                        name="name"
                        placeholder="Budi Santoso"
                        required
                        type="text"
                        value="{{ old('name') }}"
                    >
                </div>
            </div>

            <!-- Email -->
            <div class="space-y-1.5">
                <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="email">Email</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">mail</span>
                    <input
                        class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                        id="email"
                        name="email"
                        placeholder="budi@email.com"
                        required
                        type="email"
                        value="{{ old('email') }}"
                    >
                </div>
            </div>

            <!-- Kata Sandi & Konfirmasi -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="password">Kata Sandi</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">lock</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                            id="password"
                            name="password"
                            placeholder="Min. 8 karakter"
                            required
                            type="password"
                        >
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="password_confirmation">Ulangi Sandi</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">lock_reset</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Konfirmasi"
                            required
                            type="password"
                        >
                    </div>
                </div>
            </div>

            <!-- Athlete-Specific Section -->
            <div class="pt-3 border-t border-outline-variant/40 dark:border-white/10 flex flex-col gap-3.5" id="client-fields">
                <div class="grid grid-cols-3 gap-2.5">
                    <div class="space-y-1">
                        <label class="block font-label-md text-label-md text-on-surface dark:text-white" for="weight_kg">Berat (kg)</label>
                        <input
                            class="w-full h-10 px-3 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="weight_kg"
                            max="500"
                            min="20"
                            name="weight_kg"
                            placeholder="74"
                            step="0.1"
                            type="number"
                            value="{{ old('weight_kg') }}"
                        >
                    </div>
                    <div class="space-y-1">
                        <label class="block font-label-md text-label-md text-on-surface dark:text-white" for="height_cm">Tinggi (cm)</label>
                        <input
                            class="w-full h-10 px-3 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="height_cm"
                            max="300"
                            min="50"
                            name="height_cm"
                            placeholder="175"
                            step="0.1"
                            type="number"
                            value="{{ old('height_cm') }}"
                        >
                    </div>
                    <div class="space-y-1">
                        <label class="block font-label-md text-label-md text-on-surface dark:text-white" for="goal">Tujuan</label>
                        <select
                            class="w-full h-10 px-2.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-sm text-body-sm text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="goal"
                            name="goal"
                        >
                            <option @selected($selectedGoal === 'cutting') value="cutting">Cutting</option>
                            <option @selected($selectedGoal === 'maintenance') value="maintenance">Maintenance</option>
                            <option @selected($selectedGoal === 'bulking') value="bulking">Bulking</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="referral_code">Kode Referral Pelatih (Opsional)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">qr_code_2</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md uppercase tracking-wider font-bold text-on-surface dark:text-white focus:bg-surface-container-lowest dark:focus:bg-[#0b1329] focus:outline-none focus:border-primary-container"
                            id="referral_code"
                            name="referral_code"
                            placeholder="COACHANDI-99"
                            type="text"
                            value="{{ old('referral_code') }}"
                        >
                    </div>
                    <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] flex items-start gap-1.5 pt-0.5">
                        <span class="material-symbols-outlined text-primary dark:text-[#34d399] text-[16px] shrink-0 mt-0.5">info</span>
                        <span>Kode ini menghubungkan akun Anda langsung ke dasbor pelatih. Dapat juga dihubungkan nanti di menu Pengaturan.</span>
                    </p>
                </div>
            </div>

            <!-- Coach-Specific Section -->
            <div class="pt-3 border-t border-outline-variant/40 dark:border-white/10 flex flex-col gap-3.5 hidden" id="coach-fields">
                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="certification">Sertifikasi / Kredensial (Opsional)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">workspace_premium</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="certification"
                            name="certification"
                            placeholder="Contoh: Certified Sports Nutritionist"
                            type="text"
                            value="{{ old('certification') }}"
                        >
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-label-lg text-label-lg text-on-surface dark:text-white" for="gym_name">Nama Gym / Komunitas (Opsional)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline dark:text-[#94a3b8] text-[20px]">fitness_center</span>
                        <input
                            class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/60 dark:border-white/10 font-body-md text-body-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="gym_name"
                            name="gym_name"
                            placeholder="Contoh: Pro Gym Menteng"
                            type="text"
                            value="{{ old('gym_name') }}"
                        >
                    </div>
                    <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] flex items-start gap-1.5 pt-0.5">
                        <span class="material-symbols-outlined text-primary dark:text-[#34d399] text-[16px] shrink-0 mt-0.5">info</span>
                        <span>Kode referral unik akan dibuat otomatis setelah akun terdaftar untuk menautkan klien Anda.</span>
                    </p>
                </div>
            </div>

            <button
                class="w-full h-12 mt-1 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg font-bold shadow-sm hover:bg-primary active:scale-[0.98] transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer"
                type="submit"
            >
                <span>Buat Akun Sekarang</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </form>
    </div>

    <div class="text-center mt-5">
        <p class="font-body-md text-body-md text-on-surface-variant dark:text-[#94a3b8]">
            Sudah punya akun?
            <a class="font-label-lg text-label-lg text-primary dark:text-[#34d399] font-bold hover:underline ml-1" href="{{ route('login') }}">
                Masuk
            </a>
        </p>
    </div>

    <script>
        function selectRegisterRole(role) {
            document.getElementById('role-input').value = role;
            const clientCard = document.getElementById('role-card-client');
            const coachCard = document.getElementById('role-card-coach');
            const clientFields = document.getElementById('client-fields');
            const coachFields = document.getElementById('coach-fields');

            const applyCardState = (card, active) => {
                card.className = active
                    ? 'role-card relative flex flex-col items-start p-3.5 rounded-xl border-2 border-primary-container bg-secondary-container/25 dark:bg-[#10b981]/15 text-left active:scale-[0.98] transition-all duration-200 cursor-pointer'
                    : 'role-card relative flex flex-col items-start p-3.5 rounded-xl border border-outline-variant/60 dark:border-white/10 bg-surface-container-lowest dark:bg-[#0f172a] hover:bg-surface-container-low text-left active:scale-[0.98] transition-all duration-200 cursor-pointer';
                const iconBox = card.querySelector('.role-icon-box');
                const check = card.querySelector('.role-check');
                if (iconBox) {
                    iconBox.className = active
                        ? 'role-icon-box w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center'
                        : 'role-icon-box w-10 h-10 rounded-lg bg-surface-container dark:bg-[#1e293b] text-on-surface-variant dark:text-[#94a3b8] flex items-center justify-center';
                }
                if (check) {
                    check.classList.toggle('hidden', !active);
                }
            };

            applyCardState(clientCard, role === 'client');
            applyCardState(coachCard, role === 'coach');
            clientFields.classList.toggle('hidden', role !== 'client');
            coachFields.classList.toggle('hidden', role !== 'coach');
        }

        selectRegisterRole(@json($selectedRole));
    </script>
</x-layouts.guest>
