# LAPORAN PERANCANGAN PERANGKAT LUNAK
## Sistem Pelacakan Nutrisi Dua Platform untuk Pelatih Kebugaran (*Coach*) dan Klien (*Trainee*)

---

## BAB I: PENDAHULUAN DAN GAMBARAN UMUM

### 1.1 Deskripsi Proyek
Proyek ini adalah sistem pelacakan nutrisi dua platform yang dirancang khusus untuk pelatih kebugaran (*coach*) dan klien (*trainee*) mereka. Sistem ini menggunakan arsitektur *client-server* hibrida: aplikasi seluler (menggunakan kerangka kerja seperti Flutter) untuk pencatatan makanan klien, dan dasbor web (berbasis *back-end* seperti Laravel) bagi pelatih untuk memantau perkembangan.

Klien menggunakan aplikasi seluler untuk mencari dan mencatat asupan makanan harian. Data kalori dan makronutrisi diambil secara dinamis melalui API nutrisi pihak ketiga (seperti Edamam atau FatSecret). *Back-end* menangani kontrol akses berbasis peran (*Role-Based Access Control*) untuk memetakan klien ke pelatih masing-masing secara aman. Pelatih dapat masuk ke dasbor web untuk melihat daftar klien dan mengakses grafik deret waktu (*time-series*) yang merinci asupan kalori, distribusi makronutrisi, serta kepatuhan target diet. Dengan menggabungkan kepraktisan aplikasi seluler dan analitik web komprehensif, perangkat lunak ini menjadi solusi fungsional siap pakai yang menjembatani celah komunikasi dalam pelatihan kebugaran.

### 1.2 Aplikasi yang Tersedia
Pasar saat ini memiliki beberapa aplikasi mapan, tetapi umumnya terbagi dalam dua kategori terpisah: pelacak nutrisi pribadi dan platform manajemen kepelatihan. Aplikasi seperti MyFitnessPal, Cronometer, dan MacroFactor mendominasi pelacakan diet. Aplikasi tersebut menawarkan basis data makanan yang masif, tetapi murni dirancang untuk pengalaman pengguna tunggal. Agar pelatih dapat melihat data ini, klien biasanya harus membagikan tangkapan layar, mengekspor berkas, atau membuka akses buku harian mereka—hal ini menciptakan hambatan yang tidak perlu.

Sebaliknya, platform kepelatihan seperti TrueCoach dan Trainerize sangat unggul dalam memberikan program latihan. Namun, fitur pelacakan nutrisi bawaannya sering kali sangat mendasar, hanya mengandalkan entri teks manual atau memerlukan integrasi rumit dengan aplikasi pihak ketiga untuk menyinkronkan data. Terdapat celah yang jelas di pasar untuk sebuah aplikasi terpadu; tempat pencatatan makanan berkualitas tinggi dan dasbor analitik pelatih dibangun di dalam satu ekosistem yang sama sejak awal.

### 1.3 Keunggulan Gagasan
Keunggulan utama perangkat lunak ini adalah integrasi bawaan yang mulus antara pengawasan pelatih dan aktivitas klien dalam satu ekosistem. Dengan menghilangkan kebutuhan sinkronisasi aplikasi pihak ketiga atau pembagian data manual, sistem ini mengurangi hambatan yang sering membuat klien berhenti melacak diet. Klien mendapatkan antarmuka yang mengutamakan seluler (*mobile-first*) yang difokuskan pada pencatatan makanan yang cepat sehingga mendorong konsistensi.

Pada saat yang sama, pelatih mendapatkan keuntungan dari analitik berbasis web tingkat makro yang mengubah data harian mentah menjadi visualisasi komprehensif. Hal ini memungkinkan pelatih langsung mengidentifikasi jika klien kekurangan target protein atau kelebihan kalori tanpa harus memeriksa entri harian satu per satu. Dari perspektif rekayasa perangkat lunak, arsitektur *client-server* yang terpisah (*decoupled*) memungkinkan pengembangan yang sangat terukur (*scalable*). Penggunaan API nutrisi memastikan keakuratan data tanpa membebani server lokal. Pada akhirnya, perangkat lunak ini secara signifikan meningkatkan akuntabilitas antara pelatih dan klien.

---

## BAB II: PEMODELAN ALIRAN DATA (DFD) DAN UML

Bagian ini memodelkan aliran data logis menggunakan *Data Flow Diagram* (DFD) serta struktur dan perilaku sistem berorientasi objek menggunakan *Unified Modeling Language* (UML).

### 2.1 Data Flow Diagram (DFD) Level 0 / Diagram Konteks
Diagram Konteks memodelkan sistem sebagai satu proses tunggal (`0. Sistem Pelacakan Nutrisi Dua Platform`) yang berinteraksi dengan tiga entitas eksternal: **Klien**, **Pelatih**, dan **API Nutrisi Pihak Ketiga**.

![DFD Level 0 Diagram Konteks](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DLR%3B%20node%5Bfontname%3DArial%2Cfontsize%3D11%2Cstyle%3Dfilled%2Cfillcolor%3D%22%23f8fafc%22%2Ccolor%3D%22%23334155%22%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%2Ccolor%3D%22%23475569%22%5D%3B%20Klien%5Bshape%3Dbox%2Clabel%3D%22Klien%5Cn%28Aplikasi%20Flutter%29%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20Pelatih%5Bshape%3Dbox%2Clabel%3D%22Pelatih%5Cn%28Dasbor%20Web%29%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20Sistem%5Bshape%3Dcircle%2Clabel%3D%220.%20Sistem%20Pelacakan%5CnNutrisi%20Dua%20Platform%5Cn%28Back-End%20Laravel%29%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20API%5Bshape%3Dbox%2Clabel%3D%22API%20Nutrisi%20Pihak%20Ketiga%5Cn%28Edamam%20%2F%20FatSecret%29%22%2Cfillcolor%3D%22%23dcfce7%22%5D%3B%20Klien-%3ESistem%5Blabel%3D%22Kredensial%20%26%20Log%20Makanan%22%5D%3B%20Sistem-%3EKlien%5Blabel%3D%22Ringkasan%20Kalori%20%26%20Target%22%5D%3B%20Pelatih-%3ESistem%5Blabel%3D%22Penetapan%20Target%20%26%20Kueri%22%5D%3B%20Sistem-%3EPelatih%5Blabel%3D%22Grafik%20Time-Series%20%26%20Kepatuhan%22%5D%3B%20Sistem-%3EAPI%5Blabel%3D%22Kueri%20Pencarian%20Makanan%22%5D%3B%20API-%3ESistem%5Blabel%3D%22Respons%20JSON%20Kalori%20%26%20Makro%22%5D%3B%20%7D)

---

### 2.2 Data Flow Diagram (DFD) Level 1
DFD Level 1 menguraikan proses utama menjadi empat subproses fungsional dan empat penyimpanan data (*Data Store*):
1. **Proses 1.0 (Autentikasi & Manajemen RBAC):** Memvalidasi identitas pengguna serta memetakan relasi akses antara pelatih dan klien binaan.
2. **Proses 2.0 (Integrasi API Nutrisi):** Mengirim permintaan kata kunci makanan ke API Edamam/FatSecret dan menyimpan singgahan (*cache*) nutrisi pada tabel lokal.
3. **Proses 3.0 (Pencatatan Makanan Harian):** Menghitung nutrisi berdasarkan berat porsi gram yang dimasukkan klien dan menyimpannya ke catatan harian.
4. **Proses 4.0 (Analitik & Target Diet):** Mengelola penetapan target nutrisi oleh pelatih dan mengagregasi catatan harian klien menjadi grafik deret waktu (*time-series*).

![DFD Level 1](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DTB%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cstyle%3Dfilled%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%2Ccolor%3D%22%23475569%22%5D%3B%20Klien%5Bshape%3Dbox%2Clabel%3D%22Entitas%3A%20Klien%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20Pelatih%5Bshape%3Dbox%2Clabel%3D%22Entitas%3A%20Pelatih%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20API%5Bshape%3Dbox%2Clabel%3D%22API%20Nutrisi%20Eksternal%22%2Cfillcolor%3D%22%23dcfce7%22%5D%3B%20P1%5Bshape%3Dcircle%2Clabel%3D%221.0%5CnAutentikasi%20%26%5CnRBAC%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20P2%5Bshape%3Dcircle%2Clabel%3D%222.0%5CnIntegrasi%20API%5CnNutrisi%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20P3%5Bshape%3Dcircle%2Clabel%3D%223.0%5CnPencatatan%5CnMakanan%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20P4%5Bshape%3Dcircle%2Clabel%3D%224.0%5CnAnalitik%20%26%5CnTarget%20Diet%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20D1%5Bshape%3Dcylinder%2Clabel%3D%22D1%3A%20Data%20Pengguna%22%2Cfillcolor%3D%22%23f1f5f9%22%5D%3B%20D2%5Bshape%3Dcylinder%2Clabel%3D%22D2%3A%20Cache%20Makanan%22%2Cfillcolor%3D%22%23f1f5f9%22%5D%3B%20D3%5Bshape%3Dcylinder%2Clabel%3D%22D3%3A%20Log%20Makanan%22%2Cfillcolor%3D%22%23f1f5f9%22%5D%3B%20D4%5Bshape%3Dcylinder%2Clabel%3D%22D4%3A%20Target%20Nutrisi%22%2Cfillcolor%3D%22%23f1f5f9%22%5D%3B%20Klien-%3EP1%5Blabel%3D%22Login%22%5D%3B%20Pelatih-%3EP1%5Blabel%3D%22Login%22%5D%3B%20P1-%3ED1%5Bdir%3Dboth%2Clabel%3D%22Verifikasi%20Peran%22%5D%3B%20Klien-%3EP2%5Blabel%3D%22Kata%20Kunci%22%5D%3B%20P2-%3EAPI%5Blabel%3D%22HTTP%20GET%22%5D%3B%20API-%3EP2%5Blabel%3D%22JSON%20Nutrisi%22%5D%3B%20P2-%3ED2%5Bdir%3Dboth%2Clabel%3D%22Simpan%2FBaca%22%5D%3B%20P2-%3EKlien%5Blabel%3D%22Hasil%20Makanan%22%5D%3B%20Klien-%3EP3%5Blabel%3D%22Input%20Porsi%22%5D%3B%20D2-%3EP3%5Blabel%3D%22Info%20Makro%22%5D%3B%20P3-%3ED3%5Blabel%3D%22Simpan%20Log%22%5D%3B%20D3-%3EKlien%5Blabel%3D%22Ringkasan%20Harian%22%5D%3B%20Pelatih-%3EP4%5Blabel%3D%22Atur%20Target%22%5D%3B%20P4-%3ED4%5Bdir%3Dboth%2Clabel%3D%22Simpan%20Target%22%5D%3B%20D4-%3EKlien%5Blabel%3D%22Target%20Harian%22%5D%3B%20D3-%3EP4%5Blabel%3D%22Data%20Historis%22%5D%3B%20D1-%3EP4%5Blabel%3D%22Relasi%20Klien%22%5D%3B%20P4-%3EPelatih%5Blabel%3D%22Grafik%20Time-Series%22%5D%3B%20%7D)

---

### 2.3 UML Activity Diagram
Diagram aktivitas ini menggambarkan alur lintas bagian (*swimlane*) mulai dari pencarian makanan oleh klien di aplikasi Flutter, pengambilan data dari singgahan atau API pihak ketiga oleh *back-end* Laravel, hingga pemantauan grafik analitik oleh pelatih di dasbor web.

![UML Activity Diagram](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DTB%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cstyle%3D%22rounded%2Cfilled%22%2Cshape%3Dbox%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%5D%3B%20subgraph%20cluster_0%20%7B%20label%3D%22Klien%20%28Aplikasi%20Seluler%20Flutter%29%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23eff6ff%22%3B%20A%5Bshape%3Dcircle%2Clabel%3D%22Mulai%22%2Cfillcolor%3D%22%233b82f6%22%2Cfontcolor%3Dwhite%5D%3B%20B%5Blabel%3D%22Buka%20Menu%20Tambah%20Makanan%22%5D%3B%20C%5Blabel%3D%22Ketik%20Nama%20Makanan%20%26%20Cari%22%5D%3B%20F%5Blabel%3D%22Pilih%20Makanan%20%26%20Input%20Gram%22%5D%3B%20G%5Blabel%3D%22Simpan%20Log%20Makanan%22%5D%3B%20%7D%20subgraph%20cluster_1%20%7B%20label%3D%22Back-End%20%28Server%20Laravel%29%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23fefce8%22%3B%20D%5Bshape%3Ddiamond%2Clabel%3D%22Ada%20di%20Cache%3F%22%2Cfillcolor%3D%22%23fef08a%22%5D%3B%20E%5Blabel%3D%22Ambil%20Nutrisi%20dari%20DB%20Lokal%22%5D%3B%20H%5Blabel%3D%22Panggil%20Endpoint%20API%20Nutrisi%22%5D%3B%20I%5Blabel%3D%22Simpan%20ke%20Cache%20Lokal%22%5D%3B%20J%5Blabel%3D%22Hitung%20Kalori%20%26%20Makro%20Proporsional%22%5D%3B%20K%5Blabel%3D%22Simpan%20Log%20%26%20Agregasi%20Time-Series%22%5D%3B%20%7D%20subgraph%20cluster_2%20%7B%20label%3D%22API%20Nutrisi%20Eksternal%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23f0fdf4%22%3B%20M%5Blabel%3D%22Kueri%20Database%20Edamam%2FFatSecret%22%5D%3B%20N%5Blabel%3D%22Kembalikan%20JSON%20Nutrisi%22%5D%3B%20%7D%20subgraph%20cluster_3%20%7B%20label%3D%22Pelatih%20%28Dasbor%20Web%29%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23f5f3ff%22%3B%20O%5Blabel%3D%22Pilih%20Klien%20Binaan%22%5D%3B%20P%5Blabel%3D%22Tampilkan%20Grafik%20Time-Series%22%5D%3B%20Q%5Bshape%3Ddoublecircle%2Clabel%3D%22Selesai%22%2Cfillcolor%3D%22%238b5cf6%22%2Cfontcolor%3Dwhite%5D%3B%20%7D%20A-%3EB-%3EC-%3ED%3B%20D-%3EE%5Blabel%3D%22Ya%22%5D%3B%20D-%3EH%5Blabel%3D%22Tidak%22%5D%3B%20H-%3EM-%3EN-%3EI-%3EE%3B%20E-%3EF-%3EG-%3EJ-%3EK-%3EO-%3EP-%3EQ%3B%20%7D)

---

### 2.4 UML Sequence Diagram
Diagram urutan (*Sequence Diagram*) di bawah ini menjelaskan interaksi pesan antar-komponen secara kronologis ketika klien mencari dan mencatat makanan.

![UML Sequence Diagram](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DLR%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cshape%3Dbox%2Cstyle%3Dfilled%2Cfillcolor%3D%22%23f8fafc%22%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%5D%3B%20Klien%5Blabel%3D%22Aktor%3A%20Klien%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20App%5Blabel%3D%22Flutter%20Mobile%20App%22%2Cfillcolor%3D%22%23e0f2fe%22%5D%3B%20Laravel%5Blabel%3D%22Laravel%20REST%20API%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20DB%5Blabel%3D%22Database%20Server%22%2Cfillcolor%3D%22%23f1f5f9%22%5D%3B%20ExtAPI%5Blabel%3D%22Edamam%2FFatSecret%20API%22%2Cfillcolor%3D%22%23dcfce7%22%5D%3B%20Klien-%3EApp%5Blabel%3D%221.%20Cari%20Dada%20Ayam%22%5D%3B%20App-%3ELaravel%5Blabel%3D%222.%20GET%20%2Fapi%2Ffoods%2Fsearch%22%5D%3B%20Laravel-%3EDB%5Blabel%3D%223.%20Cek%20food_items%22%5D%3B%20Laravel-%3EExtAPI%5Blabel%3D%224.%20GET%20%2Fnutrition-data%22%5D%3B%20ExtAPI-%3ELaravel%5Bstyle%3Ddashed%2Clabel%3D%225.%20200%20OK%20JSON%20Makro%22%5D%3B%20Laravel-%3EDB%5Blabel%3D%226.%20INSERT%20cache%20makanan%22%5D%3B%20Laravel-%3EApp%5Bstyle%3Ddashed%2Clabel%3D%227.%20Daftar%20Makanan%22%5D%3B%20Klien-%3EApp%5Blabel%3D%228.%20Input%20Porsi%20150g%22%5D%3B%20App-%3ELaravel%5Blabel%3D%229.%20POST%20%2Fapi%2Fmeal-logs%22%5D%3B%20Laravel-%3EDB%5Blabel%3D%2210.%20INSERT%20meal_logs%22%5D%3B%20Laravel-%3EApp%5Bstyle%3Ddashed%2Clabel%3D%2211.%20201%20Created%20%26%20Ringkasan%22%5D%3B%20%7D)

---

### 2.5 UML Class Diagram
Diagram kelas di bawah ini memodelkan struktur kelas berorientasi objek (Model pada arsitektur MVC Laravel) beserta atribut dan metodenya.

![UML Class Diagram](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DTB%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cshape%3Drecord%2Cstyle%3Dfilled%2Cfillcolor%3D%22%23f8fafc%22%2Ccolor%3D%22%23334155%22%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%2Ccolor%3D%22%23475569%22%5D%3B%20User%5Blabel%3D%22%7BUser%7C%2B%20id%3A%20UUID%5Cn%2B%20name%3A%20String%5Cn%2B%20email%3A%20String%5Cn%2B%20role%3A%20Enum%7C%2B%20login%28%29%5Cn%2B%20logout%28%29%7D%22%2Cfillcolor%3D%22%23e0f2fe%22%5D%3B%20Coach%5Blabel%3D%22%7BCoachProfile%7C%2B%20id%3A%20UUID%5Cn%2B%20user_id%3A%20UUID%5Cn%2B%20certification%3A%20String%5Cn%2B%20referral_code%3A%20String%7C%2B%20getClientList%28%29%5Cn%2B%20getClientTimeSeries%28%29%5Cn%2B%20setClientTarget%28%29%7D%22%5D%3B%20Client%5Blabel%3D%22%7BClientProfile%7C%2B%20id%3A%20UUID%5Cn%2B%20user_id%3A%20UUID%5Cn%2B%20coach_id%3A%20UUID%5Cn%2B%20weight_kg%3A%20Float%5Cn%2B%20goal%3A%20String%7C%2B%20getDailySummary%28%29%5Cn%2B%20logMeal%28%29%7D%22%5D%3B%20Target%5Blabel%3D%22%7BNutritionTarget%7C%2B%20id%3A%20UUID%5Cn%2B%20client_id%3A%20UUID%5Cn%2B%20daily_calories%3A%20Int%5Cn%2B%20protein_g%3A%20Float%5Cn%2B%20carbs_g%3A%20Float%5Cn%2B%20fat_g%3A%20Float%7C%2B%20calculateAdherence%28%29%7D%22%5D%3B%20Log%5Blabel%3D%22%7BMealLog%7C%2B%20id%3A%20UUID%5Cn%2B%20client_id%3A%20UUID%5Cn%2B%20food_item_id%3A%20UUID%5Cn%2B%20serving_grams%3A%20Float%5Cn%2B%20logged_kcal%3A%20Float%7C%2B%20computeMacros%28%29%7D%22%5D%3B%20Food%5Blabel%3D%22%7BFoodItem%7C%2B%20id%3A%20UUID%5Cn%2B%20external_api_id%3A%20String%5Cn%2B%20name%3A%20String%5Cn%2B%20kcal_per_100g%3A%20Float%7C%2B%20fetchFromExternalAPI%28%29%7D%22%5D%3B%20User-%3ECoach%5Blabel%3D%221..0..1%22%5D%3B%20User-%3EClient%5Blabel%3D%221..0..1%22%5D%3B%20Coach-%3EClient%5Blabel%3D%221..*%20membina%22%5D%3B%20Coach-%3ETarget%5Blabel%3D%221..*%20menetapkan%22%5D%3B%20Client-%3ETarget%5Blabel%3D%221..*%20memiliki%22%5D%3B%20Client-%3ELog%5Blabel%3D%221..*%20mencatat%22%5D%3B%20Food-%3ELog%5Blabel%3D%221..*%20direferensikan%22%5D%3B%20%7D)

---

## BAB III: PERANCANGAN BASIS DATA (ENTITY RELATIONSHIP DIAGRAM / ERD)

Basis data dirancang menggunakan model relasional yang memisahkan tabel autentikasi utama (`USERS`) dengan profil spesifik peran (`COACH_PROFILES` dan `CLIENT_PROFILES`), serta menyediakan penyimpanan singgahan makanan (`FOOD_ITEMS`) untuk efisiensi pemanggilan API pihak ketiga.

### 3.1 Diagram Relasi Entitas (ERD)

![Entity Relationship Diagram](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DLR%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cshape%3Drecord%2Cstyle%3Dfilled%2Cfillcolor%3D%22%23ffffff%22%2Ccolor%3D%22%231e293b%22%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%2Ccolor%3D%22%23334155%22%5D%3B%20USERS%5Blabel%3D%22%7BUSERS%7CPK%20id%3A%20bigint%5Cnname%3A%20varchar%5CnUK%20email%3A%20varchar%5Cnpassword%3A%20varchar%5Cnrole%3A%20enum%7D%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20COACH%5Blabel%3D%22%7BCOACH_PROFILES%7CPK%20id%3A%20bigint%5CnFK%20user_id%3A%20bigint%5Cncertification%3A%20varchar%5CnUK%20referral_code%3A%20varchar%7D%22%2Cfillcolor%3D%22%23e0e7ff%22%5D%3B%20CLIENT%5Blabel%3D%22%7BCLIENT_PROFILES%7CPK%20id%3A%20bigint%5CnFK%20user_id%3A%20bigint%5CnFK%20coach_id%3A%20bigint%5Cnweight_kg%3A%20decimal%5Cnheight_cm%3A%20decimal%5Cngoal%3A%20enum%7D%22%2Cfillcolor%3D%22%23e0e7ff%22%5D%3B%20TARGET%5Blabel%3D%22%7BNUTRITION_TARGETS%7CPK%20id%3A%20bigint%5CnFK%20client_id%3A%20bigint%5CnFK%20coach_id%3A%20bigint%5Cndaily_calories%3A%20int%5Cnprotein_g%3A%20decimal%5Cncarbs_g%3A%20decimal%5Cnfat_g%3A%20decimal%5Cnis_active%3A%20boolean%7D%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20LOG%5Blabel%3D%22%7BMEAL_LOGS%7CPK%20id%3A%20bigint%5CnFK%20client_id%3A%20bigint%5CnFK%20food_item_id%3A%20bigint%5Cnconsumed_at%3A%20date%5Cnmeal_time%3A%20enum%5Cnserving_grams%3A%20decimal%5Cnlogged_kcal%3A%20decimal%5Cnlogged_protein_g%3A%20decimal%7D%22%2Cfillcolor%3D%22%23dcfce7%22%5D%3B%20FOOD%5Blabel%3D%22%7BFOOD_ITEMS%7CPK%20id%3A%20bigint%5CnUK%20external_api_id%3A%20varchar%5Cnname%3A%20varchar%5Cnkcal_per_100g%3A%20decimal%5Cnprotein_per_100g%3A%20decimal%5Cncarbs_per_100g%3A%20decimal%5Cnfat_per_100g%3A%20decimal%7D%22%2Cfillcolor%3D%22%23f1f5f9%22%5D%3B%20USERS-%3ECOACH%5Blabel%3D%221%3A1%22%5D%3B%20USERS-%3ECLIENT%5Blabel%3D%221%3A1%22%5D%3B%20COACH-%3ECLIENT%5Blabel%3D%221%3AN%20membina%22%5D%3B%20COACH-%3ETARGET%5Blabel%3D%221%3AN%22%5D%3B%20CLIENT-%3ETARGET%5Blabel%3D%221%3AN%22%5D%3B%20CLIENT-%3ELOG%5Blabel%3D%221%3AN%22%5D%3B%20FOOD-%3ELOG%5Blabel%3D%221%3AN%22%5D%3B%20%7D)

### 3.2 Kamus Data dan Spesifikasi Tabel

| Nama Tabel | Kunci Utama (PK) | Kunci Tamu (FK) | Atribut Penting | Deskripsi Fungsional |
| :--- | :--- | :--- | :--- | :--- |
| `users` | `id` | - | `name`, `email`, `password`, `role` | Menyimpan akun autentikasi utama untuk seluruh pengguna (pelatih maupun klien). |
| `coach_profiles` | `id` | `user_id` | `certification`, `referral_code` | Menyimpan data profesional pelatih dan kode unik untuk menautkan klien binaan. |
| `client_profiles` | `id` | `user_id`, `coach_id` | `weight_kg`, `height_cm`, `goal` | Memetakan klien ke pelatih tertentu (*Role-Based Access Control*) dan menyimpan data fisik. |
| `nutrition_targets` | `id` | `client_id`, `coach_id` | `daily_calories`, `protein_g`, `carbs_g`, `fat_g` | Menyimpan histori dan target aktif kalori serta makronutrisi harian yang ditetapkan pelatih. |
| `food_items` | `id` | - | `external_api_id`, `name`, `kcal_per_100g` | Menyimpan singgahan (*cache*) nilai gizi per $100\text{ g}$ dari API Edamam/FatSecret. |
| `meal_logs` | `id` | `client_id`, `food_item_id` | `consumed_at`, `meal_time`, `serving_grams`, `logged_kcal` | Menyimpan transaksi makanan harian klien beserta hasil kalkulasi makronutrisi saat dicatat. |

### 3.3 Rumus Kalkulasi Proporsional pada Basis Data
Saat klien mencatat porsi makanan sebesar $W\text{ gram}$ pada tabel `meal_logs`, server menghitung nilai nutrisi tersimpan ($N_{\text{log}}$) berdasarkan nilai dasar per $100\text{ gram}$ ($N_{100}$) dari tabel `food_items` menggunakan persamaan:

$$N_{\text{log}} = \left( \frac{W}{100} \right) \times N_{100}$$

Penyimpanan hasil kalkulasi langsung pada atribut `logged_kcal`, `logged_protein_g`, `logged_carbs_g`, dan `logged_fat_g` memungkinkan pembuatan grafik deret waktu (*time-series*) pada dasbor pelatih dieksekusi dengan sangat cepat menggunakan fungsi agregasi `SUM()` per tanggal (`GROUP BY consumed_at`).

---

## BAB IV: RANCANGAN ANTARMUKA PENGGUNA (WIREFRAME)

Sistem terdiri atas dua antarmuka yang saling terhubung: **Aplikasi Seluler Klien (Flutter)** dengan pendekatan *mobile-first* untuk kecepatan pencatatan harian, dan **Dasbor Web Pelatih (Laravel)** untuk pemantauan analitik tingkat makro.

### 4.1 Diagram Alur Navigasi Antarmuka (Wireframe Flow)

![Diagram Alur Wireframe](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DLR%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cshape%3Drecord%2Cstyle%3Dfilled%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%5D%3B%20subgraph%20cluster_mobile%20%7B%20label%3D%22Aplikasi%20Seluler%20Klien%20%28Flutter%29%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23eff6ff%22%3B%20M1%5Blabel%3D%22%7BLayar%201%3A%20Beranda%20Harian%7C-%20Ringkasan%20Kalori%20%281.650%20%2F%202.100%20kkal%29%5Cn-%20Progress%20Bar%20Protein%2C%20Karbo%2C%20Lemak%5Cn-%20Daftar%20Makan%20Pagi%2C%20Siang%2C%20Malam%5Cn-%20Tombol%20%5B%2B%20Catat%20Makanan%5D%7D%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20M2%5Blabel%3D%22%7BLayar%202%3A%20Pencarian%20API%20%26%20Porsi%7C-%20Search%20Bar%20API%20Edamam%2FFatSecret%5Cn-%20Pilihan%20Makanan%20%26%20Makro%2F100g%5Cn-%20Input%20Berat%20%28Gram%29%20%26%20Waktu%20Makan%5Cn-%20Tombol%20%5BSimpan%20ke%20Log%20Harian%5D%7D%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20M1-%3EM2%5Blabel%3D%22Ketuk%20%2B%20Catat%22%5D%3B%20M2-%3EM1%5Blabel%3D%22Simpan%20Log%22%5D%3B%20%7D%20subgraph%20cluster_web%20%7B%20label%3D%22Dasbor%20Web%20Pelatih%20%28Laravel%29%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23fefce8%22%3B%20W1%5Blabel%3D%22%7BLayar%203%3A%20Daftar%20Klien%20%26%20Filter%7C-%20Filter%20Deviasi%20%28Kurang%20Protein%2FLebih%20Kalori%29%5Cn-%20Daftar%20Klien%20Binaan%20%26%20Indikator%20Status%7D%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20W2%5Blabel%3D%22%7BLayar%204%3A%20Analitik%20Time-Series%20Klien%7C-%20Kartu%20Skor%20Kepatuhan%20Mingguan%20%28%25%29%5Cn-%20Grafik%20Time-Series%20Kalori%20vs%20Target%5Cn-%20Tabel%20Distribusi%20Makro%20%26%20Ubah%20Target%7D%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20W1-%3EW2%5Blabel%3D%22Pilih%20Klien%22%5D%3B%20%7D%20M2-%3EW2%5Bstyle%3Ddashed%2Clabel%3D%22Sinkronisasi%20REST%20API%22%5D%3B%20%7D)

---

### 4.2 Rancangan Layar Aplikasi Seluler Klien (Flutter)
Berikut adalah tata letak *low-fidelity wireframe* untuk layar beranda harian klien dan layar pencarian makanan terintegrasi API:

```text
+---------------------------------------+   +---------------------------------------+
|  09:41                          [=]   |   |  09:41                          [x]   |
|  Halo, Budi!          Senin, 9 Nov    |   |  < Kembali     Tambah Makan Siang     |
+---------------------------------------+   +---------------------------------------+
|       RINGKASAN KALORI HARIAN         |   |  [ Cari makanan (API Edamam)...  [Q] ]|
|                                       |   +---------------------------------------+
|            .-----------.              |   |  Hasil Pencarian: "Dada Ayam"         |
|          /   1.650 kkal  \            |   |  -----------------------------------  |
|         |   Terkonsumsi   |           |   |  (*) Dada Ayam Panggang (Tanpa Kulit) |
|          \  Target: 2100 /            |   |      165 kkal | P: 31g | K: 0g | L: 3.6g|
|            '-----------'              |   |      (Per 100 gram - Terverifikasi)   |
|         Sisa: 450 kkal (78%)          |   |  -----------------------------------  |
|                                       |   |  ( ) Dada Ayam Goreng Tepung          |
|  Protein   [||||||||||..] 130 / 150g  |   |      260 kkal | P: 22g | K: 11g| L: 14g|
|  Karbo     [|||||||.....] 140 / 210g  |   +---------------------------------------+
|  Lemak     [||||||||....]  50 /  70g  |   |  ATUR PORSI MAKANAN                   |
+---------------------------------------+   |  Berat Porsi : [ 150      ] gram      |
|  CATATAN MAKANAN HARI INI             |   |  Waktu Makan : [ Makan Siang       v] |
|  +---------------------------------+  |   |                                       |
|  | Sarapan                480 kkal |  |   |  Kalkulasi Otomatis (150g):           |
|  | - Oatmeal & Telur Rebus         |  |   |  Kalori: 248 kkal | Protein: 46.5g    |
|  +---------------------------------+  |   |  Karbo : 0g       | Lemak  : 5.4g     |
|  | Makan Siang            620 kkal |  |   |                                       |
|  | - Nasi Merah & Dada Ayam        |  |   |  +---------------------------------+  |
|  +---------------------------------+  |   |  |   [ + SIMPAN KE LOG HARIAN ]    |  |
|  | [ + Tambah Makanan Cepat ]      |  |   |  +---------------------------------+  |
+---------------------------------------+   +---------------------------------------+
|  [Beranda]   [ + Catat ]   [Profil]   |   |  [Beranda]   [ + Catat ]   [Profil]   |
+---------------------------------------+   +---------------------------------------+
```

---

### 4.3 Rancangan Layar Dasbor Web Pelatih (Laravel)
Berikut adalah tata letak *low-fidelity wireframe* untuk dasbor web pelatih yang menampilkan daftar klien binaan beserta grafik deret waktu (*time-series*):

```text
+-----------------------------------------------------------------------------------+
|  NUTRICOACH PRO (Web Dashboard)                  Pelatih: Coach Andi  | [Keluar]  |
+------------------+----------------------------------------------------------------+
| MENU NAVIGASI    |  DAFTAR KLIEN > DETAIL ANALITIK: BUDI SANTOSO                  |
|                  |  Status Program: Cutting (Defisit Kalori) | Rentang: [14 Hari v]|
| * Ringkasan      +----------------------------------------------------------------+
| * Daftar Klien   |  RINGKASAN KEPATUHAN MINGGU INI                                |
|   - Budi S. [!]  |  +-----------------+ +-----------------+ +-------------------+ |
|   - Siti A. [OK] |  | Rata-rata Kalori| | Rata-rata Prot. | | Skor Kepatuhan    | |
|   - Riko P. [OK] |  | 2.080 / 2.100   | | 122g / 150g [!] | | 85% (12/14 Hari)  | |
| * Atur Target    |  +-----------------+ +-----------------+ +-------------------+ |
| * Pengaturan     +----------------------------------------------------------------+
|                  |  GRAFIK DERET WAKTU (TIME-SERIES) ASUPAN KALORI vs TARGET      |
| FILTER PERINGATAN|  2500 |                  *                                     |
| [x] Kurang Prot. |  2100 |------*-----*-----------*-----*-----*-----*--- (Target) |
| [x] Lebih Kalori |  1800 |  *                   *                 *               |
|                  |       +----------------------------------------------          |
|                  |         Sen   Sel   Rab   Kam   Jum   Sab   Min                |
|                  +----------------------------------------------------------------+
|                  |  DISTRIBUSI MAKRONUTRISI HARIAN (GRAM)       [Ubah Target Diet]|
|                  |  Tanggal    | Kalori   | Protein (150g)| Karbo (210g)| Status  |
|                  |  09 Nov 26  | 1.650    | 130g          | 140g        | Berjalan|
|                  |  08 Nov 26  | 2.120    | 118g (Kurang) | 235g        | Meleset |
|                  |  07 Nov 26  | 2.090    | 152g (Tercapai)| 205g       | Patuh   |
+------------------+----------------------------------------------------------------+
```

---

## BAB V: USE CASE DIAGRAM DAN USER-CENTERED DESIGN (UCD)

### 5.1 Use Case Diagram
Diagram Use Case berikut memodelkan interaksi fungsional antara **Klien (*Trainee*)**, **Pelatih (*Coach*)**, dan **API Nutrisi Pihak Ketiga** di dalam batas sistem (*system boundary*).

![Use Case Diagram](https://quickchart.io/graphviz?format=png&graph=digraph%20G%20%7B%20rankdir%3DLR%3B%20node%5Bfontname%3DArial%2Cfontsize%3D10%2Cstyle%3Dfilled%5D%3B%20edge%5Bfontname%3DArial%2Cfontsize%3D9%2Ccolor%3D%22%23334155%22%5D%3B%20Klien%5Bshape%3Dbox%2Cstyle%3D%22rounded%2Cfilled%22%2Clabel%3D%22Aktor%3A%20Klien%5Cn%28Trainee%29%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20Pelatih%5Bshape%3Dbox%2Cstyle%3D%22rounded%2Cfilled%22%2Clabel%3D%22Aktor%3A%20Pelatih%5Cn%28Coach%29%22%2Cfillcolor%3D%22%23dbeafe%22%5D%3B%20API%5Bshape%3Dbox%2Cstyle%3D%22rounded%2Cfilled%22%2Clabel%3D%22Aktor%20Sekunder%3A%5CnAPI%20Nutrisi%22%2Cfillcolor%3D%22%23dcfce7%22%5D%3B%20subgraph%20cluster_sys%20%7B%20label%3D%22Sistem%20Pelacakan%20Nutrisi%20Dua%20Platform%22%3B%20style%3Dfilled%3B%20fillcolor%3D%22%23f8fafc%22%3B%20UC1%5Bshape%3Dellipse%2Clabel%3D%22UC-01%3A%20Autentikasi%20%26%20RBAC%22%2Cfillcolor%3D%22%23fef3c7%22%5D%3B%20UC2%5Bshape%3Dellipse%2Clabel%3D%22UC-02%3A%20Menautkan%20Akun%20Pelatih%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC3%5Bshape%3Dellipse%2Clabel%3D%22UC-03%3A%20Mencari%20Data%20Makanan%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC4%5Bshape%3Dellipse%2Clabel%3D%22UC-04%3A%20Mencatat%20Asupan%20Harian%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC5%5Bshape%3Dellipse%2Clabel%3D%22UC-05%3A%20Melihat%20Ringkasan%20Harian%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC6%5Bshape%3Dellipse%2Clabel%3D%22UC-06%3A%20Mengelola%20Daftar%20Klien%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC7%5Bshape%3Dellipse%2Clabel%3D%22UC-07%3A%20Menetapkan%20Target%20Diet%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC8%5Bshape%3Dellipse%2Clabel%3D%22UC-08%3A%20Memantau%20Grafik%20Time-Series%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20UC9%5Bshape%3Dellipse%2Clabel%3D%22UC-09%3A%20Filter%20Peringatan%20Deviasi%22%2Cfillcolor%3D%22%23ffffff%22%5D%3B%20%7D%20Klien-%3EUC1%3B%20Klien-%3EUC2%3B%20Klien-%3EUC3%3B%20Klien-%3EUC4%3B%20Klien-%3EUC5%3B%20Pelatih-%3EUC1%3B%20Pelatih-%3EUC6%3B%20Pelatih-%3EUC7%3B%20Pelatih-%3EUC8%3B%20UC4-%3EUC3%5Bstyle%3Ddashed%2Clabel%3D%22%3C%3Cinclude%3E%3E%22%5D%3B%20UC4-%3EUC1%5Bstyle%3Ddashed%2Clabel%3D%22%3C%3Cinclude%3E%3E%22%5D%3B%20UC8-%3EUC1%5Bstyle%3Ddashed%2Clabel%3D%22%3C%3Cinclude%3E%3E%22%5D%3B%20UC8-%3EUC9%5Bstyle%3Ddashed%2Clabel%3D%22%3C%3Cextend%3E%3E%22%5D%3B%20UC3-%3EAPI%3B%20%7D)

### 5.2 Spesifikasi Skenario Use Case

| Kode | Nama Use Case | Aktor | Kondisi Awal (*Pre-condition*) | Kondisi Akhir (*Post-condition*) |
| :--- | :--- | :--- | :--- | :--- |
| **UC-01** | Autentikasi & Kontrol Akses RBAC | Klien, Pelatih | Pengguna memiliki akun terdaftar pada sistem. | Sistem memberikan token sesi dan mengarahkan ke aplikasi seluler atau dasbor web sesuai peran. |
| **UC-02** | Menautkan Akun ke Pelatih | Klien | Klien memiliki kode undangan (`referral_code`) dari pelatih. | Atribut `coach_id` pada profil klien terisi dan pelatih dapat memantau data klien tersebut. |
| **UC-03** | Mencari Data Makanan | Klien, API Nutrisi | Klien membuka layar pencarian makanan pada aplikasi Flutter. | Sistem menampilkan daftar makanan beserta rincian kalori dan makronutrisi per $100\text{ g}$. |
| **UC-04** | Mencatat Asupan Makanan Harian | Klien | Klien telah memilih item makanan dan memasukkan berat porsi gram. | Catatan makanan tersimpan di basis data dan ringkasan harian klien diperbarui secara otomatis. |
| **UC-06** | Mengelola Daftar Klien Binaan | Pelatih | Pelatih berhasil masuk ke dasbor web Laravel. | Sistem menampilkan daftar seluruh klien binaan beserta status kepatuhan diet terbaru. |
| **UC-07** | Menetapkan Target Kalori & Makronutrisi | Pelatih | Pelatih memilih salah satu klien binaan pada dasbor web. | Target kalori, protein, karbohidrat, dan lemak baru tersimpan dan langsung tampil di aplikasi klien. |
| **UC-08** | Memantau Grafik *Time-Series* & Kepatuhan | Pelatih | Klien memiliki data historis pencatatan makanan harian. | Sistem merender grafik tren asupan kalori dan makronutrisi lintas waktu dibandingkan garis target. |
| **UC-09** | Filter Peringatan Deviasi Target | Pelatih | Pelatih berada pada halaman daftar klien atau analitik. | Sistem menyaring klien yang kekurangan target protein atau mengalami kelebihan kalori harian. |

### 5.3 Analisis User-Centered Design (Pendekatan Berpusat pada Pengguna)
Perancangan sistem ini menerapkan prinsip *User-Centered Design* (UCD) untuk menjawab hambatan utama (*pain points*) dari pengguna aplikasi kompetitor:

1. **Fokus Pengguna Klien (*Trainee*) — Kecepatan dan Kemudahan Pencatatan**
   * **Identifikasi Masalah:** Klien sering berhenti mencatat diet karena antarmuka aplikasi pelacak konvensional terlalu rumit dan mengharuskan pengiriman tangkapan layar (*screenshot*) manual setiap hari kepada pelatih.
   * **Solusi Desain:** Antarmuka aplikasi seluler dirancang minimalis (*mobile-first*) dengan kalkulasi porsi otomatis dan sinkronisasi latar belakang langsung ke dasbor pelatih tanpa perlu ekspor berkas manual.

2. **Fokus Pengguna Pelatih (*Coach*) — Efisiensi Pengawasan Tingkat Makro**
   * **Identifikasi Masalah:** Pelatih yang menangani puluhan klien kesulitan jika harus memeriksa buku harian makanan klien satu per satu setiap hari.
   * **Solusi Desain:** Dasbor web menyajikan agregasi data dalam bentuk grafik deret waktu (*time-series*) serta sistem penanda peringatan otomatis (`[!]`) bagi klien yang meleset dari target makronutrisi atau kalori.