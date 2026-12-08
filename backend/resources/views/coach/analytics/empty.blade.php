<x-layouts.coach activeNav="analytics" breadcrumb="Analitik Time-Series" title="Analitik Time-Series">
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-10 text-center card-elevation max-w-xl mx-auto my-8">
        <div class="w-14 h-14 rounded-2xl bg-primary-container/15 text-primary flex items-center justify-center mx-auto mb-4">
            <span class="material-symbols-outlined text-[28px]">monitoring</span>
        </div>
        <h1 class="font-headline-md text-headline-md text-on-surface">Belum Ada Data Analitik Atlet</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">
            Grafik deret waktu (<em>time-series</em>) akan otomatis tampil begitu atlet menautkan akunnya menggunakan kode referral pelatih Anda dan mulai mencatat makanan harian.
        </p>

        <div class="mt-6 p-4 rounded-xl bg-surface-container-low border border-dashed border-primary/40 inline-flex items-center gap-4">
            <div class="text-left">
                <p class="font-label-sm text-label-sm text-on-surface-variant">KODE REFERRAL ANDA</p>
                <p class="font-numeric-stat text-numeric-stat text-primary">{{ $coach->referral_code }}</p>
            </div>
            <a
                class="px-4 py-2 rounded-xl bg-primary-container text-on-primary font-label-md text-label-md hover:bg-primary transition-colors"
                href="{{ route('coach.settings.edit') }}"
            >
                Kelola Profil
            </a>
        </div>
    </div>
</x-layouts.coach>
