<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Pilihan rentang filter deadline cepat yang diizinkan.
     *
     * @var list<string>
     */
    private const RENTANG_VALID = [
        'semua',
        'mendesak',
        'terlambat',
        'hari-ini',
        'dua-hari',
        'tujuh-hari',
    ];

    /**
     * Menampilkan halaman utama Task Tracker beserta ringkasan, peringatan, filter, dan daftar tugas.
     */
    public function index(Request $request): View
    {
        // Ambil seluruh tugas terurut otomatis: tugas aktif di atas urut deadline terdekat,
        // lalu tugas selesai di bawah (tetap urut deadline terdekat)
        $semuaTugas = Task::query()
            ->orderByRaw("CASE WHEN status = 'selesai' THEN 1 ELSE 0 END ASC")
            ->orderBy('deadline')
            ->orderByRaw('LOWER(judul) ASC')
            ->get();

        // Hitung ringkasan statistik dari seluruh tugas di database
        $statistik = [
            'total' => $semuaTugas->count(),
            'belum' => $semuaTugas->where('status', Task::STATUS_BELUM)->count(),
            'dikerjakan' => $semuaTugas->where('status', Task::STATUS_DIKERJAKAN)->count(),
            'selesai' => $semuaTugas->where('status', Task::STATUS_SELESAI)->count(),
        ];

        // Hitung jumlah peringatan deadline untuk banner atas
        $jumlahTerlambat = 0;
        $jumlahMendekat = 0;
        foreach ($semuaTugas as $tugas) {
            $info = $tugas->info_peringatan;
            if ($info === null) {
                continue;
            }
            if ($info['tingkat'] === 'terlambat') {
                $jumlahTerlambat++;
            } else {
                $jumlahMendekat++;
            }
        }

        // Ambil daftar mata kuliah unik (tidak dobel walau berbeda huruf besar/kecil)
        $daftarMatkul = $this->ambilDaftarMatkulUnik($semuaTugas);

        // Baca & rapikan parameter filter dari query string
        $filter = $this->bacaFilter($request, $daftarMatkul);

        // Terapkan filter gabungan ke daftar tugas yang sudah diurutkan
        $tugasTampil = $this->saringTugas($semuaTugas, $filter);

        // Tentukan apakah form sedang berada pada mode Ubah Tugas
        $idEdit = old('_edit_id', $request->query('edit'));
        $tugasEdit = null;
        if (is_numeric($idEdit)) {
            $tugasEdit = $semuaTugas->firstWhere('id', (int) $idEdit);
        }

        // Tanggal hari ini dalam bahasa Indonesia untuk ditampilkan di header
        $tanggalHariIni = Carbon::today(config('app.timezone'))
            ->locale('id')
            ->isoFormat('dddd, D MMMM YYYY');

        return view('tasks.index', [
            'tanggalHariIni' => $tanggalHariIni,
            'statistik' => $statistik,
            'jumlahTerlambat' => $jumlahTerlambat,
            'jumlahMendekat' => $jumlahMendekat,
            'daftarMatkul' => $daftarMatkul,
            'filter' => $filter,
            'queryFilter' => $this->filterKeQuery($filter),
            'tugasTampil' => $tugasTampil,
            'totalTugas' => $semuaTugas->count(),
            'tugasEdit' => $tugasEdit,
            'labelStatus' => Task::LABEL_STATUS,
        ]);
    }

    /**
     * Menyimpan tugas baru ke database SQLite.
     */
    public function store(TaskRequest $request): RedirectResponse
    {
        Task::create($request->validated());

        return redirect()
            ->route('tasks.index', $this->ambilQueryFilterDariRequest($request))
            ->with('sukses', 'Tugas baru berhasil ditambahkan.');
    }

    /**
     * Memperbarui data tugas yang sudah ada di database SQLite.
     */
    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return redirect()
            ->route('tasks.index', $this->ambilQueryFilterDariRequest($request))
            ->with('sukses', 'Perubahan tugas berhasil disimpan.');
    }

    /**
     * Mengubah status tugas secara cepat dari kartu (dropdown atau tombol Tandai Selesai).
     */
    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Task::LABEL_STATUS))],
        ], [
            'status.required' => 'Status tugas wajib dipilih.',
            'status.in' => 'Status tugas tidak valid.',
        ]);

        $task->update(['status' => $validated['status']]);

        $query = $this->ambilQueryFilterDariRequest($request);
        if ($request->filled('edit')) {
            $query['edit'] = $request->input('edit');
        }

        return redirect()
            ->route('tasks.index', $query)
            ->with('sukses', "Status \"{$task->judul}\" diubah menjadi {$task->label_status}.");
    }

    /**
     * Menghapus tugas dari database SQLite.
     */
    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $judul = $task->judul;
        $idTerhapus = $task->id;
        $task->delete();

        $query = $this->ambilQueryFilterDariRequest($request);
        // Jika tugas yang dihapus sedang dibuka di form edit, keluarkan dari mode edit
        if ($request->filled('edit') && (int) $request->input('edit') !== $idTerhapus) {
            $query['edit'] = $request->input('edit');
        }

        return redirect()
            ->route('tasks.index', $query)
            ->with('sukses', "Tugas \"{$judul}\" telah dihapus.");
    }

    /**
     * Mengumpulkan daftar mata kuliah unik secara case-insensitive lalu mengurutkannya A-Z.
     *
     * @param  Collection<int, Task>  $semuaTugas
     * @return list<string>
     */
    private function ambilDaftarMatkulUnik(Collection $semuaTugas): array
    {
        $peta = [];

        foreach ($semuaTugas as $tugas) {
            $nama = trim($tugas->mata_kuliah);
            $kunci = mb_strtolower($nama, 'UTF-8');
            if ($kunci !== '' && ! isset($peta[$kunci])) {
                $peta[$kunci] = $nama;
            }
        }

        $daftar = array_values($peta);
        usort($daftar, static fn (string $a, string $b): int => strnatcasecmp($a, $b));

        return $daftar;
    }

    /**
     * Membaca dan memvalidasi parameter filter dari query string.
     *
     * @param  list<string>  $daftarMatkul
     * @return array{matkul: string, rentang: string, tanggal: string, status: string}
     */
    private function bacaFilter(Request $request, array $daftarMatkul): array
    {
        $matkulInput = mb_strtolower(trim((string) $request->query('matkul', 'semua')), 'UTF-8');
        $matkulValid = array_map(
            static fn (string $nama): string => mb_strtolower($nama, 'UTF-8'),
            $daftarMatkul
        );
        $matkul = in_array($matkulInput, $matkulValid, true) ? $matkulInput : 'semua';

        $statusInput = trim((string) $request->query('status', 'semua'));
        $status = array_key_exists($statusInput, Task::LABEL_STATUS) ? $statusInput : 'semua';

        $tanggalInput = trim((string) $request->query('tanggal', ''));
        $tanggalObj = $tanggalInput !== '' ? Carbon::createFromFormat('!Y-m-d', $tanggalInput) : false;
        $tanggal = ($tanggalObj !== false && $tanggalObj->format('Y-m-d') === $tanggalInput)
            ? $tanggalInput
            : '';

        $rentangInput = trim((string) $request->query('rentang', 'semua'));
        $rentang = in_array($rentangInput, self::RENTANG_VALID, true) ? $rentangInput : 'semua';

        // Tanggal spesifik dan rentang cepat saling menggantikan agar hasil tidak membingungkan
        if ($tanggal !== '') {
            $rentang = 'semua';
        }

        return [
            'matkul' => $matkul,
            'rentang' => $rentang,
            'tanggal' => $tanggal,
            'status' => $status,
        ];
    }

    /**
     * Menyaring koleksi tugas berdasarkan mata kuliah, status, tanggal spesifik, atau rentang cepat.
     *
     * @param  Collection<int, Task>  $semuaTugas
     * @param  array{matkul: string, rentang: string, tanggal: string, status: string}  $filter
     * @return Collection<int, Task>
     */
    private function saringTugas(Collection $semuaTugas, array $filter): Collection
    {
        return $semuaTugas->filter(static function (Task $tugas) use ($filter): bool {
            // 1. Filter mata kuliah (tidak membedakan huruf besar/kecil)
            if (
                $filter['matkul'] !== 'semua' &&
                mb_strtolower(trim($tugas->mata_kuliah), 'UTF-8') !== $filter['matkul']
            ) {
                return false;
            }

            // 2. Filter status
            if ($filter['status'] !== 'semua' && $tugas->status !== $filter['status']) {
                return false;
            }

            // 3. Filter tanggal deadline tertentu
            if ($filter['tanggal'] !== '' && $tugas->deadline->format('Y-m-d') !== $filter['tanggal']) {
                return false;
            }

            // 4. Filter rentang deadline cepat
            if ($filter['tanggal'] === '' && $filter['rentang'] !== 'semua') {
                $selisih = $tugas->selisih_hari;

                return match ($filter['rentang']) {
                    // Tugas aktif yang sudah lewat atau tinggal <= 2 hari
                    'mendesak' => $tugas->status !== Task::STATUS_SELESAI && $selisih <= 2,
                    // Tugas aktif yang sudah melewati deadline
                    'terlambat' => $tugas->status !== Task::STATUS_SELESAI && $selisih < 0,
                    'hari-ini' => $selisih === 0,
                    'dua-hari' => $selisih >= 0 && $selisih <= 2,
                    'tujuh-hari' => $selisih >= 0 && $selisih <= 7,
                    default => true,
                };
            }

            return true;
        })->values();
    }

    /**
     * Mengubah array filter aktif menjadi parameter query string yang ringkas.
     *
     * @param  array{matkul: string, rentang: string, tanggal: string, status: string}  $filter
     * @return array<string, string>
     */
    private function filterKeQuery(array $filter): array
    {
        $query = [];

        if ($filter['matkul'] !== 'semua') {
            $query['matkul'] = $filter['matkul'];
        }
        if ($filter['rentang'] !== 'semua') {
            $query['rentang'] = $filter['rentang'];
        }
        if ($filter['tanggal'] !== '') {
            $query['tanggal'] = $filter['tanggal'];
        }
        if ($filter['status'] !== 'semua') {
            $query['status'] = $filter['status'];
        }

        return $query;
    }

    /**
     * Mengambil filter aktif yang dikirimkan bersama form aksi agar halaman tetap berada di filter yang sama.
     *
     * @return array<string, string>
     */
    private function ambilQueryFilterDariRequest(Request $request): array
    {
        $query = [];

        foreach (['matkul', 'rentang', 'tanggal', 'status'] as $kunci) {
            $nilai = trim((string) $request->input("filter_{$kunci}", ''));
            if ($nilai !== '' && $nilai !== 'semua') {
                $query[$kunci] = $nilai;
            }
        }

        return $query;
    }
}
