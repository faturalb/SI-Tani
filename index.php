<?php
/**
 * Landing Page Publik Si-Tani — Sistem Informasi Pertanian Terpadu.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

$activeUser = current_user($pdo);
$pageTitle = 'Si-Tani — Sistem Informasi Pertanian Terpadu';
$isAuthOrPublic = true;
$flash = get_flash();

include __DIR__ . '/includes/header.php';
?>
<?php if ($flash !== null): ?>
    <div id="serverFlashData"
         data-type="<?= e($flash['type']) ?>"
         data-message="<?= e($flash['message']) ?>"
         class="hidden"></div>
<?php endif; ?>

<!-- Navbar Publik -->
<header class="bg-white border-b border-gray-200 sticky top-0 z-30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <a href="<?= e(base_url('index.php')) ?>" class="flex items-center gap-3 shrink-0">
            <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                <i data-lucide="sprout" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="font-heading font-bold text-lg text-[#1E293B] leading-none">Si-Tani</div>
                <div class="text-xs text-[#64748B] mt-0.5">Sistem Pertanian Terpadu</div>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-[#64748B]" aria-label="Navigasi landing page">
            <a href="#fitur" class="hover:text-[#00A859] transition-colors">Fitur</a>
            <a href="#cara-kerja" class="hover:text-[#00A859] transition-colors">Cara Kerja</a>
            <a href="#manfaat" class="hover:text-[#00A859] transition-colors">Manfaat</a>
            <a href="#tanya-jawab" class="hover:text-[#00A859] transition-colors">Tanya Jawab</a>
        </nav>

        <div class="flex items-center gap-2 sm:gap-3">
            <?php if ($activeUser !== null): ?>
                <a href="<?= e(base_url($activeUser['peran'] === 'ketua_poktan' ? 'ketua/dashboard.php' : 'petani/dashboard.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold transition-colors btn-touch">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Buka Dasbor</span>
                </a>
            <?php else: ?>
                <a href="<?= e(base_url('auth/login.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-sm font-semibold transition-colors btn-touch">
                    <i data-lucide="log-in" class="w-4 h-4 text-[#64748B]"></i>
                    <span>Masuk</span>
                </a>
                <a href="<?= e(base_url('auth/register.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold transition-colors btn-touch">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Daftar Akun</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Hero Section -->
<section class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#ECFDF5] text-[#00A859] text-xs font-semibold border border-emerald-200">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                    <span>Sistem Pencatatan Usaha Tani Tingkat Kelompok Tani</span>
                </div>
                <h1 class="font-heading font-extrabold text-3xl sm:text-4xl lg:text-5xl text-[#1E293B] leading-tight tracking-tight">
                    Kelola Data Usaha Tani dengan Lebih Teratur.
                </h1>
                <p class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-2xl">
                    Si-Tani membantu petani dan pengurus kelompok tani mencatat data lahan garapan, siklus penanaman, hasil panen, hingga rekapitulasi produksi kelompok dalam satu sistem yang rapi, mudah dibaca, dan tersimpan aman.
                </p>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                    <a href="<?= e(base_url('auth/register.php')) ?>"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-base font-semibold transition-colors btn-touch shadow-sm">
                        <i data-lucide="user-plus" class="w-5 h-5"></i>
                        <span>Mulai Daftar Sekarang</span>
                    </a>
                    <a href="<?= e(base_url('auth/login.php')) ?>"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-[#1E293B] text-base font-semibold transition-colors btn-touch">
                        <i data-lucide="log-in" class="w-5 h-5 text-[#00A859]"></i>
                        <span>Masuk ke Akun</span>
                    </a>
                </div>
            </div>

            <!-- Ringkasan Alur Terpadu -->
            <div class="lg:col-span-5">
                <div class="bg-[#F3F4F6] border border-gray-200 rounded-xl p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                        <span class="font-heading font-bold text-base text-[#1E293B]">Alur Pencatatan Terpadu</span>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-[#ECFDF5] text-[#00A859]">Terhubung Langsung</span>
                    </div>
                    <div class="space-y-3">
                        <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                            <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                                <i data-lucide="map" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-[#1E293B]">1. Data Bidang Lahan</div>
                                <div class="text-xs text-[#64748B]">Luas dalam m² atau Hektar, lokasi, dan status garapan</div>
                            </div>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                <i data-lucide="sprout" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-[#1E293B]">2. Siklus Penanaman</div>
                                <div class="text-xs text-[#64748B]">Mencatat setiap musim tanam secara historis tanpa menimpa</div>
                            </div>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i data-lucide="wheat" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-[#1E293B]">3. Catatan Hasil Panen</div>
                                <div class="text-xs text-[#64748B]">Mendukung panen bertahap maupun panen raya sekaligus</div>
                            </div>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                            <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-[#1E293B]">4. Evaluasi &amp; Rekap Kelompok</div>
                                <div class="text-xs text-[#64748B]">Laporan resmi kelompok tani siap ekspor CSV &amp; cetak PDF</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Fitur Utama -->
<section id="fitur" class="py-12 sm:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-8">
            <h2 class="font-heading font-bold text-2xl sm:text-3xl text-[#1E293B]">Fitur Utama Si-Tani</h2>
            <p class="text-base text-[#64748B] mt-2">Dirancang sederhana agar nyaman digunakan dari telepon genggam maupun komputer di sekretariat kelompok tani.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center mb-4">
                    <i data-lucide="map-pinned" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading font-bold text-base text-[#1E293B] mb-2">Pencatatan Lahan</h3>
                <p class="text-sm text-[#64748B] leading-relaxed">Simpan daftar bidang lahan lengkap dengan konversi satuan m² atau Hektar serta riwayat produktivitas tiap lahan.</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                    <i data-lucide="calendar-clock" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading font-bold text-base text-[#1E293B] mb-2">Siklus Penanaman</h3>
                <p class="text-sm text-[#64748B] leading-relaxed">Catat komoditas, varietas, tanggal tanam, dan perkiraan panen. Satu lahan bisa memiliki banyak riwayat musim tanam.</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <i data-lucide="scale" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading font-bold text-base text-[#1E293B] mb-2">Catatan Panen</h3>
                <p class="text-sm text-[#64748B] leading-relaxed">Input hasil panen dalam satuan kilogram, kuintal, atau ton, baik untuk panen bertahap maupun panen selesai.</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center mb-4">
                    <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading font-bold text-base text-[#1E293B] mb-2">Evaluasi &amp; Rekapitulasi</h3>
                <p class="text-sm text-[#64748B] leading-relaxed">Hitung produktivitas nyata per hektar dan susun laporan resmi kelompok tani yang akurat dari anggota terverifikasi.</p>
            </div>
        </div>
    </div>
</section>

<!-- Cara Kerja 4 Langkah -->
<section id="cara-kerja" class="py-12 sm:py-16 bg-white border-y border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-8">
            <h2 class="font-heading font-bold text-2xl sm:text-3xl text-[#1E293B]">Cara Kerja Si-Tani</h2>
            <p class="text-base text-[#64748B] mt-2">Empat langkah praktis dari pendaftaran hingga penyusunan laporan kelompok.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/60">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] font-heading font-bold flex items-center justify-center">1</span>
                    <h3 class="font-heading font-bold text-base text-[#1E293B]">Daftar Akun</h3>
                </div>
                <p class="text-sm text-[#64748B] leading-relaxed">Petani mendaftar dan memilih kelompok tani tujuannya, atau Ketua Kelompok Tani mendaftarkan kelompoknya.</p>
            </div>
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/60">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-lg bg-amber-50 text-amber-700 font-heading font-bold flex items-center justify-center">2</span>
                    <h3 class="font-heading font-bold text-base text-[#1E293B]">Verifikasi Manual ERDKK</h3>
                </div>
                <p class="text-sm text-[#64748B] leading-relaxed">Ketua Poktan mencocokkan data pemohon dengan arsip fisik ERDKK kelompok sebelum menyetujui keanggotaan.</p>
            </div>
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/60">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-lg bg-blue-50 text-blue-700 font-heading font-bold flex items-center justify-center">3</span>
                    <h3 class="font-heading font-bold text-base text-[#1E293B]">Catat Usaha Tani</h3>
                </div>
                <p class="text-sm text-[#64748B] leading-relaxed">Petani langsung dapat mencatat lahan, jadwal penanaman, dan hasil panen secara mandiri dan terstruktur.</p>
            </div>
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/60">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] font-heading font-bold flex items-center justify-center">4</span>
                    <h3 class="font-heading font-bold text-base text-[#1E293B]">Rekap &amp; Evaluasi</h3>
                </div>
                <p class="text-sm text-[#64748B] leading-relaxed">Petani meninjau produktivitas per musim, sementara Ketua Poktan mencetak rekap resmi anggota terverifikasi.</p>
            </div>
        </div>
    </div>
</section>

<!-- Manfaat Petani & Kelompok Tani -->
<section id="manfaat" class="py-12 sm:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                        <i data-lucide="user" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-[#1E293B]">Manfaat untuk Petani</h3>
                </div>
                <ul class="space-y-3 text-sm text-[#1E293B]">
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#00A859] shrink-0 mt-0.5"></i>
                        <span>Catatan lahan, jadwal tanam, dan hasil panen tidak mudah hilang seperti buku kertas.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#00A859] shrink-0 mt-0.5"></i>
                        <span>Dapat membandingkan hasil panen antarmusim pada bidang lahan yang sama secara obyektif.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#00A859] shrink-0 mt-0.5"></i>
                        <span>Bisa langsung mencatat data usaha tani pribadi meskipun proses verifikasi keanggotaan masih berjalan.</span>
                    </li>
                </ul>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-[#1E293B]">Manfaat untuk Kelompok Tani</h3>
                </div>
                <ul class="space-y-3 text-sm text-[#1E293B]">
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#00A859] shrink-0 mt-0.5"></i>
                        <span>Memudahkan Ketua Poktan memverifikasi anggota sesuai arsip fisik ERDKK kelompok.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#00A859] shrink-0 mt-0.5"></i>
                        <span>Rekapitulasi luas garapan dan produksi komoditas hanya menghitung anggota yang sudah terverifikasi.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#00A859] shrink-0 mt-0.5"></i>
                        <span>Tersedia fitur ekspor CSV dan halaman Cetak Laporan Resmi lengkap dengan kop dan tanda tangan Ketua.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Sederhana -->
<section id="tanya-jawab" class="py-12 sm:py-16 bg-white border-t border-gray-200">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h2 class="font-heading font-bold text-2xl sm:text-3xl text-[#1E293B]">Pertanyaan yang Sering Diajukan</h2>
            <p class="text-base text-[#64748B] mt-2">Penjelasan singkat mengenai penggunaan Si-Tani di tingkat kelompok tani.</p>
        </div>
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/50">
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Apakah petani yang belum diverifikasi tetap bisa mencatat lahan dan panen?</h3>
                <p class="text-sm text-[#64748B] mt-1.5 leading-relaxed">Ya. Petani yang baru mendaftar tetap dapat masuk dan mencatat lahan, penanaman, serta panen pribadinya. Namun, datanya baru akan dihitung ke dalam laporan resmi kelompok setelah Ketua Poktan menyetujui verifikasi keanggotaannya.</p>
            </div>
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/50">
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Bagaimana cara Ketua Kelompok memverifikasi anggota baru?</h3>
                <p class="text-sm text-[#64748B] mt-1.5 leading-relaxed">Ketua Poktan mencocokkan nama, alamat, dan data pemohon secara manual dengan berkas resmi ERDKK yang dimiliki kelompok, lalu menekan tombol Setujui atau Tolak (dengan alasan yang jelas) di halaman Verifikasi Anggota.</p>
            </div>
            <div class="border border-gray-200 rounded-xl p-5 bg-[#F3F4F6]/50">
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Bagaimana jika satu lahan ditanami lebih dari satu kali dalam setahun?</h3>
                <p class="text-sm text-[#64748B] mt-1.5 leading-relaxed">Si-Tani mencatat penanaman sebagai siklus budidaya. Anda dapat menambahkan siklus penanaman baru pada lahan yang sama untuk musim berikutnya tanpa menghapus riwayat panen sebelumnya.</p>
            </div>
        </div>
    </div>
</section>

<!-- Footer Publik -->
<footer class="bg-[#1E293B] text-slate-300 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-[#00A859] text-white flex items-center justify-center">
                <i data-lucide="sprout" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="font-heading font-bold text-white text-base">Si-Tani</div>
                <div class="text-xs text-slate-400">Sistem Informasi Pertanian Terpadu</div>
            </div>
        </div>
        <div class="text-xs text-slate-400">
            Dibangun untuk pencatatan usaha tani dan tata kelola kelompok tani yang tertib.
        </div>
    </div>
</footer>

<div id="toastContainer" class="fixed top-4 right-4 z-[60] space-y-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<script>
    if (window.lucide) {
        lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
    }
</script>
</body>
</html>
