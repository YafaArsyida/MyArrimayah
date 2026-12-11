<?php

namespace App\Services\Akademik;

use App\Http\Controllers\HelperController;
use App\Models\Ekstrakurikuler;
use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pegawai;
use App\Models\PenempatanEkstrakurikuler;
use App\Models\PenempatanSiswa;
use App\Models\PenugasanGuru;
use App\Models\PenugasanWaliKelas;

/**
 * Sumber data Dashboard Akademik.
 *
 * Seluruh angka diambil langsung dari database dan difilter berdasarkan
 * jenjang serta tahun ajar yang dipilih. Hasil perhitungan di-cache per
 * kombinasi parameter selama satu siklus request agar empat komponen Livewire
 * tidak mengulang query yang sama.
 */
class AkademikDashboardDataService
{
    private static ?array $cache = null;

    private static ?string $cacheKey = null;

    public static function statistik($jenjangId = null, $tahunAjarId = null): array
    {
        $context = self::context($jenjangId, $tahunAjarId);

        if (! $context) {
            return [];
        }

        return [
            [
                'label' => 'Total Siswa',
                'value' => $context['total_siswa'],
                'deskripsi' => 'Siswa ditempatkan pada jenjang ini',
                'icon' => 'mdi-account-school-outline',
                'tone' => 'primary',
            ],
            [
                'label' => 'Total Guru',
                'value' => $context['total_guru'],
                'deskripsi' => 'Guru terdaftar pada jenjang ini',
                'icon' => 'mdi-account-tie-outline',
                'tone' => 'success',
            ],
            [
                'label' => 'Total Kelas',
                'value' => $context['total_kelas'],
                'deskripsi' => 'Kelas aktif pada tahun ajar ini',
                'icon' => 'mdi-home-outline',
                'tone' => 'warning',
            ],
            [
                'label' => 'Mata Pelajaran',
                'value' => $context['total_mapel'],
                'deskripsi' => 'Mata pelajaran pada jenjang ini',
                'icon' => 'mdi-book-open-outline',
                'tone' => 'info',
            ],
        ];
    }

    public static function distribusiKelas($jenjangId = null, $tahunAjarId = null): array
    {
        $context = self::context($jenjangId, $tahunAjarId);

        if (! $context) {
            return ['labels' => [], 'values' => []];
        }

        return [
            'labels' => $context['distribusi_labels'],
            'values' => $context['distribusi_values'],
        ];
    }

    public static function komposisiGuru($jenjangId = null, $tahunAjarId = null): array
    {
        $context = self::context($jenjangId, $tahunAjarId);

        if (! $context) {
            return ['labels' => [], 'values' => [], 'colors' => [], 'details' => [], 'total' => 0];
        }

        $palette = ['#0ab39c', '#f7b84b', '#405189', '#f06548', '#299cdb', '#6f42c1'];

        $labels = [];
        $values = [];
        $colors = [];
        $details = [];

        foreach ($context['guru_status'] as $index => $row) {
            $label = $row['status'] ?: 'Belum diisi';
            $color = $palette[$index % count($palette)];

            $labels[] = $label;
            $values[] = (int) $row['total'];
            $colors[] = $color;
            $details[] = [
                'label' => $label,
                'value' => (int) $row['total'],
                'tone' => 'success',
                'color' => $color,
            ];
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'colors' => $colors,
            'total' => $context['total_guru'],
            'details' => $details,
        ];
    }

    public static function informasiPembelajaran($jenjangId = null, $tahunAjarId = null): array
    {
        $context = self::context($jenjangId, $tahunAjarId);

        if (! $context) {
            return [];
        }

        return [
            'penugasan_guru' => [
                'judul' => 'Penugasan Guru',
                'icon' => 'mdi-book-account-outline',
                'tone' => 'primary',
                'total' => $context['penugasan_total'],
                'utama_label' => 'Sudah terjadwal',
                'utama_value' => $context['penugasan_terjadwal'],
                'persen' => self::percentage($context['penugasan_terjadwal'], $context['penugasan_total']),
                'bar' => 'success',
                'rincian' => [
                    [
                        'label' => 'Terjadwal',
                        'value' => $context['penugasan_terjadwal'],
                        'tone' => 'success',
                    ],
                    [
                        'label' => 'Belum terjadwal',
                        'value' => $context['penugasan_belum'],
                        'tone' => 'warning',
                    ],
                ],
            ],
            'wali_kelas' => [
                'judul' => 'Wali Kelas',
                'icon' => 'mdi-account-star-outline',
                'tone' => 'success',
                'total' => $context['total_kelas'],
                'utama_label' => 'Sudah memiliki wali kelas',
                'utama_value' => $context['wali_sudah'],
                'persen' => self::percentage($context['wali_sudah'], $context['total_kelas']),
                'bar' => 'success',
                'rincian' => [
                    [
                        'label' => 'Sudah memiliki',
                        'value' => $context['wali_sudah'],
                        'tone' => 'success',
                    ],
                    [
                        'label' => 'Belum memiliki',
                        'value' => $context['wali_belum'],
                        'tone' => 'warning',
                    ],
                ],
            ],
            'ekstrakurikuler' => [
                'judul' => 'Ekstrakurikuler',
                'icon' => 'mdi-run',
                'tone' => 'info',
                'total_kegiatan' => $context['ekstra_total'],
                'peserta_aktif' => $context['ekstra_peserta'],
            ],
        ];
    }

    public static function ringkasanAkademik($jenjangId = null, $tahunAjarId = null): array
    {
        $context = self::context($jenjangId, $tahunAjarId);

        if (! $context) {
            return [];
        }

        return [
            [
                'label' => 'Siswa sudah ditempatkan',
                'value' => number_format($context['total_siswa'], 0, ',', '.'),
                'icon' => 'mdi-account-check-outline',
                'tone' => 'success',
            ],
            [
                'label' => 'Kelas belum memiliki wali kelas',
                'value' => number_format($context['wali_belum'], 0, ',', '.'),
                'icon' => 'mdi-account-clock-outline',
                'tone' => 'warning',
            ],
            [
                'label' => 'Jadwal mengajar tersedia',
                'value' => number_format($context['penugasan_terjadwal'], 0, ',', '.'),
                'icon' => 'mdi-calendar-check-outline',
                'tone' => 'primary',
            ],
            [
                'label' => 'Mata pelajaran dengan penugasan',
                'value' => $context['mapel_dengan_penugasan'].' / '.$context['total_mapel'],
                'icon' => 'mdi-book-check-outline',
                'tone' => 'info',
                'persen' => self::percentage($context['mapel_dengan_penugasan'], $context['total_mapel']),
            ],
        ];
    }

    private static function context($jenjangId, $tahunAjarId): array
    {
        $jenjangId = (int) $jenjangId;
        $tahunAjarId = (int) $tahunAjarId;

        if ($jenjangId <= 0 || $tahunAjarId <= 0) {
            return [];
        }

        $cacheKey = $jenjangId.'|'.$tahunAjarId;

        if (self::$cache !== null && self::$cacheKey === $cacheKey) {
            return self::$cache;
        }

        $totalSiswa = PenempatanSiswa::query()
            ->where('ms_jenjang_id', $jenjangId)
            ->where('ms_tahun_ajar_id', $tahunAjarId)
            ->distinct()
            ->count('ms_siswa_id');

        $kelasQuery = Kelas::query()
            ->where('ms_jenjang_id', $jenjangId)
            ->where('ms_tahun_ajar_id', $tahunAjarId);

        $totalKelas = (clone $kelasQuery)->count();

        $distribusi = (clone $kelasQuery)
            ->withCount(['ms_penempatan_siswa' => function ($query) use ($tahunAjarId) {
                $query->where('ms_tahun_ajar_id', $tahunAjarId);
            }])
            ->orderBy('urutan')
            ->orderBy('nama_kelas')
            ->get(['ms_kelas_id', 'nama_kelas']);

        $guruQuery = self::guruQuery($jenjangId);

        $totalGuru = (clone $guruQuery)->count();

        $guruStatus = (clone $guruQuery)
            ->select('status_kepegawaian')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status_kepegawaian')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status_kepegawaian,
                'total' => (int) $row->total,
            ])
            ->all();

        $totalMapel = MataPelajaran::query()
            ->where('ms_jenjang_id', $jenjangId)
            ->count();

        $penugasanQuery = PenugasanGuru::query()
            ->where('ms_tahun_ajar_id', $tahunAjarId)
            ->whereHas('ms_kelas', function ($query) use ($jenjangId, $tahunAjarId) {
                $query->where('ms_jenjang_id', $jenjangId)
                    ->where('ms_tahun_ajar_id', $tahunAjarId);
            });

        $penugasanTotal = (clone $penugasanQuery)->count();

        $penugasanTerjadwal = (clone $penugasanQuery)
            ->whereHas('jadwal_mengajar')
            ->count();

        $mapelDenganPenugasan = (clone $penugasanQuery)
            ->whereNotNull('ms_mata_pelajaran_id')
            ->distinct()
            ->count('ms_mata_pelajaran_id');

        $waliSudah = PenugasanWaliKelas::query()
            ->where('ms_tahun_ajar_id', $tahunAjarId)
            ->whereHas('ms_kelas', function ($query) use ($jenjangId, $tahunAjarId) {
                $query->where('ms_jenjang_id', $jenjangId)
                    ->where('ms_tahun_ajar_id', $tahunAjarId);
            })
            ->distinct()
            ->count('ms_kelas_id');

        $waliSudah = (int) min($waliSudah, $totalKelas);
        $waliBelum = max($totalKelas - $waliSudah, 0);

        $ekstrakurikulerQuery = Ekstrakurikuler::query()
            ->where('ms_jenjang_id', $jenjangId)
            ->where('ms_tahun_ajar_id', $tahunAjarId);

        $ekstraTotal = (clone $ekstrakurikulerQuery)->count();

        $ekstraIds = (clone $ekstrakurikulerQuery)->pluck('ms_ekstrakurikuler_id');

        $ekstraPeserta = $ekstraIds->isEmpty()
            ? 0
            : PenempatanEkstrakurikuler::query()
                ->whereIn('ms_ekstrakurikuler_id', $ekstraIds)
                ->distinct()
                ->count('ms_penempatan_siswa_id');

        $context = [
            'total_siswa' => (int) $totalSiswa,
            'total_guru' => (int) $totalGuru,
            'total_kelas' => (int) $totalKelas,
            'total_mapel' => (int) $totalMapel,
            'guru_status' => $guruStatus,
            'penugasan_total' => (int) $penugasanTotal,
            'penugasan_terjadwal' => (int) $penugasanTerjadwal,
            'penugasan_belum' => max((int) $penugasanTotal - (int) $penugasanTerjadwal, 0),
            'wali_sudah' => $waliSudah,
            'wali_belum' => $waliBelum,
            'ekstra_total' => (int) $ekstraTotal,
            'ekstra_peserta' => (int) $ekstraPeserta,
            'mapel_dengan_penugasan' => (int) $mapelDenganPenugasan,
            'distribusi_labels' => $distribusi->pluck('nama_kelas')->all(),
            'distribusi_values' => $distribusi->pluck('ms_penempatan_siswa_count')
                ->map(fn ($value) => (int) $value)
                ->all(),
        ];

        self::$cacheKey = $cacheKey;
        self::$cache = $context;

        return $context;
    }

    private static function guruQuery(int $jenjangId)
    {
        $guruJabatanIds = Jabatan::query()
            ->get()
            ->filter(fn (Jabatan $jabatan) => HelperController::mapRoleDariJabatan($jabatan->ms_jabatan_id) === 'GURU')
            ->modelKeys();

        return Pegawai::query()
            ->where('ms_jenjang_id', $jenjangId)
            ->where(function ($query) use ($guruJabatanIds) {
                $query->where('jenis_pegawai', 'GURU');

                if ($guruJabatanIds) {
                    $query->orWhereIn('ms_jabatan_id', $guruJabatanIds);
                }
            });
    }

    private static function percentage($value, $total): int
    {
        $total = (int) $total;

        if ($total <= 0) {
            return 0;
        }

        return (int) round(((int) $value / $total) * 100);
    }
}
