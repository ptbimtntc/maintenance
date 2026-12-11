{{-- In-page user guide for Task → Project. Opened by the "Panduan" button;
     opens itself once on a user's first visit (localStorage). Keep in step
     with the "Project" section of docs/TUTORIAL.md. --}}
<div x-data="{
        open: false,
        tab: 'mulai',
        init() {
            if (! localStorage.getItem('projectGuideSeen')) { this.open = true; localStorage.setItem('projectGuideSeen', '1'); }
        },
    }" class="contents">
    <button type="button" @click="open = true" class="inline-flex items-center gap-1 rounded-md border border-brand-300 bg-brand-50 px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
        Panduan
    </button>

    <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex justify-end bg-black/40" @keydown.escape.window="open = false">
        <aside @click.outside="open = false" x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
               class="flex h-full w-full max-w-2xl flex-col bg-white shadow-2xl">
            <header class="flex items-center justify-between border-b border-neutral-200 px-5 py-3">
                <div>
                    <h3 class="text-base font-semibold text-neutral-900">Panduan Menu Project</h3>
                    <p class="text-xs text-neutral-500">Jadwal proyek bergaya Microsoft Project: tabel task + Gantt chart.</p>
                </div>
                <button type="button" @click="open = false" class="rounded p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700" aria-label="Tutup">&#10005;</button>
            </header>

            <nav class="flex gap-1 overflow-x-auto border-b border-neutral-200 px-3 text-xs font-medium">
                @foreach (['mulai' => '1. Membuat Project', 'task' => '2. Mengisi Task', 'outline' => '3. Subtask & Urutan', 'gantt' => '4. Membaca Gantt', 'akses' => '5. Visibilitas & Akses', 'tips' => 'Tips & FAQ'] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'border-brand-600 text-brand-700' : 'border-transparent text-neutral-500 hover:text-neutral-800'" class="whitespace-nowrap border-b-2 px-2.5 py-2.5">{{ $label }}</button>
                @endforeach
            </nav>

            <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4 text-sm leading-relaxed text-neutral-700 [&_b]:text-neutral-900 [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-5 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-5">
                <section x-show="tab === 'mulai'" class="space-y-3">
                    <ol>
                        <li>Buka <b>Task → Project</b>, lalu klik <b>+ New Project</b>.</li>
                        <li>Isi <b>Project name</b> dan, bila perlu, <b>Description</b>.</li>
                        <li>Pilih <b>siapa yang boleh melihat</b> project (lihat tab <i>Visibilitas &amp; Akses</i>), lalu klik <b>Create</b>.</li>
                        <li>Anda langsung masuk ke halaman jadwal project yang masih kosong. Klik <b>+ Task</b> untuk mulai mengisi.</li>
                    </ol>
                    <p>Halaman daftar project dibagi menjadi dua:</p>
                    <ul>
                        <li><b>My projects</b>: project yang Anda buat.</li>
                        <li><b>Shared with me</b>: project orang lain yang dibagikan kepada Anda.</li>
                    </ul>
                    <p>Setiap baris menampilkan pemilik, visibilitas, tanggal mulai dan selesai, jumlah task, serta rata-rata progres.</p>
                </section>

                <section x-show="tab === 'task'" class="space-y-3">
                    <ol>
                        <li>Klik <b>+ Task</b> (atau <b>◆ Milestone</b> untuk titik penting satu tanggal, mis. "Mesin siap produksi").</li>
                        <li>Di form <b>Task Information</b>, isi:
                            <ul class="mt-1">
                                <li><b>Task name</b>: nama pekerjaan.</li>
                                <li><b>Start</b> dan <b>Finish</b>: durasi dihitung otomatis dalam hari kalender.</li>
                                <li><b>% Complete</b>: geser untuk mengisi progres.</li>
                                <li><b>Resource (PIC)</b>: karyawan penanggung jawab.</li>
                                <li><b>Summary task (parent)</b>: induk task, bila task ini adalah subtask.</li>
                                <li><b>Predecessor</b>: task yang harus selesai dulu (<i>finish-to-start</i>).</li>
                                <li><b>Notes</b>: catatan tambahan (muncul saat kursor diarahkan ke nama task).</li>
                            </ul>
                        </li>
                        <li>Klik <b>Save</b>.</li>
                    </ol>
                    <div class="rounded-md border border-brand-200 bg-brand-50 p-3 text-xs">
                        <b>Cara cepat:</b> pilih sebuah task (klik barisnya), lalu klik <b>+ Task</b>. Task baru otomatis dimulai sehari setelah task terpilih selesai dan langsung memakai task terpilih sebagai predecessor.
                    </div>
                    <p><b>Mengedit / menghapus:</b> klik dua kali baris di tabel atau bar di Gantt, ubah isinya lalu <b>Save</b>, atau klik <b>Delete task</b> di kiri bawah form.</p>
                </section>

                <section x-show="tab === 'outline'" class="space-y-3">
                    <p>Susun pekerjaan bertingkat seperti di MS Project, misalnya fase → langkah kerja. Klik baris untuk memilih task, lalu gunakan tombol di toolbar:</p>
                    <div class="overflow-hidden rounded-md border border-neutral-200">
                        <table class="w-full text-xs">
                            <tbody class="divide-y divide-neutral-100">
                                <tr><td class="w-28 bg-neutral-50 px-3 py-2 font-semibold">+ Subtask</td><td class="px-3 py-2">Menambah task baru di bawah task terpilih.</td></tr>
                                <tr><td class="bg-neutral-50 px-3 py-2 font-semibold">⇥ Indent</td><td class="px-3 py-2">Menjadikan task terpilih sebagai subtask dari task tepat di atasnya.</td></tr>
                                <tr><td class="bg-neutral-50 px-3 py-2 font-semibold">⇤ Outdent</td><td class="px-3 py-2">Menaikkan task satu tingkat (keluar dari induknya).</td></tr>
                                <tr><td class="bg-neutral-50 px-3 py-2 font-semibold">↑ / ↓</td><td class="px-3 py-2">Memindah urutan task di antara task setingkat.</td></tr>
                                <tr><td class="bg-neutral-50 px-3 py-2 font-semibold">Edit</td><td class="px-3 py-2">Membuka form Task Information.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p>Task yang punya subtask menjadi <b>summary task</b>: namanya tebal dan bar-nya berwarna hitam. Tanggal mulai, tanggal selesai, dan % progresnya <b>dihitung otomatis</b> dari subtask (progres dibobot sesuai durasi). Kolom <b>#</b> menampilkan nomor bertingkat (1, 1.1, 1.2, ...).</p>
                    <p>Klik <b>▾ / ▸</b> di depan nama summary task untuk menciutkan atau membuka subtask-nya.</p>
                    <p class="rounded-md bg-warning-50 p-3 text-xs text-warning-800">Menghapus summary task juga menghapus <b>semua subtask</b> di bawahnya.</p>
                </section>

                <section x-show="tab === 'gantt'" class="space-y-3">
                    {{-- Mini legend --}}
                    <div class="space-y-2 rounded-md border border-neutral-200 p-3 text-xs">
                        <div class="flex items-center gap-3"><div class="relative h-4 w-24 overflow-hidden rounded-sm border border-brand-600 bg-brand-300"><div class="absolute inset-y-0 left-0 w-3/5 bg-brand-700"></div></div> Task biasa: bagian gelap = % selesai (di sini 60%)</div>
                        <div class="flex items-center gap-3"><div class="h-2.5 w-24 bg-neutral-700" style="clip-path: polygon(0 0, 100% 0, 100% 100%, calc(100% - 6px) 50%, 6px 50%, 0 100%)"></div> Summary task (rentang seluruh subtask)</div>
                        <div class="flex items-center gap-3"><div class="ml-1 mr-[5.4rem] h-3 w-3 rotate-45 bg-neutral-800"></div> Milestone</div>
                        <div class="flex items-center gap-3"><svg width="96" height="18"><path d="M2,4 H70 V15" fill="none" stroke="#6b7280" stroke-width="1.2"/><path d="M66,10 L70,16 L74,10 z" fill="#6b7280"/></svg> Panah predecessor (task lanjutan baru mulai setelah task sebelumnya selesai)</div>
                        <div class="flex items-center gap-3"><div class="ml-11 mr-[2.95rem] h-4 w-px bg-danger-500"></div> Garis merah = hari ini</div>
                    </div>
                    <ul>
                        <li><b>Timescale Day / Week / Month</b> mengubah skala waktu. Pilihan Anda diingat untuk kunjungan berikutnya.</li>
                        <li><b>Today</b> menggulir chart ke hari ini.</li>
                        <li>Di skala Day, akhir pekan diberi warna abu-abu.</li>
                        <li>Nama PIC tampil di samping bar. Arahkan kursor ke bar untuk melihat tanggal dan progresnya.</li>
                        <li>Tabel kiri dan chart kanan bergulir naik-turun bersama. Lebar tabel bisa diubah dengan menarik sudut kanan bawahnya.</li>
                    </ul>
                </section>

                <section x-show="tab === 'akses'" class="space-y-3">
                    <p>Pemilik memilih visibilitas saat membuat project, dan bisa mengubahnya kapan saja lewat <b>Settings</b>.</p>
                    <div class="overflow-hidden rounded-md border border-neutral-200">
                        <table class="w-full text-xs">
                            <thead class="bg-neutral-50 text-left"><tr><th class="px-3 py-2">Pilihan</th><th class="px-3 py-2">Yang bisa melihat</th></tr></thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr><td class="px-3 py-2 font-semibold">Only me</td><td class="px-3 py-2">Hanya Anda (ditambah editor).</td></tr>
                                <tr><td class="px-3 py-2 font-semibold">Selected people → My superiors</td><td class="px-3 py-2">Atasan langsung Anda dan seluruh atasan di atasnya.</td></tr>
                                <tr><td class="px-3 py-2 font-semibold">Selected people → My team</td><td class="px-3 py-2">Bawahan langsung Anda. Hanya muncul bila Anda punya bawahan.</td></tr>
                                <tr><td class="px-3 py-2 font-semibold">Everyone</td><td class="px-3 py-2">Semua pengguna yang login (kecuali tamu).</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p>"My superiors" dan "My team" boleh dicentang bersamaan, tetapi minimal satu harus dipilih. Atasan dan bawahan dibaca dari isian <b>Supervisor</b> di data karyawan.</p>
                    <p class="font-semibold text-neutral-900">Siapa boleh melakukan apa?</p>
                    <ul>
                        <li><b>Pemilik &amp; Administrator</b>: semua, termasuk <b>Settings</b> (nama, visibilitas, editor) dan menghapus project.</li>
                        <li><b>Editor</b>: menambah, mengubah, dan menghapus task. Editor selalu bisa membuka project apa pun visibilitasnya. Pemilik menambahkan editor di <b>Settings → Editors</b>.</li>
                        <li><b>Pengguna lain yang bisa melihat</b>: hanya membaca (tombol edit tidak tampil).</li>
                        <li>Administrator dapat melihat semua project.</li>
                    </ul>
                </section>

                <section x-show="tab === 'tips'" class="space-y-3">
                    <ul>
                        <li><b>Tanggal tidak bergeser otomatis.</b> Bila predecessor mundur, geser tanggal task lanjutannya secara manual.</li>
                        <li>Perbarui <b>% Complete</b> secara rutin agar progres summary task dan rata-rata di daftar project akurat.</li>
                        <li>Pakai <b>milestone</b> untuk titik keputusan atau serah terima agar mudah terlihat di Gantt.</li>
                        <li>Untuk project besar, ciutkan fase yang sudah selesai dengan <b>▸</b> agar tampilan ringkas.</li>
                    </ul>
                    <p class="font-semibold text-neutral-900">Tanya jawab</p>
                    <ul>
                        <li><b>Pilihan "My team" tidak muncul?</b> Anda belum tercatat sebagai Supervisor bagi karyawan lain. Hubungi HR/Administrator.</li>
                        <li><b>Atasan tidak bisa melihat project saya?</b> Pastikan visibilitasnya <i>Selected people → My superiors</i> atau <i>Everyone</i>, dan isian Supervisor Anda di data karyawan sudah benar.</li>
                        <li><b>Tidak bisa mengedit project orang lain?</b> Minta pemiliknya menambahkan Anda sebagai <b>Editor</b>.</li>
                        <li><b>Tanggal summary task tidak bisa diubah?</b> Tanggal itu mengikuti subtask. Ubah tanggal subtask-nya.</li>
                    </ul>
                </section>
            </div>

            <footer class="flex items-center justify-between border-t border-neutral-200 px-5 py-3 text-xs text-neutral-500">
                <span>Panduan lengkap aplikasi ada di menu <b>Help</b>.</span>
                <button type="button" @click="open = false" class="rounded-md bg-brand-600 px-3 py-1.5 font-semibold text-white hover:bg-brand-700">Mengerti</button>
            </footer>
        </aside>
    </div>
</div>
