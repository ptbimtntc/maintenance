# Tutorial Penggunaan — Maintenance People Development System

Panduan ini untuk pengguna aplikasi internal Departemen Maintenance PT Bekaert Indonesia. Menu yang tampil di sidebar bisa berbeda-beda antar pengguna, tergantung **role** dan pengaturan dari Administrator.

<!-- hide-in-app:start -->
> **Catatan untuk developer:** dokumen ini harus selalu diperbarui bersama setiap perubahan aplikasi (fitur baru, menu, field, alur, atau perilaku yang berubah). Aturannya ada di [CLAUDE.md](../CLAUDE.md). Catat perubahan di bagian [Riwayat Pembaruan](#riwayat-pembaruan) di bawah.

## Daftar Isi

Di dalam aplikasi, daftar isi dan isi panduan **otomatis disesuaikan dengan akses pengguna yang login** (aturan penanda ada di [CLAUDE.md](../CLAUDE.md)).

- Memulai · Mengenal Tampilan · Role dan Hak Akses · Dashboard
- Panduan Tamu (Guest)
- Task · People & Organization · Competency · Training & Development · Safety · Reliability · Insights & System
- Panduan Administrator · Tanya Jawab & Masalah Umum · Riwayat Pembaruan

<!-- hide-in-app:end -->

---

## Memulai

### Login
1. Buka alamat aplikasi, lalu isi **Email atau NIK** dan **Password**. Tombol **ikon mata** di ujung kanan kolom Password menampilkan teks yang diketik; klik lagi untuk menyembunyikannya. Pastikan tidak ada orang lain yang melihat layar. Tombol yang sama ada di popup **Login** saat Anda sedang masuk sebagai tamu. Password otomatis disembunyikan lagi saat dikirim atau popup ditutup.
2. Klik **Log in**.

**Membuka link dari email** (misalnya notifikasi task): jika Anda belum login, aplikasi menampilkan halaman login lalu, setelah login berhasil, langsung membuka halaman yang dituju. Jika ini login pertama dan Anda diminta mengganti password, setelah password diganti Anda juga langsung diarahkan ke halaman tersebut. Hal yang sama berlaku bila Anda sedang masuk sebagai tamu dan membuka halaman yang memerlukan akun.

Di layar komputer, halaman login terbagi dua: panel PT Bekaert Indonesia (ringkasan modul utama) di kiri dan form login di kanan. Di HP hanya form login yang tampil. Halaman Forgot/Reset Password memakai tampilan yang sama.

Jika email sudah diisi pada data Employee, email tersebut menjadi email akun dan dapat dipakai untuk login maupun menerima notifikasi. Login dengan NIK tetap tersedia.

Dari dalam aplikasi sebagai tamu, tombol **Login** di pojok kanan atas membuka form login melayang (tanpa pindah halaman); lihat *Panduan Tamu*.

Pilihan lain di halaman login:
- **Continue browsing as guest** — masuk sebagai tamu, hanya bisa **melihat** data, tidak bisa mengubah apa pun.
- **Forgot password** — minta tautan reset password lewat email.

<!-- only:not-guest -->
### Login pertama: wajib ganti password
Akun yang dibuat dengan password awal akan langsung diarahkan ke halaman **Change Password**. Sebelum password diganti, hanya halaman itu yang bisa dibuka. Isi password baru, lalu menu lain terbuka.
<!-- /only -->

<!-- only:not-guest -->
### Profile
Buka dari menu pengguna di pojok kanan atas.
- **Informasi profil** — nama, email, dan **foto**. Pilih file JPG/PNG/WebP (maks. 2 MB), lalu **Save**. Centang *Remove current photo* untuk menghapus foto. Foto tampil di menu pengguna pojok kanan atas; bila foto akun belum diunggah, yang dipakai adalah foto data Employee yang terhubung ke akun Anda; tanpa keduanya, yang tampil adalah inisial nama.
<!-- /only -->

<!-- only:not-guest -->
### Change Password
Buka dari menu pengguna di pojok kanan atas → **Change Password**. Isi password saat ini, password baru, dan konfirmasinya, lalu **Save**.
<!-- /only -->

<!-- hide-in-app:start -->
<!-- only:not-guest -->
### Face Login
1. Buka **Profile → Face Login** dari perangkat yang akan dipakai, izinkan akses kamera.
2. Ikuti petunjuk untuk merekam wajah. Perangkat tersebut menjadi *trusted device*.
3. Di halaman login perangkat itu akan muncul tombol **Login with Face**.
4. Untuk berhenti memakainya, pilih opsi nonaktifkan di bagian yang sama.

Face Login yang sama juga dipakai untuk **check-in kehadiran training** (lihat *Kehadiran dengan Face Check-in* di bagian Training & Development, bila menu itu tersedia untuk Anda).
<!-- /only -->
<!-- hide-in-app:end -->

### Melengkapi profil lewat QR / link onboarding
Ada dua cara melengkapi data diri:

- **Link bersama `/my-profile/complete`** (satu link untuk semua orang). Buka link itu, **login** dengan akun Anda, lalu aplikasi otomatis membuka data karyawan milik Anda sendiri. Link ini bisa dibuka kapan saja untuk memperbarui data (mis. nomor HP berubah). Bila muncul pesan *No employee record linked*, akun Anda belum terhubung ke data karyawan: hubungi HR / People Development. Akun tamu tidak bisa memakai link ini.
- **Link onboarding pribadi** (biasanya lewat QR) dari HR, untuk karyawan yang belum punya akun. Buka link itu (tanpa login), lengkapi data, lalu kirim. Link ini hanya bisa dipakai sekali dan punya masa berlaku; bila kedaluwarsa atau tidak ditemukan, minta HR membuat link baru dari profil karyawan.

Di kedua cara, **Email** dan **Phone (WhatsApp)** wajib diisi karena dipakai aplikasi untuk menghubungi Anda. Data lain yang bisa diisi: Gender, Date of Birth, **Date Joined** (tanggal mulai bekerja), dan Technical Background; karyawan bertipe **Apprentice** juga mengisi **Education**. **Technical Background** dipilih antara **ELECTRIC** atau **MECHANIC**. Bila Anda sudah pernah mengunggah foto, foto tersebut tampil di bagian **Photo**; pilih file baru hanya bila ingin menggantinya (pratinjau foto baru langsung muncul). Data jabatan, departemen, dan atasan tetap diatur oleh HR.

---

## Mengenal Tampilan

- **Sidebar kiri** — menu utama dikelompokkan: *Task*, *People & Organization*, *Competency*, *Training & Development*, *Safety*, *Insights & System*. Klik nama grup untuk membuka/menutup (dengan animasi singkat). Hanya satu grup yang terbuka sekaligus: membuka satu grup otomatis menutup grup lainnya. Saat halaman dimuat, grup berisi halaman yang sedang dibuka langsung terbuka. Menu halaman yang sedang dibuka disorot dengan latar kaca berpendar. Di ponsel sidebar tersembunyi dan dibuka dengan tombol menu.
- **Kotak Search menu** — di atas sidebar, untuk mencari menu dengan cepat.
- **Help** — menu di bagian bawah sidebar yang membuka panduan ini langsung di dalam aplikasi, lengkap dengan daftar isi. Isi panduan menyesuaikan akun yang login: hanya fitur yang bisa Anda akses yang ditampilkan.
- **Tombol collapse** — di bawah sidebar, untuk menciutkan sidebar menjadi ikon saja.
- **Top bar** — ikon **lonceng notifikasi** (dengan angka belum dibaca) dan menu pengguna (Profile, Change Password, Logout).
- **Lencana “🔒 View only”** — muncul di halaman daftar bila Anda hanya boleh melihat, tidak boleh mengedit menu itu.
- **Filter, pencarian, dan ekspor** — kebanyakan halaman daftar punya filter, kotak cari, dan tombol ekspor **CSV / XLSX**.
- **Tombol filter melayang** — di halaman daftar, filter ada di balik tombol bulat berikon corong yang melayang di tepi layar (default **kanan atas**):
  - **Klik** tombol untuk membuka panel filter; klik lagi, klik di luar panel, tombol ×, atau Esc untuk menutup. Di ponsel panel muncul dari bawah layar.
  - **Warna:** putih = tidak ada filter aktif; **oranye dengan angka** = ada filter aktif (angka = jumlah filter aktif).
  - **Geser** tombol (tahan lalu seret) untuk memindahkannya; saat dilepas tombol menempel ke tepi kiri/kanan terdekat dan posisinya berlaku di semua halaman. Isi halaman otomatis memberi ruang di sisi tombol agar tidak tertutup. **Klik dua kali** untuk mengembalikannya ke kanan atas.
- **Filter diingat** — filter terakhir di halaman daftar (Employees, Organization Chart, Job Descriptions, Skill Matrix, Competency Gap Analysis, Training Programs, Training Records, Training Calendar, Certificates, Recertification, Development Plans, Overtime, Assessment History, Audit Log, Email Log, Manage Users) disimpan selama sesi login. Saat kembali ke halaman itu dari halaman lain, daftar tampil lagi dengan filter yang sama. Tekan **Reset** di panel filter untuk menghapusnya.
- **Tabel daftar** — baris di bawah kursor disorot dengan garis oranye di kiri. Bila tabel lebih lebar dari layar (misalnya di ponsel), bayangan tipis di tepi kiri/kanan menandakan masih ada kolom yang bisa digeser. Saat isi tabel di-scroll, judul kolom tetap terlihat di atas.
- **Form** — kolom yang sedang diisi diberi garis dan pendar biru muda (cyan). Bila ada isian yang salah setelah menekan simpan, kolom tersebut berwarna merah dengan pesan penjelasan tepat di bawahnya.
- **Tampilan Liquid Glass** — seluruh halaman memakai gaya kaca transparan yang sama: latar bercahaya oranye–cyan, sidebar kaca gelap, serta kartu, tabel, tombol, menu dropdown, dan jendela dialog bergaya kaca. Board LOTOTO diberi bingkai kaca; warna, susunan, dan isi slot di dalamnya tidak berubah.
- **Efek saat kursor diarahkan** (komputer dengan mouse) — menu sidebar dan ikonnya sedikit membesar dengan kilau kaca, tombol di top bar ikut membesar dan berpendar, dan menu terasa tertekan saat diklik. Efek ini tidak memindahkan menu lain. Di layar sentuh efek hover tidak dipakai.
- **Perpindahan halaman** — saat membuka menu lain, sidebar dan top bar tetap diam dan hanya isi halaman yang berganti dengan animasi singkat. Jika halaman butuh waktu untuk dimuat, muncul **garis progres berwarna** tipis di paling atas layar. Animasi hanya ada di Chrome/Edge/Safari versi baru dan mati otomatis bila *reduce motion* aktif di perangkat; di browser lain halaman berpindah seperti biasa.

### Notifikasi
Klik lonceng untuk melihat notifikasi, lalu klik salah satu untuk langsung menuju halaman terkait. Gunakan **mark all as read** untuk menandai semuanya dibaca. Notifikasi yang dikirim antara lain:
- sertifikat yang akan segera kedaluwarsa (untuk pengelola sertifikat dan pemilik sertifikat),
- pengingat sesi training yang akan datang,
- tugas yang ditugaskan kepada Anda atau ada aktivitas baru pada tugas,
- pengumuman News baru,
- permintaan dan persetujuan edit data Overtime.

---

## Role dan Hak Akses

| Role | Cakupan data karyawan | Garis besar kemampuan |
|---|---|---|
| **Administrator** | Semua | Semua fitur, termasuk User Management, Roles, Settings, Audit Log, Email Log |
| **People Development** (HR) | Semua | Melihat seluruh karyawan; mengelola training, sertifikat, dll. sesuai izin |
| **Maintenance Manager** | Diri sendiri + bawahan langsung | Mengelola job description, skill, training, development plan, safety, melihat laporan |
| **Maintenance Supervisor** | Diri sendiri + bawahan langsung | Melihat tim, mencatat overtime tim, menilai kompetensi sesuai izin |
| **Maintenance Staff** | Diri sendiri | Melihat data sendiri; boleh membuat/mengedit Job Description secara default |
| **Guest** | Semua (hanya lihat) | Tidak bisa mengubah apa pun, apa pun pengaturannya |

Dua hal yang perlu dipahami:
1. **Visibilitas data karyawan mengikuti hierarki atasan–bawahan** (satu tingkat). Supervisor/Manager melihat dirinya dan bawahan langsungnya; yang tidak punya bawahan hanya melihat dirinya. Aturan ini sama di semua modul (Employees, Skill Matrix, Gap Analysis, Training Records, Certificates, Development Plans).
2. **Hak edit diatur per pengguna dan per menu** oleh Administrator. Secara default, edit mengikuti izin role-nya; Job Description boleh diedit semua orang. Tanpa hak edit, halaman tampil dengan lencana *View only* dan tombol tambah/ubah/hapus tidak muncul.

Administrator juga dapat **menyembunyikan menu tertentu** dari pengguna tertentu (misalnya menu yang belum siap dipakai). Menu yang disembunyikan juga tidak bisa dibuka lewat URL.

---

## Dashboard

Halaman pertama setelah login. Di bagian atas ada sapaan sesuai waktu (mis. *Good morning, Ade*), tanggal hari ini, dan filter. Menampilkan:
- **Kartu statistik** berisi angka nyata dari database (karyawan, organisasi, skill/kompetensi, training, sertifikat), beberapa dengan grafik kecil (misalnya karyawan Aktif vs Tidak Aktif, status gap kompetensi, distribusi status sertifikat).
- Filter **Year, Business Unit, Employment Type, Employment Source** berjajar selebar header di layar besar. Setiap kartu statistik diberi warna sesuai jenis datanya, dan sedikit terangkat dengan kilau saat kursor diarahkan.
- **Animasi saat di-scroll** — kartu dan grafik muncul bertahap, angka menghitung naik, dan bar memanjang saat bagian itu terlihat di layar. Ini hanya efek tampilan; datanya sama. Jika animasi dimatikan di pengaturan perangkat (*Reduce motion* / *Show animations: off*), dashboard tampil langsung tanpa animasi.
- **Klik kartu** untuk langsung membuka modul terkait. Kartu hanya bisa diklik jika Anda berhak membuka modul tersebut.
- **News** — pengumuman dari Maintenance. Klik berita di carousel untuk membaca lengkap. Halaman berita menampilkan judul di atas gambar, tanggal, penulis, dan perkiraan waktu baca (*min read*). Garis berwarna di atas artikel menunjukkan seberapa jauh Anda sudah membaca. Di bawahnya ada **More news** berisi hingga 3 berita lain yang bisa Anda lihat. Pengumuman yang mensyaratkan konfirmasi harus Anda **konfirmasi sudah dibaca** (lihat bagian News).

---
<!-- only:guest -->
## Panduan Tamu (Guest)

Anda masuk sebagai **tamu**. Akun tamu dipakai bersama dan bersifat **hanya-lihat**:
- Anda dapat melihat data di menu yang tersedia di sidebar, tetapi **tidak dapat menambah, mengubah, atau menghapus** apa pun — apa pun pengaturannya.
- Halaman Profile, Face Login, Task, Shift Comm, dan Project tidak tersedia untuk tamu.
- Gunakan filter, pencarian, dan ekspor di halaman daftar untuk menelusuri data.
- Untuk login ke akun pribadi, klik tombol **Login** di pojok kanan atas: form login muncul melayang di atas halaman, sehingga Anda tidak keluar dari halaman yang sedang dibuka. Setelah berhasil, halaman dimuat ulang dengan akun Anda; bila salah password, pesan error tampil di form dan Anda tetap sebagai tamu.
- Untuk mendapat akun pribadi dengan hak lebih luas, hubungi Administrator atau HR.

---
<!-- /only -->

<!-- only:tasks|shift-comm|projects -->
## Task

<!-- only:tasks -->
### My Task
Papan tugas gaya *planner* (plan → bucket → task).

**Membuat plan**
1. Buka **Task → My Task**, klik **Create Plan**, beri nama.
2. Di dalam plan, tambahkan **bucket** (kolom) sesuai kebutuhan, misalnya *To Do*, *In Progress*, *Done*.

**Membuat dan mengelola task**
1. Tambahkan task ke bucket, lalu klik task untuk membuka detail.
2. Atur judul, deskripsi, penerima tugas (*assignee*), dan tenggat.
3. Tambahkan **checklist** untuk langkah-langkah kecil, lalu centang saat selesai.
4. Pindahkan task antar bucket dengan *drag*, atau centang **complete** bila sudah selesai.

Tugas yang ditugaskan kepada Anda muncul di bagian tugas Anda dan memicu notifikasi. Bila akun Anda belum terhubung ke data karyawan, tugas tidak bisa ditugaskan ke Anda; hubungi Administrator/HR.
<!-- /only -->

<!-- only:shift-comm -->
### Shift Comm
Catatan komunikasi antar-shift (serah terima).
1. Buka **Task → Shift Comm** → tambah entri baru. Saat mengisi **Machine No.**, isian lainnya (Problem, Progress, Construction, Length, Remark) otomatis terisi dari entri terakhir mesin tersebut sebagai nilai awal — silakan ubah bila perlu. Isian yang sudah Anda ketik sendiri tidak ditimpa. Date, Shift, Team, serta pertanyaan Torsion Shaft (dan Estafet Torsion Shaft) tidak ikut disalin dan harus diisi sendiri.
2. Pilih **tim**, **tanggal**, dan **shift**. Tanggal dan shift menjadi bagian dari ID entri sehingga **tidak bisa diubah** setelah dibuat.
3. Masukkan **Machine No.**; kolom **Machine Type** di sampingnya akan terisi otomatis secara read-only berdasarkan nomor/tipe mesin (dapat memilih saran mesin yang tersedia).
4. Isi status dan catatan, lalu simpan.
5. Entri dapat dibuka dan diedit oleh pembuatnya atau Administrator selama umur record (sejak waktu dibuat / created_at) belum melampaui batas waktu toleransi edit (*edit grace period window*). Parameter batas waktu ini dapat dikonfigurasi secara fleksibel dalam satuan jam melalui **Master Data → Shift Comm Parameters** (default: 24 jam). Jika umur record telah melampaui batas tersebut, tombol **Edit** akan otomatis disembunyikan dan akses update diblokir. Di kolom **Actions** setiap baris tersedia ikon 👁 *View*, ✏ *Edit* (bila masih boleh diedit), dan 🗑 *Delete*. Tombol **Delete** (ikon tempat sampah di setiap baris daftar, dan tombol di halaman detail) muncul untuk pembuat entri selama umur record belum melampaui batas waktu hapus (*delete grace period*), yang juga dapat diatur di **Master Data → Shift Comm Parameters** (default: 24 jam). Setelah lewat, tombol Delete tidak muncul lagi. Administrator selalu dapat menghapus entri kapan pun.
6. Filter **Shift**, **Torsion Shaft**, dan **Estafet Torsion Shaft** bisa memilih lebih dari satu nilai sekaligus. Di layar komputer, tabel daftar muat selebar layar tanpa perlu digeser kiri-kanan; kolom Date dan Shift ditampilkan bertumpuk, No. Mesin dan Machine Type digabung dalam kolom **Machine**, serta kolom **Progress** menampilkan progres tiap entri langsung pada tabel. Teks Problem, Progress, dan Construction yang panjang dipotong 2 baris (arahkan kursor ke teks untuk melihat lengkapnya); pada halaman detail, Construction membungkus ke baris berikutnya agar tidak bertumpuk dengan Length. Di layar kecil (HP), tabel tetap bisa digeser ke samping.
7. Pengguna dengan peran **Administrator** memiliki akses khusus untuk melakukan **Export XLSX** (mengunduh data sesuai filter aktif) dan **Import XLSX** (mengunggah/memperbarui data Shift Comm melalui file Excel). Tombol aksi dan modal impor disembunyikan untuk peran selain Administrator.
8. Bila ada mesin dengan problem Torsion Shaft berulang (ambang batas kejadian dan rentang rolling days dapat diatur dinamis di Master Data, default: minimal 4 kali dalam rentang rolling 7 hari terakhir), bar notifikasi peringatan muncul tepat di atas kontrol filter sebagai komponen dropdown overlay. Ketika diklik, panel rincian terbuka melayang di atas konten (overlay) tanpa menggeser tata letak halaman. Di dalamnya, pesan utama menampilkan peringatan umum dan daftar setiap nomor mesin yang bermasalah disertai rentang tanggal kejadian aktualnya masing-masing ([Tanggal Awal] s/d [Tanggal Akhir]). Setiap nomor mesin dapat diklik untuk langsung menyaring dan menampilkan rincian record laporan problem mesin tersebut pada tabel utama Shift Comm (dengan filter nomor mesin dan kategori Torsion Shaft aktif). Komponen ini otomatis tersembunyi jika tidak ada problem berulang.
<!-- /only -->

<!-- only:projects -->
### Project
Penjadwalan proyek dengan tampilan mirip **Microsoft Project**: tabel task di kiri dan **Gantt chart** di kanan.

Panduan langkah demi langkah juga tersedia langsung di halaman ini: klik tombol **Panduan** di samping **+ New Project** atau di toolbar halaman Gantt. Panel ini berisi tab *Membuat Project*, *Mengisi Task*, *Subtask & Urutan*, *Membaca Gantt*, *Visibilitas & Akses*, serta *Tips & FAQ*, dan terbuka otomatis saat Anda pertama kali membuka menu Project.

**Membuat project**
1. Buka **Task → Project**, klik **+ New Project**, isi nama (dan deskripsi bila perlu).
2. Pilih **siapa yang boleh melihat** project:
   - **Only me**: hanya Anda (ditambah editor yang Anda tambahkan).
   - **Selected people**: centang **My superiors** (atasan langsung Anda dan seluruh atasan di atasnya), dan/atau **My team** (bawahan langsung Anda). Pilihan **My team** hanya muncul bila Anda memiliki bawahan, dan minimal satu pilihan harus dicentang.
   - **Everyone**: semua pengguna yang login (kecuali tamu).
3. Daftar project dibagi menjadi **My projects** dan **Shared with me**, lengkap dengan tanggal mulai/selesai, jumlah task, dan rata-rata progres.

Atasan dan bawahan dibaca dari isian **Supervisor** di data karyawan. Bila akun Anda belum terhubung ke data karyawan, pilihan atasan/tim tidak berlaku; hubungi Administrator/HR.

**Mengisi jadwal**
1. Klik **+ Task** atau **◆ Milestone**, lalu isi nama, **Start**, **Finish**, **% Complete**, **Resource (PIC)**, **Summary task (parent)**, **Predecessor**, dan catatan. Milestone hanya memiliki satu tanggal dan tampil sebagai belah ketupat.
2. Bila sebuah task sedang dipilih, task baru otomatis dimulai sehari setelah task terpilih selesai, dengan task terpilih sebagai predecessor-nya.
3. Klik baris untuk memilihnya, **klik dua kali** (di tabel atau di bar Gantt) untuk membuka **Task Information** dan mengedit atau menghapus task.
4. Saat ada task terpilih, tombol di toolbar dapat dipakai untuk:
   - **+ Subtask**: menambah subtask di bawahnya,
   - **⇤ / ⇥**: outdent / indent (menjadikannya subtask dari task di atasnya),
   - **↑ / ↓**: memindah urutan task.
5. Task yang memiliki subtask menjadi **summary task** (huruf tebal, bar hitam). Tanggal dan % progresnya dihitung otomatis dari subtask (progres dibobot dengan durasi). Klik ▸/▾ untuk menciutkan atau membuka subtask. Menghapus summary task ikut menghapus seluruh subtask-nya.
6. Predecessor bertipe *finish-to-start* dan digambar sebagai panah di Gantt. Tanggal task **tidak** bergeser otomatis bila predecessor berubah, jadi sesuaikan secara manual.

**Gantt chart**
- Pilih skala waktu **Day / Week / Month**. Tombol **Today** menggulir ke hari ini (garis merah).
- Bar biru menunjukkan durasi task; bagian yang lebih gelap menunjukkan % selesai. Nama PIC tampil di samping bar. Pada skala Day, akhir pekan diberi warna abu-abu.
- Lebar tabel kiri dapat diubah dengan menarik sudut kanan bawahnya.

**Pengingat due date (email)**
- Setiap pagi pukul 07.00, **pemilik project** menerima email (dan notifikasi di ikon lonceng) berisi daftar task yang progresnya belum 100% dan due date-nya **besok (H-1)** atau **hari ini (H)**. Semua task dari project yang Anda miliki digabung dalam satu email per hari.
- Yang dihitung hanya task biasa (bukan summary task). Pengingat dikirim sekali untuk H-1 dan sekali untuk hari H. Bila tanggal selesai task diubah, pengingat dikirim lagi sesuai tanggal yang baru.
- Task yang sudah 100% tidak diingatkan. Editor dan PIC tidak menerima email ini, hanya pemilik project.

**Hak akses**
- **Pemilik** project dan **Administrator** dapat mengubah pengaturan (**Settings**: nama, visibilitas, editor) dan menghapus project.
- **Editor** (pengguna yang ditambahkan pemilik di **Settings → Editors**) dapat menambah, mengubah, dan menghapus task, dan selalu bisa membuka project apa pun visibilitasnya.
- Pengguna lain yang dapat melihat project hanya bisa membaca.
- Administrator dapat melihat semua project.
<!-- /only -->

---
<!-- /only -->
<!-- only:employees|organization-chart|qr-codes|plant-manager|overtime -->
## People & Organization

<!-- only:employees -->
### Employees (Database Karyawan)
**Melihat dan mencari**
- Ada dua tampilan, dipilih lewat tombol **Gallery | Table** di kiri atas. Filter yang sedang aktif tetap berlaku saat berpindah tampilan.
  - **Gallery** (default) — kartu foto karyawan bertumpuk dalam 3D. **Scroll ke bawah/atas** untuk menggeser kartu satu per satu; nama, NIK, dan posisi kartu yang sedang di depan tampil di bawah, beserta urutannya (mis. *07 / 28*). Arahkan kursor ke kartu untuk melihat **NIK serta nama**. **Klik sekali** kartu mana pun (depan, tengah, atau belakang) untuk memperbesarnya di tempat; **klik sekali lagi** untuk membuka profil karyawan. Klik di luar kartu atau tekan Esc untuk mengembalikan ukurannya. Gallery menampilkan semua karyawan hasil filter (maksimal 500 — gunakan filter atau tampilan Table untuk sisanya). Jika animasi dimatikan di perangkat (*reduce motion*), Gallery tampil sebagai grid foto biasa.
  - **Table** — daftar berhalaman seperti sebelumnya.
- Tampilan Table menampilkan Foto, NIK, Nama, Supervisor, Posisi, Skill Position, dan Shift. Foto ditampilkan langsung oleh aplikasi (juga di detail Employee, bagan organisasi, Task, dan halaman verifikasi sertifikat); bila file foto belum ada atau tidak dapat dimuat, tampil inisial nama (bukan gambar rusak). Pada form tambah/ubah Employee, foto yang baru dipilih langsung tampil sebagai pratinjau sebelum disimpan.
- Cari berdasarkan NIK atau nama.
- **Profil karyawan** dibuka dengan header bergaya galeri: foto besar, NIK, status kepegawaian, posisi, dan ringkasan Skill Position, Business Unit, Supervisor, serta Shift.
  - Tombol **Certificate QR** di bawah header membuka QR verifikasi sertifikat (beserta link dan **Copy Link**) dalam jendela melayang.
  - Tombol **Onboarding** (khusus yang boleh mengedit karyawan) membuka QR/link onboarding dalam jendela melayang; titik hijau berarti link masih aktif. Setelah **Generate** link baru, jendela ini langsung terbuka dengan QR yang baru.
  - Bagian profil (Overview, Job Description, Skills & Competencies, dst.) dipilih lewat tombol tab di atas isi profil.
- **Kotak cari** NIK/nama selalu tampil di atas Gallery/Table. Tekan **Enter** untuk mencari (filter lain yang sedang dipilih ikut diterapkan).
- **Tombol filter melayang** (ikon corong bulat di tepi layar, berlaku untuk tampilan Gallery maupun Table):
  - **Klik** untuk membuka panel filter di sampingnya; klik lagi, klik di luar panel, tombol ×, atau Esc untuk menutup. Di ponsel panel muncul dari bawah layar.
  - Isi filter: Business Unit, Employment Type, Employment Source, Employment Status (default **Active**), Supervisor, Shift, Department, Maintenance Area, Maintenance Team, Position, Skill Position, Workforce Category, dan Gender — semuanya bisa memilih lebih dari satu nilai. Tekan **Apply** untuk menerapkan; **Reset** mengembalikan ke awal.
  - Selama panel terbuka, klik tombol filter sekali lagi untuk menutupnya. Menggeser tombol tidak membuka panel.
  - **Warna tombol:** putih = tidak ada filter aktif; **oranye dengan angka** = ada filter aktif (angka = jumlah filter aktif, termasuk Status default *Active*).
  - **Geser** tombol (tahan lalu seret, dengan mouse atau jari) untuk memindahkannya; saat dilepas tombol menempel ke tepi **kiri atau kanan** terdekat. Posisinya diingat di browser untuk kunjungan berikutnya. **Klik dua kali** tombol untuk mengembalikannya ke posisi awal (**kanan atas**).
- **Filter diingat:** pencarian, filter, tampilan (Gallery/Table), dan halaman tabel yang terakhir dipakai disimpan selama sesi login. Saat Anda membuka profil karyawan lalu kembali ke Employees (lewat tombol Back, sidebar, atau link lain), daftar tampil lagi dengan filter yang sama. Tekan **Reset** di panel filter untuk menghapusnya.

<!-- only:edit:employees -->
**Menambah karyawan**
1. Klik **Add Employee**, isi formulir, simpan.
2. Anda juga bisa **impor** banyak karyawan sekaligus lewat fitur import.
3. Akun login untuk karyawan baru **dibuat otomatis** saat disimpan: username dan password awal memakai NIK, role ditentukan dari posisi karyawan, dan akun wajib mengganti password saat login pertama. Jika NIK/email tersebut sudah dipakai akun lain, pembuatan otomatis dilewati — hubungkan manual lewat User Management.

**Menghapus** — di tampilan **Table**, centang beberapa baris lalu **Delete Selected**. Setiap baris diperiksa haknya satu per satu.
<!-- /only -->

**Profil karyawan** (klik nama) memakai tab:
- **Overview** — foto, Business Unit, Skill Position, Employment Source, klasifikasi Blue Collar / White Collar Management, dan data lain.
- **Job Description**, **Skills**, **Training**, **Certificates**, **Development Plans** — ringkasan modul terkait untuk karyawan itu.
<!-- only:edit:employees -->
- Tombol untuk membuat ulang **link onboarding** karyawan.
<!-- /only -->

> “Manager” tidak diisi manual; ditentukan otomatis dari rantai supervisor.
<!-- /only -->

<!-- only:organization-chart -->
### Organization Chart
Bagan organisasi berbasis foto dari hierarki supervisor. Ada tiga tampilan lewat tombol **Gallery | Chart | Wall** di kiri atas (filter tetap berlaku):

**Gallery** (default) — menjelajah organisasi satu tim per halaman:
- Di atas ada **kartu pemimpin** tim yang sedang dibuka (foto, nama, NIK, posisi, jumlah anggota langsung, dan jumlah Mechanic/Electric), beserta jalur atasannya (mis. *Organization › Manager › Supervisor*). Klik nama di jalur itu atau **Up one level** untuk naik.
- Di bawahnya, strip **Sub-teams** menampilkan setiap anggota yang memimpin tim sendiri, lengkap dengan foto kecil beberapa anggotanya, sisa jumlahnya (mis. *+8*), dan lencana **Team n**. Klik kartunya untuk membuka tim tersebut.
- Anggota tim tampil sebagai kartu foto 3D yang bergeser saat di-scroll. Arahkan kursor ke kartu mana pun (juga kartu di belakang tumpukan) untuk melihat **NIK, nama, posisi, shift, dan masa kerja** (bulan/tahun bergabung) di keterangan bawah.
- Klik sekali untuk memperbesar kartu, klik lagi untuk membukanya. Kartu dengan lencana oranye **Team n** adalah orang yang memimpin tim sendiri — kartu ini **membuka timnya**. Kartu lain membuka profil karyawan; **Open profile** membuka profil pemimpin.
- Garis warna di atas kartu: **biru** = Blue Collar, **abu-abu** = White Collar Management, **pink** = Internship.
- Legenda di atas galeri berupa tombol berisi jumlah orang: **Blue Collar**, **White Collar Mgmt**, **Internship**, **Mechanic**, **Electric** (hanya kelompok yang ada di tim itu). Klik salah satu untuk **menyorot** kartu kelompok tersebut; kartu lain meredup. Klik lagi untuk mematikan sorotan.
- Mencari nama/NIK menampilkan karyawan yang cocok sebagai galeri; **Clear search** untuk kembali.

**Wall** — untuk dipasang di TV/layar besar:
- Setiap tim tampil sebagai satu slide: pemimpin di atas (foto, nama, NIK, posisi, jumlah anggota), lalu foto semua anggotanya dalam bentuk mozaik yang ukurannya menyesuaikan agar satu tim muat di satu layar. Garis warna di foto sama seperti di Gallery.
- Urutan tim mengikuti bagan, dari atas ke bawah. Yang tampil hanya tim yang lolos filter dan boleh Anda lihat.
- **‹ / ›** (atau tombol panah kiri/kanan di keyboard) untuk pindah tim; **Play / Pause** (atau Spasi) untuk berganti otomatis. Pilih jeda di **Every** (10, 20, 30, atau 60 detik); pilihan ini diingat di perangkat itu.
- **TV mode** membuat tampilan memenuhi layar dan langsung mulai berganti otomatis. Tombol-tombol hilang bila mouse tidak bergerak selama 3 detik, dan layar dijaga tetap menyala selama diputar (bila browser mengizinkan). Tekan **Esc** atau **Exit TV mode** untuk keluar.
- Data tidak diperbarui otomatis: muat ulang halaman untuk melihat perubahan terbaru.

**Chart** — bagan pohon lengkap:
- **Export** (tombol oranye di pojok kanan atas bagan) mengunduh bagan dalam format **PNG**, **JPG**, **PDF** (satu halaman seukuran bagan), **SVG** (vektor), atau **Word (.docx)** (gambar bagan di halaman pertama, lalu daftar hierarki bernomor berisi nama, NIK, jabatan, foto bila ada, dan nama atasan).
  - Isinya **sesuai filter yang sedang aktif** (filter tertulis di bagian atas file) dan hak lihat Anda. Tim yang sedang ditutup ikut dimasukkan; setelah selesai, bagan kembali seperti semula.
  - File dibuat di perangkat Anda sendiri. Pada bagan yang sangat besar, resolusi PNG/JPG/PDF bisa diturunkan otomatis (ada keterangannya); gunakan SVG untuk hasil paling tajam.
  - File memuat nama, NIK, jabatan, dan foto karyawan — bagikan hanya kepada yang berhak.
- Saat dibuka, bagan otomatis **disesuaikan dengan ruang layar yang terlihat**. Tombol di pojok kanan atas bagan: **−** / **+** untuk memperkecil dan memperbesar, **Reset** untuk kembali ke 100%, dan **Fit to screen** untuk menggulir ke bagan lalu menyesuaikannya dengan seluruh tinggi layar.
- Untuk bergeser, **seret area kosong** dengan mouse, pakai scrollbar, atau geser dengan jari di layar sentuh.
- Agar teks tidak terlalu kecil, penyesuaian otomatis berhenti di **40%**. Bila bagan masih lebih besar dari layar (misalnya setelah **Expand all**), muncul keterangan di bawah bagan: geser, atau perkecil manual dengan **−**.
- Tiap kotak menampilkan foto/inisial, NIK, nama, dan Skill Position.
- **Biru** = Blue Collar, **putih** = White Collar Management.
- Filter berdasarkan Business Unit, Department, Employment Type, **Maintenance Area**, **Maintenance Team**, **Position**, dan **Shift**; legenda menampilkan jumlah tenaga kerja.
- Tim teknisi menampilkan jumlah per trade.
- Cakupan yang terlihat mengikuti hierarki (HR/Admin melihat seluruh perusahaan).
<!-- /only -->

<!-- only:qr-codes -->
### QR Codes
Menampilkan QR verifikasi sertifikat untuk tiap karyawan (cocok untuk badge).
- **Download PNG** atau **Print This Page**.
- QR membuka halaman publik verifikasi sertifikat karyawan tersebut (tanpa login).
- Keterangan, kotak cari, tombol, dan Base URL berada dalam satu panel kaca. Di layar komputer yang cukup tinggi, panel ini tetap menempel di atas saat daftar QR di-scroll.
- **Base URL** yang dipakai di QR hanya bisa diubah Administrator.
<!-- /only -->

<!-- only:plant-manager -->
### Plant Manager
Plant Manager (pemimpin tertinggi) **tidak muncul** di daftar Employees maupun total karyawan; datanya hanya dikelola di halaman ini. Isi data lalu **Save Changes**.
<!-- /only -->

<!-- only:pm-motor-vacuum -->
### PM Motor Vacuum
Gunakan **Reliability → PM MOTOR VACUUM** untuk memantau motor vacuum dan siklus PM 30 minggu. Pencarian No. Motor memakai nomor motor persis seperti tersimpan di database, tanpa penambahan prefix. No. Mesin hanya sebagai lokasi tetap motor; nomor ini tidak dapat diubah melalui import, form pertukaran, atau instalasi kembali. Status PM hanya **HOLD**, **OPEN**, atau **MISS**.

Pada motor berstatus **HOLD**, tersedia tombol **Emergency Motor Replacement** untuk mengganti motor yang rusak sebelum jadwal PM H-14. Setelah diklik, penggunaan mengikuti tahapan PM reguler: pilih motor SPARE, isi tanggal pelepasan dan instalasi, serta Order Number emergency maksimal 10 digit angka. Setelah transaksi dikonfirmasi, isi checklist PM beserta Remarks, input part replacement beserta kuantitas dan biaya, lalu tekan **Selesaikan PM &amp; Simpan Checklist**. Motor lama menjadi SPARE, motor pengganti menjadi RUNNING pada mesin asal, siklus PM motor pengganti dimulai berdasarkan tanggal penyelesaiannya, dan histori emergency beserta checklist serta part replacement dapat dibuka kembali. Transaksi emergency tetap tercatat terpisah dari PM reguler dan tidak mengubah jadwal PM motor lain maupun memajukan status HOLD menjadi OPEN.

Setelah **Simpan Pertukaran &amp; Mulai PM** atau **Konfirmasi Emergency Replacement** diklik, pengguna dapat menekan **Cancel PM** selama proses PM masih berstatus sedang berjalan. Pembatalan mengembalikan motor lama dan motor SPARE beserta status, lokasi, Last PM Date, dan Next PM Date ke kondisi sebelum pertukaran; transaksi serta catatan pertukaran yang baru saja dibuat dibatalkan. Cancel PM tidak tersedia setelah proses PM diselesaikan.

**Memulai pertukaran PM**
1. Klik motor lama yang berstatus OPEN atau MISS dan memiliki nomor mesin.
2. Sistem menampilkan nomor motor lama, nomor mesin asal, pilihan motor SPARE, tanggal pelepasan, tanggal instalasi spare, serta Order Number yang wajib diisi.
3. Pilih motor SPARE pengganti. Motor lama berpindah ke lokasi SPARE 1 sampai SPARE 5 sesuai slot motor pengganti, berstatus SPARE, dan data Last/Next PM serta status/remaining PM-nya dikosongkan. Motor SPARE dipasang pada mesin asal dengan status RUNNING dan informasi siklus PM-nya dipertahankan atau dimulai sesuai tanggal instalasi.
4. Isi Preventive Maintenance Checklist pada halaman detail. Checklist dan Part Replacement disimpan sebagai milik motor SPARE yang dipasang, dengan ID transaksi PM dan Order Number yang sama. Order Number wajib tepat 8 digit angka, baik saat diketik maupun disimpan.
5. Centang atau lepaskan kotak Clean, Check, Lub., dan Repl. sesuai item. Isi kolom **Remarks** setelah Repl untuk catatan setiap item; Remarks disimpan pada histori cycle PM tersebut dan dapat dilihat kembali di detail histori PM. Posisi halaman tetap stabil saat checklist diisi berurutan sampai item terakhir.

Admin mengelola motor, checklist, part, harga, dan retensi melalui satu menu **Reliability → Master Data**. Gunakan tab **Master Database Motor Vacuum** untuk menambah, mengedit, dan menghapus motor yang belum memiliki histori; motor dengan histori PM/instalasi tidak dihapus fisik agar riwayat tetap aman. Perubahan motor otomatis tampil di PM MOTOR VACUUM. Tab ini menyediakan **Export Motor XLSX** untuk seluruh master motor dan **Preview Import XLSX** untuk penambahan/perbaruan massal. Kolom import adalah No. Motor Vacuum, Lokasi Pemasangan, Status Motor, Last PM Date, dan Next PM Date. Upload hanya menampilkan preview; data baru/disimpan setelah dikonfirmasi. Baris duplikat, status/lokasi tidak valid, konflik lokasi RUNNING, dan perubahan motor dengan PM aktif ditolak. Import tidak menghapus atau mengubah histori PM, checklist, pertukaran, maupun instalasi lama. Tab **Master Checklist PM** tetap menyediakan pengelolaan item checklist, sedangkan tab **Master Part & Harga** dan **Pengaturan Retensi Checklist** tetap tersedia. Admin dapat mengekspor Master Checklist dan Master Part & Harga ke Excel. Menu ini hanya dapat dibuka Admin; Staff tetap dapat menggunakan PM MOTOR VACUUM tetapi tidak dapat mengelola Master Data.

Histori motor lama dan motor spare tetap terpisah dan dapat dibuka dari Detail Motor maupun menu Histori. Setelah transaksi dibuat, identitas motor lama dan motor spare tidak saling menimpa; histori PM, checklist, part replacement, dan instalasi sebelumnya tetap tersimpan.
<!-- /only -->

<!-- only:pm-cb-bfold-inspection -->
### PM C&B Inspection (Belt LL BFOLD — 36 Week)
Gunakan **Reliability → PM C&B Inspection** untuk inspeksi seluruh mesin pada satu siklus global setiap 36 minggu. Siklus pertama dimulai **4 Juli 2027**; sebelum tanggal itu dashboard menampilkan jadwal, bukan siklus berjalan. Saat siklus dimulai, seluruh mesin di Master Database Mesin Belt LL BFOLD didaftarkan dengan status **OPEN**. Siklus berjalan dan **Histori / Arsip** dipisahkan; pilih siklus, No. Mesin, status, dan sorting untuk menyaring daftar. **Export Excel** mengikuti filter yang sedang aktif. Status diurutkan **OPEN** lebih dahulu, lalu **FINISHED**.

Klik **Action** pada mesin OPEN. Form menampilkan PIC Action dan tanggal inspeksi, kondisi Belt, empat input frekuensi tension, kondisi Timing Pulley, kondisi Bearing Adjuster, Order Number, dan Action Note. Setiap item memiliki nilai **Before** dan **After**. Standar frekuensi yang belum diisi akan tampil sebagai **Belum tersedia**—gunakan nilai dari SOP, bukan perkiraan. Setelah disimpan, status menjadi FINISHED; **Detail** dapat dibuka kembali dan data tetap tersimpan pada siklusnya.

<!-- only:admin -->
Admin mengelola mesin, tipe, belt, satuan dan standar tension, serta item/opsi inspeksi pada tab **PM C&B Inspection** di **Reliability → Master Data**. Tab ini menambah pengelolaan PM C&B pada halaman Master Data Reliability yang sudah ada; data PM C&B tetap disimpan terpisah dari master Motor Vacuum, checklist, dan part agar tidak saling mengubah. Di bagian Master Database Mesin tersedia **Export XLSX** dan **Preview Import**. Gunakan hasil export sebagai template; pertahankan semua kolom. Import mengenali **No. Mesin** sebagai kunci: nomor yang sudah ada diperbarui, nomor baru ditambahkan. Periksa preview dan pilih **Konfirmasi & Simpan**; baris duplikat atau nilai tension yang bukan angka nol atau lebih harus diperbaiki dan tidak bisa dikonfirmasi. Import tidak menghapus mesin yang tidak ada di file. Perubahan master berlaku untuk siklus mendatang dan tidak mengubah snapshot siklus/inspeksi lama. Hapus mesin hanya mengeluarkannya dari pendaftaran siklus berikutnya. Nilai standar tension boleh dibiarkan kosong sampai referensi SOP tersedia.
<!-- /only -->
<!-- /only -->

<!-- only:overtime -->
### Overtime
Pencatatan lembur oleh atasan untuk bawahan langsungnya.

**Mencatat lembur (Supervisor)**
1. Buka **Overtime → Create**.
2. Pilih karyawan (hanya bawahan langsung), isi waktu mulai dan selesai (selesai harus setelah mulai), **remarks** wajib, dan **jenis kompensasi**.
3. Simpan. Entri akan **terkunci**.

**Mengubah entri terkunci**
1. Pemilik entri klik **Request Edit** dan mengajukan alasan (*Submit Request*).
2. Pengelola Overtime menyetujui (**Approve**) atau menolak (**Reject**) di daftar *Awaiting approval*.
3. Jika disetujui, entri dapat diedit lalu otomatis terkunci kembali.

**Pengelola Overtime**
- Filter: **cari karyawan**, **Supervisor**, **Status Submission**, **Approval Status** (*Locked*, *Edit Requested*, *Edit Approved*), dan rentang **tanggal lembur**. Filter pilihan bisa memilih lebih dari satu nilai sekaligus.
- Grafik *Overtime Trend* 6 bulan terakhir.
- **Export Selected (.xlsx)** dan **Mark Selected as Submitted to HR**. Tanpa pilihan, tombol memproses semua entri yang belum diserahkan.
<!-- /only -->

---
<!-- /only -->
<!-- only:job-descriptions|skills|skill-matrix|competency-gap -->
## Competency

<!-- only:job-descriptions -->
### Job Descriptions
Alur versi: **Draft → Pending Review → Active → Archived**.
1. **Create** job description untuk sebuah posisi (default semua orang boleh membuat dan mengedit draft).
2. **Submit for Review** setelah selesai.
3. **Approve** oleh Administrator/Manager (hanya role tersebut yang boleh menyetujui).
4. Untuk mengubah yang sudah aktif, gunakan **New Revision** — riwayat versi tidak ditimpa.
5. **Archive** versi yang tidak dipakai lagi.

Job description aktif tampil di tab *Job Description* pada profil karyawan.

Filter daftar: **cari judul**, **Position**, **Status**, dan **Department** (departemen posisi).
<!-- /only -->

<!-- only:skills -->
### Skills & Competencies
Halaman landing berisi:
- **Skill Catalog** — daftar skill, bisa impor/ekspor (tersedia template).
- **Position Defaults** — skill bawaan per posisi.
- **Positions / Requirements** — skill dan level yang disyaratkan tiap posisi (tambah/hapus, impor/ekspor).
- **Skill Checklist** karyawan — dari profil karyawan, centang skill yang dikuasai.

**Skill assessment** dicatat dari profil karyawan (tab Skills): pilih skill dan level. Riwayat **tidak pernah ditimpa**; level saat ini adalah penilaian terbaru. Skill yang belum dinilai ditampilkan sebagai *not assessed* — tidak dianggap memenuhi syarat.
<!-- /only -->

<!-- only:skill-matrix -->
### Skill Matrix
Matriks karyawan × skill yang membandingkan level saat ini dengan level yang disyaratkan.
- **Gap = required − current.**
- Filter berdasarkan cari karyawan, area, tim, posisi, kategori skill, **Business Unit**, **Department**, **Shift**, dan **Supervisor** — tiap filter pilihan bisa memilih lebih dari satu nilai sekaligus.
- Status per karyawan: *Meets*, *Development Required*, *Assessment Incomplete*, *No Requirements Defined*.
<!-- /only -->

<!-- only:competency-gap -->
### Competency Gap Analysis
Rangkuman gap tingkat departemen: skill dengan gap terbesar, posisi dan area yang paling butuh pengembangan, daftar karyawan yang punya gap, serta **saran training** (hanya saran, bukan keputusan yang disetujui).

Filter: **cari karyawan**, Business Unit, Department, Maintenance Area, Maintenance Team, Position, dan **Gap Status** (*Has gap*, *Assessment incomplete*, *Meets requirements*) — semuanya bisa memilih lebih dari satu nilai, dan seluruh angka di halaman mengikuti filter.
<!-- /only -->

---
<!-- /only -->
<!-- only:training-management|training-calendar|training-records|certificates|recertification|signatories|development-plans -->
## Training & Development

<!-- only:training-management -->
### Training Management
**Program** — buat program training: kategori, tipe, penyedia, biaya, durasi, dan skill terkait. Daftar program bisa difilter: **cari judul/kode**, Category, Status, **Training Type**, **Internal/External**, dan **Provider**.

**Sesi (jadwal)**
1. Buka program → **Create Session**; isi tanggal (selesai tidak boleh sebelum mulai) dan kapasitas maksimum.
2. Di halaman sesi, **tambah peserta** dan catat **kehadiran** tiap peserta. Jumlah peserta dibatasi kapasitas.

**Kuis**
- Pada program, kelola **bank soal** (tambah soal, impor/ekspor).
- Peserta mengerjakan kuis, dan skor tercatat. Pengelola dapat melihat jawaban peserta dan **mereset** kuis seorang peserta.
<!-- /only -->

<!-- only:training-management -->
### Kehadiran dengan Face Check-in
1. Buka halaman sesi → **Check-in**, lalu **Start Check-in** (biarkan terbuka di perangkat di lokasi training).
2. Setiap peserta menghadap kamera bergantian; wajah yang cocok otomatis ditandai **hadir**.
3. Peserta yang belum mendaftarkan Face Login atau tidak dikenali ditandai hadir **manual** dari halaman sesi.
<!-- /only -->

<!-- only:training-calendar|training-records -->
### Mengerjakan Kuis Training
Bila sesi training yang Anda ikuti punya kuis, Anda akan mengerjakannya sebagai peserta. Skor Anda tercatat; bila perlu diulang, pengelola training dapat mereset kuis Anda.
<!-- /only -->

<!-- only:training-calendar -->
### Training Calendar
Melihat jadwal dalam dua tampilan: **list** dan **grid bulanan** (navigasi antar bulan). Filter: Status, **Program**, **Training Category**, **Location**, dan **nama trainer**.
<!-- /only -->

<!-- only:training-records -->
### Training Records
Riwayat training per karyawan: program, tanggal, jam, kehadiran/status, skor/hasil, level kompetensi sebelum–sesudah, dan referensi sertifikat. Ada indeks global yang bisa dicari, difilter (**cari karyawan**, **Completion Status**, **Program**, **Training Category**, **Maintenance Team**, dan rentang **tanggal training**), impor, dan ekspor. Total jam training tampil di profil karyawan.
<!-- /only -->

<!-- only:certificates -->
### Certificates
- **Menambah** — dari profil karyawan (tab Certificates) atau impor massal. Isi tipe, nomor, penerbit, tanggal terbit dan kedaluwarsa, lalu unggah file (**PDF/JPG/PNG, maks 5 MB**). File disimpan privat dan hanya bisa diunduh lewat aplikasi oleh pihak yang berhak.
- **Status** dihitung otomatis dari tanggal kedaluwarsa: *Valid*, *Expiring Soon*, *Expired*, *No Expiry*, *Pending Verification*. Sertifikat yang sekadar diunggah tidak otomatis dianggap valid.
- Filter: **cari karyawan**, **Certificate Type**, **Status**, **Maintenance Team**, **Department**, dan rentang **tanggal kedaluwarsa** (From/Until). Filter pilihan bisa memilih lebih dari satu nilai sekaligus.
- **Verifikasi publik** — halaman publik (tanpa login) untuk memverifikasi sertifikat lewat QR.
<!-- /only -->

<!-- only:recertification -->
### Recertification
Daftar sertifikat yang perlu diperbarui. Pilih rentang waktu (termasuk *Already overdue* dan *All certificates with an expiry date*), lihat *Days Remaining*, buka sertifikat, dan **Export XLSX**. Filter: **cari karyawan**, **Maintenance Team**, **Department**, dan **Certificate Type**. Status sertifikat dipilih lewat rentang waktu di atas (30/60/90 hari, *Already overdue*, *All*).
<!-- /only -->

<!-- only:signatories -->
### Signatories
Daftar penandatangan yang dipakai pada sertifikat. Tambah/ubah lewat formulir di menu ini.
<!-- /only -->

<!-- only:development-plans -->
### Development Plans
Rencana pengembangan per karyawan: tujuan, gap kompetensi terkait, level saat ini vs target, jenis aksi (training formal, OJT, coaching, mentoring, job rotation, self-learning, practical assessment, cross-training, sertifikasi), mentor, rekomendasi program, prioritas, status, progres, dan catatan manajer/karyawan. Dibuat dari profil karyawan atau halaman indeks. Filter di halaman indeks: **cari karyawan**, **Status**, **Priority**, **Development Action** (jenis aksi), **Mentor**, dan **Maintenance Team** — filter pilihan bisa memilih lebih dari satu nilai sekaligus.
<!-- /only -->

---
<!-- /only -->
<!-- only:lototo -->
## Safety

<!-- only:lototo -->
### LOTOTO
Pada semua kartu Technician, Supervisor, Spare, dan Tools yang berstatus **IN**, ikon lokasi berukuran 11 px dan teks lokasinya memakai ukuran serta perataan yang seragam.
Gunakan **Safety → LOTOTO** untuk membuka board. Pilih board aktif melalui daftar di bagian atas. Board menampilkan posisi **Technician**, **Supervisor**, **Spare**, dan **Other / Tools**, beserta status IN/OUT dan aktivitas yang terkait. Setiap pengguna yang membuka board melihat isi board yang sama seperti tampilan tamu (semua gembok karyawan Business Unit tersebut); tombol pengelolaan tetap mengikuti hak akses. Nomor LOTOTO karyawan pada gembok ditandai dengan latar merah. Nomor urut slot (01, 02, ...) tidak ditampilkan di board maupun di Edit Board. Kartu Technician **OUT** mempertahankan motif garis diagonal merah-putih; saat Technician, Supervisor, atau Spare berstatus **IN**, garis diagonal di bagian atas tidak ditampilkan dan lokasi pengerjaan dari aktivitas yang sedang berjalan muncul tepat di bawah tanda IN dengan ikon pin merah ber-outline kuning. Lokasi tidak ditampilkan setelah status kembali OUT. Tools yang tersedia menampilkan gambarnya; saat **IN**, gambar diganti dengan tanda IN dan lokasi aktivitas Tools yang sedang berjalan beserta ikon pin yang sama. Foto karyawan ditampilkan langsung oleh aplikasi; bila foto belum ada atau tidak dapat dimuat, kartu menampilkan inisial nama.

Di komputer dengan mouse, kartu atau slot yang ditunjuk kursor sedikit membesar dengan kilau kaca dan pendar sesuai warnanya (merah Technician, kuning Supervisor, biru Spare, hijau Tools). Ini hanya efek tampilan: posisi, ukuran, dan status slot tidak berubah. Efek mati di Edit Mode, di layar sentuh, dan saat *reduce motion* aktif.

**Tombol Back** — semua halaman LOTOTO memakai tombol yang sama di **kiri atas** (di ponsel hanya ikon panah): Manage Board, QR Code, LOTOTO Activity (karyawan dan gembok Spare), History, Detail History, Follow-up, dan form Tools. Dari Detail History, Back kembali ke daftar dengan filter yang tadi dipakai.

**History (riwayat aktivitas)** — tombol **History** di atas board membuka riwayat aktivitas LOTOTO yang tersimpan, hari ini maupun sebelumnya. Halaman ini hanya untuk membaca; tidak ada status atau data yang berubah.
- Dibuka dari board, daftar langsung difilter ke board tersebut. Pilih **Semua** pada **Business Unit / Board** (atau **Reset**) untuk melihat semua board yang boleh Anda akses. Riwayat board yang sudah nonaktif tetap tampil.
- **Tanggal:** tombol cepat **Hari ini**, **Kemarin**, **7 hari terakhir**, **30 hari terakhir**, **Semua tanggal**, atau isi **Dari tanggal** / **Sampai tanggal** lalu **Terapkan** (isi keduanya dengan tanggal sama untuk satu hari). Filter tanggal menampilkan aktivitas yang **berlangsung** pada rentang itu, termasuk yang dimulai sebelumnya dan masih IN. Semua waktu dalam **WIB**.
- **Cari:** nomor LOTOTO, nama, NIK, lokasi, deskripsi pekerjaan, atau kode gembok spare. Untuk Tools: kode/nama Tools, lokasi, atau nama pengguna.
- **Jenis:** Semua gembok, Gembok pribadi, Gembok spare, atau **Tools** (daftar terpisah). **Status:** IN (berjalan) atau Selesai (OUT).
- Daftar menampilkan 15 aktivitas per halaman. **Klik aktivitas gembok** untuk melihat detail: waktu IN/OUT, hasil OUT, checklist, risiko dan pengendalian, serta feedback teknisi dan supervisor. Pada handover ada tombol untuk membuka record pasangannya. Aktivitas Tools tidak memiliki halaman detail.
- Nama, nomor LOTOTO, dan supervisor yang tampil mengikuti data karyawan **saat ini**.

**Mengelola board** *(izin Manage Safety)*
1. Pilih **Manage Board** untuk membuka daftar board.
2. **Add Board** meminta nama divisi, Business Unit, dan jumlah gembok Spare yang akan dibuat. Technician dan Supervisor diambil dari karyawan pada Business Unit tersebut. Kode gembok Spare dibuat otomatis dengan format **SP-{inisial Business Unit}-{nomor urut}**, misalnya SP-HP-01, SP-HP-02 untuk Half Product atau SP-DR-01 untuk Dramix. Gembok tambahan melanjutkan nomor terakhir; kode gembok lama tidak diubah.
3. Gunakan **Set Inactive** untuk menghentikan IN baru; aktivitas yang masih IN tetap dapat diselesaikan. Board yang belum pernah dipakai dapat dihapus setelah dinonaktifkan.

**Edit Mode**
1. Pada board, pilih **Edit Board**. Perubahan layout menjadi draft sampai **Simpan Perubahan** dipilih; **Batal** membuang draft.
2. Pilih slot untuk mengubah kategori, karyawan, gembok Spare, atau Tool. Ini berlaku untuk semua slot, termasuk Technician. Jika slot yang diganti kategorinya masih berisi karyawan, gembok, atau Tool, isinya dilepas dari slot setelah disimpan; data karyawan, gembok, Tool, dan riwayat LOTOTO tetap tersimpan.
3. Hapus slot dengan tombol **×** pada slot (selalu ada konfirmasi). Tambahkan posisi dengan tombol **+** pada section. Slot yang sedang dipakai (aktivitas LOTOTO IN, gembok Spare sedang digunakan, atau Tools sedang IN) tidak dapat dihapus atau diganti kategorinya. Nomor LOTOTO karyawan tidak berubah oleh pengaturan slot.
4. Letak slot diatur otomatis: setiap section disusun rapat sesuai urutan slot. Jika lebar slot Tools diubah dari 1 menjadi 2 kolom, slot sesudahnya bergeser; jika dikembalikan ke 1 kolom atau slot dihapus, slot sesudahnya merapat sehingga tidak ada ruang kosong. Urutan slot tidak berubah, dan pratinjau Edit Mode sama dengan hasil setelah disimpan.
5. Atur judul, subtitle, komponen yang tampil, jumlah kolom, dan urutan section pada pengaturan board.
6. **Kelola Tools** dan **Kelola Spare Lock** mengatur daftar aset board. Tools baru perlu ditempatkan ke slot **Other / Tools** melalui Edit Slot.

**Pemeriksaan dan QR**
- Pilih **QR Code** untuk melihat QR Technician, Supervisor, Spare Lock, dan Tools; **Download QR** menyediakan pilihan desain cetak; setiap desain yang dipilih diunduh sebagai file gambar **PNG** (600 dpi, satu file per desain), dan peramban dapat meminta izin untuk mengunduh beberapa file sekaligus. QR mengarahkan pemindai ke form LOTOTO untuk identitas tersebut.
- Pada form pemeriksaan, isi informasi pekerjaan, risiko, pengendalian, dan konfirmasi keselamatan sebelum status IN. Saat OUT, pilih **Close / Finish** atau **Outstanding / Handover** bila tersedia. Handover mencatat aktivitas lanjutan pada Spare Lock yang dipilih.
- QR Spare Lock dapat dipakai untuk memulai pemakaian mandiri dan untuk menyelesaikan statusnya. QR Tools mencatat lokasi saat IN dan mengembalikan Tools ke board saat OUT; riwayat penggunaan ditampilkan pada halaman Tools dengan waktu lokal.
- Saat dipindai dengan HP: QR Technician dan Supervisor langsung membuka form IN, atau form OUT bila masih ada aktivitas terbuka, tanpa login. QR Spare Lock yang sedang dipakai membuka form OUT untuk pemakainya. QR Spare Lock yang belum dipakai meminta login, lalu membuka form IN gembok tersebut untuk pengguna dengan izin Manage Safety. QR Tools meminta login terlebih dahulu.
- Aktivitas Technician dan Supervisor tercatat pada halaman aktivitas masing-masing dengan waktu lokal. Setiap halaman aktivitas (Technician, Supervisor, Spare, dan riwayat Tools) menampilkan maksimal **10 aktivitas per halaman**; bila lebih dari 10 tampil **Previous**, nomor halaman, dan **Next** (juga di HP). Halaman aktivitas karyawan lain dapat dibuka oleh semua pengguna yang boleh membuka LOTOTO (hanya-baca, sama seperti tampilan tamu); mengubah atau mengelola data tetap memerlukan izin Manage Safety. Di HP dan tablet, setiap aktivitas tampil sebagai kartu (lokasi, status, waktu, aktivitas, checklist, dan feedback); di desktop tetap berupa tabel. Pada form IN/OUT, **No. LOTOTO** dan **LOTOTO Board** terisi otomatis dan tidak dapat diubah; hanya saat memulai Spare Lock yang tersedia, pengguna dengan izin Manage Safety mengisi No. LOTOTO karyawannya.

**Feedback supervisor (LOTOTO & LMRA FEEDBACK)**
- Jika ada jawaban checklist **TIDAK** atau teknisi mengisi Feedback, supervisor teknisi tersebut (atasan pada data karyawan) menerima satu notifikasi di aplikasi dan satu email **LOTOTO & LMRA FEEDBACK** untuk aktivitas itu. Email dikirim ke alamat email supervisor pada data karyawan; jika kosong, ke email akun supervisor. Jika supervisor belum punya akun maupun email, IN ditolak dengan pesan agar administrator melengkapi datanya. Jawaban TIDAK ditandai merah.
- Tombol **LINK TO FOLLOW UP** pada email membuka halaman **Supervisor Feedback** tanpa login. Link hanya berlaku untuk supervisor tersebut dan selama 30 hari. Data teknisi tampil read-only; supervisor menulis di kolom **Supervisor Comment / Feedback** lalu memilih **Send Feedback**. Supervisor yang sudah login juga dapat membalas melalui notifikasi di aplikasi.
- Balasan supervisor tampil di halaman LOTOTO Activity teknisi, di bawah feedback teknisi, beserta nama dan waktunya. Selama belum dibalas tertulis **Menunggu feedback supervisor**. Balasan berikutnya ditambahkan tanpa menghapus balasan sebelumnya.
- Di halaman **LOTOTO Activity**, kolom **Feedback** pada aktivitas yang masih menunggu balasan menampilkan tombol **Beri Feedback**. Tombol hanya muncul untuk akun supervisor dari teknisi pemilik aktivitas tersebut (bukan teknisi, supervisor lain, maupun Guest), dan hilang setelah feedback dikirim; komentar feedback tetap tampil di kolom itu. Satu aktivitas hanya membutuhkan satu feedback, berapa pun jawaban **Tidak** pada Readiness Check. Tanda silang **merah** berarti jawaban Tidak yang belum mendapat feedback supervisor; setelah feedback diberikan tanda itu menjadi **hijau**, tetapi jawaban teknisi tetap Tidak. Hijau hanya berarti feedback sudah diberikan, bukan berarti pekerjaan aman atau pengganti prosedur isolasi energi LOTOTO.
- Setelah supervisor menekan **Send Feedback**, balasan disimpan lalu aplikasi mengirim **email Follow Up ke karyawan pemilik aktivitas** (ke alamat email karyawan itu sendiri, bukan email supervisor), berisi aktivitas LOTOTO dan isi Follow Up. Email dikirim sekali per balasan; menekan tombol dua kali atau me-refresh halaman tidak mengirim ulang. Muncul jendela **Follow Up Berhasil Dikirim** yang menyebut nama dan email karyawan. Jika email gagal (mis. karyawan belum punya email), jendela menyebut **Email Gagal Dikirim**; balasan tetap tersimpan. Bila karyawan punya nomor telepon di data Employee, tersedia pilihan **Kirim via WhatsApp** (membuka WhatsApp dengan pesan yang sudah terisi; supervisor tetap menekan kirim) atau **Nanti saja**; tanpa nomor, jendela menyatakan nomor WhatsApp tidak tersedia. Bila link tidak dapat dibuka, halaman menyebut sebabnya (kedaluwarsa, link rusak, atau sedang masuk dengan akun lain).
<!-- /only -->

---
<!-- /only -->
<!-- only:reports|organization|news|settings|admin -->
## Insights & System

<!-- only:reports -->
### Reports
Pusat laporan. Sebagian laporan membuka modul yang sudah ada dengan filter dan opsi ekspor; yang lain berdiri sendiri:
- **Training Hours** (per karyawan dan per departemen)
- **Employee Development Summary**
- **Assessment History** (seluruh log penilaian kompetensi, bisa impor) — filter: cari karyawan, **Skill**, **Assessor** (penilai), dan rentang **tanggal penilaian**; ekspor mengikuti filter.
- **Combined export** (laporan gabungan modul)

Ekspor tersedia dalam **CSV** dan **XLSX** untuk Employees, Certificates, Training Records, Training Hours, dan Assessment History.
<!-- /only -->

<!-- only:organization -->
### Master Data
Menu **Master Data** berada di grup *Insights & System* pada sidebar.
Hanya untuk pengguna dengan izin master data (default: Administrator). Dari landing page pilih jenis data: departemen, divisi, area maintenance, tim, posisi, business unit, skill position, employment type/source/status, shift, lokasi, kategori skill, level kompetensi, machine database (Machine Database C&B dan Machine Database WWD), serta konfigurasi **Shift Comm Parameters** (pengaturan Rolling Days dan Threshold Kejadian problem berulang TS).
- **Create**, **Edit**, nonaktifkan, atau **Delete** data.
- Setiap submenu punya kotak **pencarian** (berdasarkan nama dan kode, bila jenis data itu punya kolom kode).
- Khusus Machine Database: pencarian berdasarkan nomor mesin, functional location, atau tipe mesin, memfilter berdasarkan tipe mesin, serta input Machine Type dilengkapi saran otomatis dari tipe mesin yang sudah ada.
- Tersedia **Import** dan **Export** XLSX per jenis data.
<!-- /only -->

<!-- only:news -->
### News
Pengumuman yang tampil di Dashboard (kelola oleh pengguna dengan izin News).
1. **Create** berita: judul, isi, gambar (maks 10 MB, otomatis diperkecil).
2. Pilih **gaya tampilan**: *Standard* (gambar di atas, teks di bawah) atau *Highlight* (gambar penuh dengan teks di atasnya).
3. Pilih **jenis**:
   - *Read only* — tampil ke semua orang, tidak perlu konfirmasi.
   - *Requires acknowledgement* — tampil hanya ke penerima yang dipilih; mereka wajib mengonfirmasi sudah membaca dan waktu konfirmasinya dicatat. Penerima yang sudah konfirmasi tidak bisa dihapus.
4. Opsional: **tanggal kedaluwarsa** — setelah itu berita otomatis disembunyikan dari Dashboard (tetap bisa diedit di daftar).

Penerima membuka berita lalu menekan tombol konfirmasi.
<!-- /only -->

<!-- only:settings -->
### Settings *(Administrator)*
Pengaturan aplikasi, saat ini:
- Jendela waktu **“expiring soon”** sertifikat.
- Jarak waktu **pengingat sesi training**.
<!-- /only -->

<!-- only:admin -->
### Audit Log *(Administrator)*
Catatan perubahan yang tidak bisa dihapus: siapa membuat/mengubah/menghapus data, kapan, dan field apa yang berubah. Mencakup karyawan, sertifikat, penilaian skill, job description, training record, dan development plan. Filter: Record Type, Action, **User** (siapa yang mengubah), dan rentang **tanggal**.
<!-- /only -->

<!-- only:admin -->
### Email Log *(Administrator)*
Daftar semua email yang dikirim aplikasi (notifikasi otomatis, pengingat sertifikat/training/project, digest supervisor, laporan, berita, LOTOTO, dll.) untuk memantau dan memperbaiki pengiriman.
- Tabel menampilkan **waktu, penerima (To/CC/BCC), subjek, jenis email, dan status**: *Terkirim*, *Gagal* (beserta pesan error), atau *Belum terkonfirmasi* (email tidak pernah dikonfirmasi terkirim, mis. karena koneksi SMTP bermasalah). Di atas tabel ada ringkasan jumlah tiap status 30 hari terakhir.
- Filter: kotak **cari penerima/subjek**, status, jenis email, dan rentang tanggal.
- **Detail** menampilkan pengirim, penerima, waktu dibuat & terkirim, siapa yang memicu (atau *Sistem* untuk email terjadwal), nama lampiran, error, serta **isi email** persis seperti yang diterima.
- **Kirim ulang** (di halaman Detail): kosongkan kolom alamat untuk mengirim ulang ke penerima asli, atau isi alamat yang benar (pisahkan dengan koma) bila alamat sebelumnya salah. Subjek dan isi sama dengan aslinya; lampiran tidak ikut dikirim ulang. Hasil kirim ulang tercatat sebagai entri baru yang terhubung ke email asli.
- Bila isi email perlu diubah (salah teks/template), laporkan ke developer — halaman ini hanya untuk memantau dan mengirim ulang.
<!-- /only -->

---
<!-- /only -->
<!-- only:admin -->
## Panduan Administrator

### User Management
**Menambah pengguna**
1. **User Management → Add User**.
2. Isi nama, email, password awal, dan role.
3. Opsional: pilih **Link to Employee Record** (hanya karyawan yang belum punya akun) agar akun terhubung ke data karyawan. Bisa juga dihubungkan belakangan lewat form Employee.
4. Simpan; akun langsung dapat dipakai login.

Gunakan kotak **pencarian nama/email** di atas daftar untuk cepat menemukan pengguna (bisa dikombinasikan dengan filter role, departemen, posisi, **status password** — masih harus ganti / sudah diganti — dan **tertaut ke karyawan** atau tidak).

**Mengubah pengguna** — buka **Edit**:
- ubah role,
- atur **hak edit per menu** (Employees, Organization, Job Descriptions, Skills & Competencies, Training, Certificates, Development Plans). Mencentang berarti boleh edit; tidak mencentang berarti read-only (disimpan sebagai penolakan eksplisit).

**Reset Password & Delete User** (khusus role **Administrator**): di halaman **Edit** pengguna, tombol **Reset Password to NIK** cukup diklik sekali untuk mengembalikan password pengguna menjadi **NIK**-nya; saat login berikutnya pengguna tersebut wajib mengganti password sendiri. (Akun tanpa karyawan/NIK terhubung tidak bisa direset dengan cara ini.) Di halaman yang sama akun juga bisa dihapus permanen. Di daftar User Management, aksi tiap baris berupa ikon: **pensil** (Manage) dan **tempat sampah** (Delete). Administrator tidak bisa menghapus akunnya sendiri.

### Menu Visibility
Atur menu sidebar yang tampil per pengguna. Menu yang disembunyikan juga tidak bisa dibuka lewat URL. Tersedia pengaturan massal untuk banyak pengguna sekaligus.

### Roles & Permissions
Atur izin tiap role, atau **Reset to default** untuk mengembalikan ke bawaan.

### Provisioning akun karyawan
Sejak karyawan baru otomatis mendapat akun login saat dibuat, perintah artisan `app:provision-employee-users` sekarang dipakai untuk **backfill** saja — membuatkan login massal untuk karyawan lama yang masih belum punya akun (mis. data sebelum fitur otomatis ini ada). Akun yang dibuat wajib mengganti password saat login pertama.

### Tugas terjadwal
Perintah harian yang berjalan otomatis: notifikasi kedaluwarsa sertifikat dan pengingat sesi training, ringkasan mingguan untuk supervisor, serta laporan gabungan lewat email.

---
<!-- /only -->

## Tanya Jawab & Masalah Umum

**Menu yang saya cari tidak ada.**
Menu tersebut mungkin disembunyikan oleh Administrator atau role Anda tidak punya izin. Hubungi Administrator.

<!-- only:not-guest -->
**Tombol tambah/ubah/hapus tidak muncul, ada tulisan “View only”.**
Anda belum punya hak edit untuk menu itu. Minta Administrator memberi hak edit lewat User Management.
<!-- /only -->

**Saya tidak melihat karyawan lain.**
Data dibatasi hierarki: Anda hanya melihat diri sendiri dan bawahan langsung. Hanya HR dan Administrator yang melihat semua.

<!-- only:not-guest -->
**Saya hanya bisa membuka halaman Change Password.**
Anda belum mengganti password awal. Ganti dulu di halaman *Change Password*.
<!-- /only -->


<!-- only:tasks -->
**Tugas tidak bisa ditugaskan ke saya.**
Akun Anda belum terhubung ke data karyawan. Hubungi Administrator.
<!-- /only -->

**Link onboarding tidak ditemukan / kedaluwarsa.**
Minta HR membuat link baru dari profil karyawan.

<!-- only:certificates -->
**Sertifikat saya berstatus Pending Verification.**
File sudah diunggah tetapi belum diverifikasi. Sertifikat tidak dianggap valid sebelum itu.
<!-- /only -->

---

## Riwayat Pembaruan

Tambahkan satu baris setiap kali aplikasi berubah dan tutorial diperbarui. Yang terbaru di atas.

| Tanggal | Perubahan pada tutorial |
|---|---|
| 2026-12-31 | Reliability: submenu PM C&B Inspection dan tab master PM C&B terintegrasi pada Reliability → Master Data tanpa mencampur data PM Motor Vacuum; export dan import XLSX master mesin memakai preview dan konfirmasi. |
| 2026-12-29 | Shift Comm: Progress ditampilkan langsung di tabel; teks Construction pada detail membungkus dengan rapi dan tidak bertumpuk dengan Length. |
| 2026-12-28 | PM Motor Vacuum: tombol **Cancel PM** ditambahkan pada transaksi pertukaran PM/EMERGENCY yang masih berjalan untuk mengembalikan status dan jadwal motor ke kondisi sebelumnya. |
| 2026-12-22 | Master Database Motor Vacuum: Admin dapat export seluruh data ke XLSX dan import massal dengan preview, validasi kolom/duplikat/status/lokasi, serta konfirmasi sebelum penyimpanan tanpa menghapus histori. |
| 2026-12-28 | PM Motor Vacuum: Emergency Motor Replacement untuk motor HOLD kini menjalankan seluruh tahapan PM, termasuk checklist/Remarks, part replacement, penyelesaian PM, dan histori yang dapat dibuka kembali. |
| 2026-12-22 | PM Motor Vacuum: tombol Emergency Motor Replacement ditambahkan untuk motor HOLD, dengan Order Number emergency maksimal 10 digit dan pencatatan tipe transaksi emergency. |
| 2026-12-18 | Menu **Master Data** (departemen, divisi, shift, machine database, Shift Comm Parameters, dll.) dipindah dari grup *People & Organization* ke grup *Insights & System* di sidebar. |
| 2026-12-18 | Organization Chart: tampilan baru **Wall** untuk TV, berisi slide per tim dengan mozaik foto, Play/Pause otomatis, dan **TV mode** layar penuh. |
| 2026-12-18 | Profil: bila foto akun belum diunggah, foto dari data Employee yang terhubung otomatis dipakai di Profile dan menu pengguna. |
| 2026-12-18 | Organization Chart (Gallery): strip **Sub-teams** dengan intip anggota, legenda yang bisa diklik untuk menyorot Blue Collar/White Collar/Internship/Mechanic/Electric, dan keterangan hover kini memuat shift dan masa kerja. |
| 2026-12-18 | Filter tambahan di Organization Chart, Skill Matrix, Competency Gap Analysis, Training Programs/Calendar/Records, Certificates, Recertification, Development Plans, Overtime, Job Descriptions, Assessment History, User Management, dan Audit Log (lihat bagian masing-masing). |
| 2026-12-18 | **Tombol filter melayang** dan **filter diingat** diterapkan di semua halaman daftar yang punya filter (kecuali Shift Comm); isi halaman memberi ruang di sisi tombol agar tombol tidak menutupi tombol halaman. |
| 2026-12-18 | Employees: filter baru **Department, Maintenance Area, Maintenance Team, Position, Skill Position, Workforce Category, Gender**. |
| 2026-12-18 | Employees: filter yang terakhir dipakai **diingat** saat kembali ke halaman (hapus dengan **Reset**); tombol filter melayang kini default di **kanan atas**, tidak lagi terbuka saat digeser, dan bisa ditutup dengan klik tombolnya lagi. |
| 2026-12-18 | Employees: filter pindah ke **tombol filter melayang** yang bisa digeser (menempel ke tepi kiri/kanan, posisi diingat), berwarna oranye dengan angka saat ada filter aktif; kotak cari tetap di atas halaman. |
| 2026-12-11 | Menu baru **Email Log** (Administrator, di grup Insights & System): memantau semua email yang dikirim aplikasi — penerima, waktu, subjek, isi, status/error — dengan filter dan tombol **Kirim ulang** (bisa ke alamat yang dikoreksi). |
| 2026-12-11 | Sidebar: membuka satu grup menu kini otomatis menutup grup lainnya (hanya satu grup terbuka). |
| 2026-12-11 | User Management: tombol Manage/Delete di tabel diganti ikon; **Reset Password** Administrator kini satu klik mengembalikan password ke NIK dan pengguna wajib menggantinya saat login berikutnya. |
| 2026-12-11 | Form lengkapi profil: Preferred Name, Education, dan Years of Experience dihapus; ditambah **Date Joined**; Education tetap ada khusus karyawan Apprentice. |
| 2026-12-11 | Form lengkapi profil: Technical Background kini pilihan ELECTRIC / MECHANIC; foto yang sudah ada ditampilkan beserta pratinjau foto baru. |
| 2026-12-11 | Link bersama **/my-profile/complete** untuk melengkapi data diri sesuai akun yang login; Email dan Phone kini wajib diisi (juga di link onboarding pribadi). |
| 2026-12-11 | Task → Project: pemilik project menerima email pengingat setiap pagi untuk task yang due date-nya besok (H-1) atau hari ini (H) dan belum 100%. |
| 2026-12-11 | Task → Project: tombol **Panduan** membuka panel tutorial di dalam halaman Project (terbuka otomatis pada kunjungan pertama). |
| 2026-12-11 | Menu baru **Task → Project**: jadwal proyek bergaya Microsoft Project (tabel task + Gantt chart, subtask, milestone, predecessor), dengan visibilitas yang diatur pemilik (hanya saya / atasan / tim / semua orang) serta editor. |
| 2026-12-11 | New Shift Comm: setelah Machine No. diisi, isian lain otomatis terisi dari entri terakhir mesin tersebut (isian yang sudah diketik tidak ditimpa; pertanyaan Torsion Shaft tetap kosong). |
| 2026-12-11 | Shift Comm: tampilan tabel diperbarui — kolom Actions berisi ikon View/Edit/Delete, kolom Machine menggabungkan No. Mesin + tipe, Torsion Shaft berupa label berwarna. |
| 2026-12-11 | Shift Comm: tabel daftar di layar komputer kini muat selebar layar tanpa geser kiri-kanan; Date dan Shift digabung dalam satu kolom, teks Problem panjang dipotong 2 baris (arahkan kursor untuk melihat lengkap). |
| 2026-12-10 | Shift Comm: tombol **Delete** kini muncul di setiap baris untuk pembuat entri selama batas waktu hapus (default 24 jam, diatur di Master Data → Shift Comm Parameters); Administrator tetap selalu bisa menghapus. |
| 2026-12-10 | PM Motor Vacuum: kolom Remarks per item checklist tercatat pada histori cycle PM tanpa perubahan database. |
| 2026-12-10 | Reliability: menu Master Checklist PM dan Master Database Motor Vacuum digabung menjadi satu menu Master Data; tab pengelolaan tetap tersedia khusus Admin. |
| 2026-12-09 | PM Motor Vacuum: checklist dapat dicentang berurutan tanpa pergeseran otomatis pada posisi halaman. |
| 2026-12-08 | Master Checklist PM Motor Vacuum: Admin dapat melihat, menambah, mengedit, dan menghapus item checklist melalui menu Reliability terpisah. |
| 2026-12-08 | Master Database Motor Vacuum: Admin dapat CRUD motor dan sinkronkan ke PM MOTOR VACUUM; import motor XLSX pada PM dihapus; motor berhistori diproteksi agar tidak terhapus. |
| 2026-12-08 | PM Motor Vacuum: Order Number tepat 8 digit angka; import motor divalidasi; export Master Checklist dan Master Part & Harga tersedia; Master Data dibatasi untuk Admin. |
| 2026-12-04 | PM Motor Vacuum: pencarian menggunakan nomor motor asli, No. Mesin bersifat tetap/read-only, dan tabel diurutkan berdasarkan keterlambatan serta remaining time PM. |
| 2026-12-04 | PM Motor Vacuum: alur pertukaran motor kini memisahkan motor lama dengan motor SPARE pengganti; checklist dan part replacement menjadi milik motor SPARE yang dipasang beserta Order Number dan ID transaksi. |
| 2026-12-01 | Halaman Login dan popup Login pada Guest Viewer: tombol ikon mata untuk menampilkan / menyembunyikan password. |
| 2026-11-30 | Search & filters menyatu dengan Gallery Employees dalam satu bidang kaca; tombol **Back** diseragamkan di kiri atas semua halaman LOTOTO. |
| 2026-11-30 | **LOTOTO History** (riwayat aktivitas dengan filter tanggal, pencarian, dan detail), **Export** Organization Chart ke PNG, JPG, PDF, SVG, dan Word, serta panel Search & Filters dan Gallery Employees dengan gaya kaca yang sama. |
| 2026-11-30 | Penyempurnaan Liquid Glass: kaca lebih bening, Dashboard dirapikan, panel **Search & filters** di Gallery Employees, **Fit to screen / zoom / geser** pada Organization Chart, perbaikan kotak putih di QR Codes, serta efek hover pada sidebar, top bar, dan slot LOTOTO. |
| 2026-11-27 | Tampilan baru **Industrial Liquid Glass** di seluruh aplikasi, animasi submenu sidebar, fokus kolom form berwarna cyan, dan perbaikan transisi antarhalaman (bagian *Mengenal Tampilan*). |
| 2026-11-26 | Gallery (Employees & Organization Chart): klik pertama memperbesar kartu di posisinya, klik kedua membukanya — kartu tidak lagi bergeser ke depan saat diklik. |
| 2026-11-26 | Profil karyawan: QR verifikasi sertifikat dan QR onboarding kini dibuka lewat tombol **Certificate QR** / **Onboarding** (jendela melayang); tab profil bergaya tombol. |
| 2026-11-26 | Profil karyawan: header baru (foto besar, status, dan ringkasan Skill Position/Business Unit/Supervisor/Shift). Perbaikan: profil karyawan yang memiliki Development Plan tidak lagi error saat dibuka. |
| 2026-11-26 | Organization Chart: tampilan **Gallery** (default, satu tim per halaman dengan kartu pemimpin, jalur atasan, dan kartu foto 3D; lencana **Team n** membuka tim orang tersebut) dan **Chart** (bagan pohon seperti sebelumnya). |
| 2026-11-25 | Employees: tampilan **Gallery** (default, kartu foto 3D yang bergeser saat di-scroll, hover menampilkan NIK & nama) dan **Table** (daftar seperti sebelumnya). Delete Selected ada di tampilan Table. |
| 2026-11-25 | Link dari email (mis. task) saat belum login kini membuka halaman login lalu kembali ke halaman yang dituju, termasuk setelah ganti password pertama kali; sebelumnya muncul 403. |
| 2026-11-25 | Tabel daftar: sorotan baris, bayangan penanda geser horizontal, judul kolom tetap terlihat. Form: kolom aktif bergaris oranye, kolom yang salah ditandai merah (bagian *Mengenal Tampilan*). |
| 2026-11-25 | Tampilan baru halaman baca News: judul di atas gambar, perkiraan waktu baca, garis progres baca, dan daftar **More news** (bagian *Dashboard*). |
| 2026-11-25 | Transisi halus saat berpindah halaman (sidebar & top bar tetap diam) dan garis progres di atas layar saat halaman sedang dimuat (bagian *Mengenal Tampilan*). |
| 2026-11-25 | Tampilan baru halaman login (panel brand + form) dan Dashboard (sapaan, animasi scroll, angka count-up, grafik kecil di kartu statistik kini tampil). Animasi otomatis mati bila *reduce motion* aktif di perangkat. |
| 2026-11-13 | Login dan email notifikasi akun karyawan kini mengikuti email pada data Employee; NIK tetap dapat dipakai untuk login. |
| 2026-11-19 | Tombol **Login** di pojok kanan atas (saat sebagai tamu) kini membuka form login melayang (overlay) sehingga pengguna tetap di halaman yang sedang dibuka; halaman login penuh tetap tersedia. |
| 2026-11-19 | User Management: ditambahkan kotak pencarian nama/email (klarifikasi), serta fitur **Reset Password** dan **Delete User** khusus role Administrator. |
| 2026-11-19 | Pembuatan data karyawan baru kini otomatis membuat akun login (username/password awal = NIK); `app:provision-employee-users` kini khusus untuk backfill karyawan lama. |
| 2026-11-20 | Master Data: setiap submenu kini punya kotak pencarian (nama/kode). |
| 2026-11-13 | Halaman Profile: ditambah fitur unggah/hapus foto profil (tampil di menu pengguna); pendaftaran Face Login sementara disembunyikan dari halaman Profile (panduan Face Login ikut disembunyikan dari Help). |
| 2026-11-13 | Menu pengguna (pojok kanan atas) kini punya menu **Change Password** tersendiri; bagian *Update Password* dihapus dari halaman Profile. Login pertama dengan password awal kini diarahkan ke Change Password. |
| 2026-11-11 | Shift Comm: Menambahkan konfigurasi dinamis batas waktu edit (*edit grace period window*) dalam satuan jam di Master Data; tombol edit otomatis tersembunyi dan update diblokir bila umur record melampaui batas. |
| 2026-11-19 | LOTOTO Activity: tombol Beri Feedback pada kolom Feedback untuk supervisor teknisi terkait; tanda silang Readiness Check merah menjadi hijau setelah feedback supervisor diberikan (jawaban teknisi tidak berubah); pagination 10 aktivitas per halaman pada halaman Technician, Supervisor, Spare, dan Tools. |
| 2026-11-16 | Foto karyawan tampil seragam dan proporsional di Employees (daftar, detail, form), bagan organisasi, Task, Plant Manager, dan halaman verifikasi sertifikat; inisial bila foto tidak ada; pratinjau foto pada form Employee; foto kartu LOTOTO yang IN dengan lokasi tetap kecil agar nomor dan nama terlihat utuh. |
| 2026-11-16 | LOTOTO: foto karyawan pada kartu Technician dan Supervisor sedikit diperbesar; foto di halaman Employees tidak lagi rusak (inisial bila file tidak ada); Follow Up supervisor kini dikirim lewat email ke karyawan, dengan jendela konfirmasi dan pilihan Kirim via WhatsApp / Nanti saja; pesan jelas bila link Follow Up tidak dapat dibuka. |
| 2026-11-13 | LOTOTO: menyeragamkan ikon lokasi 11 px dan font lokasi 8 px untuk Technician, Supervisor, Spare, dan Tools saat IN. |
| 2026-11-13 | LOTOTO: mengembalikan ikon lokasi ke bentuk map-pin sederhana, warna merah dengan outline kuning, ukuran 9 px dan jarak 4 px dari teks. |
| 2026-11-13 | LOTOTO: mengganti ikon lokasi dengan pin merah solid berpusat kuning berukuran 22 px, dirapatkan 4 px ke teks lokasi. |
| 2026-11-13 | LOTOTO: memperkecil ikon pin lokasi dan merapikan posisinya di samping teks pada kartu IN. |
| 2026-11-13 | LOTOTO: nomor slot disembunyikan di board dan Edit Board; foto karyawan ditampilkan lewat aplikasi (inisial bila belum ada); lokasi aktivitas aktif ditampilkan pada kartu Technician, Supervisor, Spare, dan Tools saat IN dengan ikon pin; motif merah-putih Technician dipertahankan saat OUT; download QR berformat PNG; pengguna biasa dapat melihat LOTOTO Activity karyawan lain (hanya-baca); No. LOTOTO dan LOTOTO Board pada form IN/OUT tidak dapat diubah. |
| 2026-11-11 | Shift Comm: Menambahkan fitur Export dan Import data Excel (.xlsx) khusus untuk peran Administrator. |
| 2026-11-11 | Shift Comm: Memindahkan rentang tanggal kejadian dari kalimat pesan utama ke samping masing-masing nomor mesin pada daftar problem berulang. |
| 2026-11-11 | Shift Comm: Menyesuaikan interaktivitas notifikasi warning — mengklik nomor mesin kini langsung menyaring dan menampilkan rincian laporan problem pada tabel utama. |
| 2026-11-11 | Master Data: Menambahkan menu dan form konfigurasi parameter Shift Comm (Rolling Days dan Repeat Threshold problem berulang TS) yang dapat diatur secara dinamis melalui antarmuka. |
| 2026-11-10 | LOTOTO: board terlihat sama untuk semua pengguna yang membukanya; nomor LOTOTO ditandai merah; email LOTOTO & LMRA FEEDBACK dan halaman Supervisor Feedback; balasan supervisor tampil di LOTOTO Activity; kode Spare baru SP-{inisial BU}-{nomor}; QR Spare yang belum dipakai meminta login lalu membuka form IN; slot Other / Tools lama dapat dikelola di Edit Mode. |
| 2026-11-10 | LOTOTO: Edit Mode kini berlaku untuk semua slot termasuk Technician (ganti kategori dan hapus, kecuali slot yang sedang dipakai); letak slot diatur otomatis tanpa ruang kosong; halaman LOTOTO Activity tampil sebagai kartu di HP dan tablet; QR Desain 2 dan 5 lebih mudah dipindai kamera HP. |
| 2026-11-10 | Shift Comm: Mengubah notifikasi warning problem berulang Torsion Shaft menjadi komponen dropdown overlay agar tidak menggeser layout saat dibuka. |
| 2026-11-10 | Shift Comm: Menyesuaikan ambang batas warning problem berulang Torsion Shaft menjadi minimal 4 kali kejadian dalam rolling 7 hari. |
| 2026-11-10 | Shift Comm: Memperbarui tampilan notifikasi warning problem berulang TS (posisi tepat di atas filter, default collapsed satu baris judul dengan chevron, expanded menampilkan ringkasan tanggal dan list nomor mesin serta jumlah kejadian). |
| 2026-11-10 | Shift Comm: Menyesuaikan rentang waktu pengecekan (rolling window) problem Torsion Shaft berulang dari 30 hari menjadi 7 hari ke belakang. |
| 2026-11-10 | Shift Comm: Tombol dan akses Delete pada detail entri kini dibatasi khusus untuk role Administrator saja. |
| 2026-11-10 | Shift Comm: Menghilangkan opsi status "Selesai" pada input Estafet Torsion Shaft. |
| 2026-11-10 | Menambahkan Machine Database C&B dan Machine Database WWD pada menu Master Data (lengkap dengan filter tipe mesin, pencarian, import/export XLSX, dan pemisahan unit C&B serta WWD). |
| 2026-11-10 | Mengganti nama menu Organization pada sub People & Organization menjadi Master Data. |
| 2026-11-06 | Shift Comm: menambahkan field Machine Type di samping Machine No. dengan auto-fill otomatis read-only berdasarkan nomor/tipe mesin. |
| 2026-11-06 | Menjelaskan bahwa waktu aktivitas LOTOTO dan riwayat Tools ditampilkan dalam waktu lokal. |
| 2026-11-06 | Mengganti keterangan LOTOTO yang sudah tidak sesuai dengan panduan board, Manage Board, Edit Mode, pemeriksaan, QR, Spare Lock, Tools, dan follow-up. |
| 2026-11-05 | Logo aplikasi (sidebar, halaman login, laporan PDF) dan favicon diganti dengan logo perisai + topi toga. Tidak ada perubahan alur kerja. |
| 2026-10-22 | Shift Comm: banner WARNING mesin bermasalah berulang kini bisa di-expand/collapse (default tertutup). |
| 2026-10-22 | Help kini menyesuaikan isi dengan akun yang login (role, menu yang tersedia/disembunyikan, hak edit): tamu hanya melihat panduan tamu, Administrator melihat panduan Administrator, dan seterusnya. Bagian bernomor dihapus dari judul; ditambah bagian *Panduan Tamu* dan *Mengerjakan Kuis Training*. |
| 2026-10-22 | Menambahkan menu **Help** di sidebar yang menampilkan tutorial ini di dalam aplikasi (bagian 2); Help dapat disembunyikan per pengguna lewat Menu Visibility. |
| 2026-10-22 | Versi awal tutorial: seluruh menu yang ada saat ini (Task, People & Organization, Competency, Training & Development, Safety, Insights & System, panduan Administrator). |
