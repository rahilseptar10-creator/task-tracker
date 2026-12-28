<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Kunci tanggal uji agar perhitungan selisih hari deterministik
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 12, 0, 0, 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_halaman_awal_kosong_menampilkan_empty_state_dan_tanpa_local_storage(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Belum ada tugas kuliah.');
        $response->assertDontSee('id="banner-peringatan"', false);
        $response->assertViewHas('statistik', [
            'total' => 0,
            'belum' => 0,
            'dikerjakan' => 0,
            'selesai' => 0,
        ]);
    }

    public function test_validasi_input_wajib_dan_status_tidak_valid(): void
    {
        $this->post('/tasks', [
            'judul' => '   ',
            'mata_kuliah' => '',
            'deadline' => 'bukan-tanggal',
            'status' => 'tidak-valid',
        ])
            ->assertSessionHasErrors([
                'judul' => 'Judul tugas wajib diisi.',
                'mata_kuliah' => 'Mata kuliah wajib diisi.',
                'deadline' => 'Pilih tanggal deadline yang valid.',
                'status' => 'Status tugas tidak valid.',
            ]);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_crud_tugas_tersimpan_dan_terhapus_di_database_sqlite(): void
    {
        // Tambah
        $this->post('/tasks', [
            'judul' => 'Laporan Modul 3',
            'mata_kuliah' => 'Algoritma',
            'deadline' => '2026-12-30',
            'status' => 'belum',
            'catatan' => 'Format PDF',
        ])->assertRedirect('/')->assertSessionHas('sukses');

        $task = Task::firstOrFail();
        $this->assertSame('Laporan Modul 3', $task->judul);
        $this->assertSame('Format PDF', $task->catatan);

        // Ubah
        $this->put("/tasks/{$task->id}", [
            'judul' => 'Laporan Modul 3 Revisi',
            'mata_kuliah' => 'Algoritma Lanjut',
            'deadline' => '2027-01-02',
            'status' => 'dikerjakan',
            'catatan' => 'Sudah diperbaiki',
        ])->assertRedirect('/')->assertSessionHas('sukses');

        $task->refresh();
        $this->assertSame('Laporan Modul 3 Revisi', $task->judul);
        $this->assertSame('dikerjakan', $task->status);
        $this->assertSame('2027-01-02', $task->deadline->format('Y-m-d'));

        // Ubah status cepat
        $this->patch("/tasks/{$task->id}/status", [
            'status' => 'selesai',
        ])->assertRedirect('/')->assertSessionHas('sukses');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'selesai',
        ]);

        // Hapus
        $this->delete("/tasks/{$task->id}")
            ->assertRedirect('/')
            ->assertSessionHas('sukses');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_pengurutan_otomatis_dan_peringatan_deadline(): void
    {
        Task::create(['judul' => 'Tugas Aman', 'mata_kuliah' => 'Basis Data', 'deadline' => '2027-01-02', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas Selesai Lewat', 'mata_kuliah' => 'Jaringan', 'deadline' => '2026-12-25', 'status' => 'selesai']);
        Task::create(['judul' => 'Tugas H-2', 'mata_kuliah' => 'Jaringan', 'deadline' => '2026-12-30', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas Lewat', 'mata_kuliah' => 'Algoritma', 'deadline' => '2026-12-26', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas Hari Ini', 'mata_kuliah' => 'Basis Data', 'deadline' => '2026-12-28', 'status' => 'dikerjakan']);
        Task::create(['judul' => 'Tugas Besok', 'mata_kuliah' => 'algoritma', 'deadline' => '2026-12-29', 'status' => 'belum']);

        $response = $this->get('/');
        $response->assertStatus(200);

        $tugasTampil = $response->viewData('tugasTampil');
        $urutan = $tugasTampil->pluck('judul')->all();

        $this->assertSame([
            'Tugas Lewat',
            'Tugas Hari Ini',
            'Tugas Besok',
            'Tugas H-2',
            'Tugas Aman',
            'Tugas Selesai Lewat',
        ], $urutan);

        // Cek label peringatan per kondisi
        $this->assertSame('Terlambat 2 hari', $tugasTampil[0]->info_peringatan['label']);
        $this->assertSame('Deadline hari ini!', $tugasTampil[1]->info_peringatan['label']);
        $this->assertSame('Tinggal 1 hari lagi', $tugasTampil[2]->info_peringatan['label']);
        $this->assertSame('Tinggal 2 hari lagi', $tugasTampil[3]->info_peringatan['label']);
        $this->assertNull($tugasTampil[4]->info_peringatan);
        $this->assertNull($tugasTampil[5]->info_peringatan);

        // Cek jumlah banner peringatan dan deduplikasi mata kuliah
        $response->assertViewHas('jumlahTerlambat', 1);
        $response->assertViewHas('jumlahMendekat', 3);
        $response->assertViewHas('daftarMatkul', ['Algoritma', 'Basis Data', 'Jaringan']);
        $response->assertSee('1 tugas sudah lewat deadline dan 3 tugas deadline hari ini atau tinggal ≤ 2 hari.');
    }

    public function test_filter_mata_kuliah_tanggal_rentang_status_dan_kombinasi(): void
    {
        Task::create(['judul' => 'Tugas Lewat', 'mata_kuliah' => 'Algoritma', 'deadline' => '2026-12-26', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas Hari Ini', 'mata_kuliah' => 'Basis Data', 'deadline' => '2026-12-28', 'status' => 'dikerjakan']);
        Task::create(['judul' => 'Tugas Besok', 'mata_kuliah' => 'algoritma', 'deadline' => '2026-12-29', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas H-2', 'mata_kuliah' => 'Jaringan', 'deadline' => '2026-12-30', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas Aman', 'mata_kuliah' => 'Basis Data', 'deadline' => '2027-01-01', 'status' => 'belum']);
        Task::create(['judul' => 'Tugas Selesai Lewat', 'mata_kuliah' => 'Jaringan', 'deadline' => '2026-12-25', 'status' => 'selesai']);

        // Filter mata kuliah (case-insensitive)
        $this->get('/?matkul=algoritma')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Lewat', 'Tugas Besok']);

        // Rentang cepat
        $this->get('/?rentang=mendesak')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Lewat', 'Tugas Hari Ini', 'Tugas Besok', 'Tugas H-2']);

        $this->get('/?rentang=terlambat')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Lewat']);

        $this->get('/?rentang=hari-ini')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Hari Ini']);

        $this->get('/?rentang=dua-hari')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Hari Ini', 'Tugas Besok', 'Tugas H-2']);

        $this->get('/?rentang=tujuh-hari')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Hari Ini', 'Tugas Besok', 'Tugas H-2', 'Tugas Aman']);

        // Tanggal tertentu menggantikan rentang cepat
        $this->get('/?rentang=terlambat&tanggal=2026-12-29')
            ->assertViewHas('filter', fn ($f) => $f['rentang'] === 'semua' && $f['tanggal'] === '2026-12-29')
            ->assertViewHas('tugasTampil', fn ($list) => $list->pluck('judul')->all() === ['Tugas Besok']);

        // Kombinasi tanpa hasil
        $this->get('/?tanggal=2026-12-29&status=selesai')
            ->assertSee('Tidak ada tugas yang cocok dengan filter.');
    }

    public function test_mode_edit_dan_hapus_tugas_yang_sedang_diedit(): void
    {
        $task = Task::create([
            'judul' => 'Ujian Tengah',
            'mata_kuliah' => 'Statistika',
            'deadline' => '2026-12-30',
            'status' => 'belum',
        ]);

        // Masuk mode edit
        $this->get("/?edit={$task->id}")
            ->assertStatus(200)
            ->assertSee('Ubah Tugas')
            ->assertSee('Batal Ubah');

        // Hapus tugas yang sedang diedit -> redirect tanpa parameter edit
        $this->delete("/tasks/{$task->id}", ['edit' => $task->id])
            ->assertRedirect('/');
    }
}
