@extends('layouts.app')

@section('title', 'Task Tracker Tugas Kuliah')

@section('content')
  {{-- Ringkasan jumlah tugas berdasarkan status (dari seluruh data di database) --}}
  <section class="ringkasan" aria-label="Ringkasan status tugas">
    <div class="kartu-stat">
      <span class="stat-label">Total Tugas</span>
      <strong class="stat-angka" id="stat-total">{{ $statistik['total'] }}</strong>
    </div>
    <div class="kartu-stat stat-belum">
      <span class="stat-label">Belum</span>
      <strong class="stat-angka" id="stat-belum">{{ $statistik['belum'] }}</strong>
    </div>
    <div class="kartu-stat stat-dikerjakan">
      <span class="stat-label">Dikerjakan</span>
      <strong class="stat-angka" id="stat-dikerjakan">{{ $statistik['dikerjakan'] }}</strong>
    </div>
    <div class="kartu-stat stat-selesai">
      <span class="stat-label">Selesai</span>
      <strong class="stat-angka" id="stat-selesai">{{ $statistik['selesai'] }}</strong>
    </div>
  </section>

  {{-- Banner peringatan otomatis jika ada tugas terlambat atau tinggal <= 2 hari --}}
  @if ($jumlahTerlambat > 0 || $jumlahMendekat > 0)
    @php
      $bagianPesan = [];
      if ($jumlahTerlambat > 0) {
          $bagianPesan[] = "{$jumlahTerlambat} tugas sudah lewat deadline";
      }
      if ($jumlahMendekat > 0) {
          $bagianPesan[] = "{$jumlahMendekat} tugas deadline hari ini atau tinggal ≤ 2 hari";
      }
    @endphp
    <section
      id="banner-peringatan"
      class="banner-peringatan {{ $jumlahTerlambat === 0 ? 'hanya-mendekat' : '' }}"
      role="alert"
    >
      <div class="banner-teks">
        <span class="banner-ikon" aria-hidden="true">⚠</span>
        <div>
          <strong id="banner-judul">
            {{ $jumlahTerlambat > 0 ? 'Peringatan: Ada Tugas Melewati Deadline!' : 'Deadline Sudah Dekat!' }}
          </strong>
          <p id="banner-deskripsi">{{ implode(' dan ', $bagianPesan) }}.</p>
        </div>
      </div>
      <a
        href="{{ route('tasks.index', ['rentang' => 'mendesak']) }}"
        class="tombol tombol-peringatan"
        id="tombol-lihat-mendesak"
      >
        Lihat Mendesak
      </a>
    </section>
  @endif

  {{-- Tata letak utama: form di samping (desktop) dan daftar tugas --}}
  <div class="grid-utama">
    {{-- Form tambah / ubah tugas --}}
    <section
      class="panel panel-form"
      aria-labelledby="judul-form"
      data-sedang-edit="{{ $tugasEdit ? 'true' : 'false' }}"
    >
      <h2 id="judul-form">{{ $tugasEdit ? 'Ubah Tugas' : 'Tambah Tugas Baru' }}</h2>

      <form
        id="form-tugas"
        method="POST"
        action="{{ $tugasEdit ? route('tasks.update', $tugasEdit) : route('tasks.store') }}"
        novalidate
      >
        @csrf
        @if ($tugasEdit)
          @method('PUT')
          <input type="hidden" name="_edit_id" value="{{ $tugasEdit->id }}" />
        @endif

        {{-- Kirim filter aktif agar halaman kembali ke tampilan filter semula setelah submit --}}
        @foreach ($queryFilter as $kunci => $nilai)
          <input type="hidden" name="filter_{{ $kunci }}" value="{{ $nilai }}" />
        @endforeach

        <div class="grup-input">
          <label for="input-judul">Judul Tugas <span class="wajib">*</span></label>
          <input
            type="text"
            id="input-judul"
            name="judul"
            value="{{ old('judul', $tugasEdit?->judul ?? '') }}"
            placeholder="Contoh: Laporan Praktikum Modul 3"
            maxlength="120"
            required
          />
        </div>

        <div class="grup-input">
          <label for="input-matkul">Mata Kuliah <span class="wajib">*</span></label>
          <input
            type="text"
            id="input-matkul"
            name="mata_kuliah"
            list="daftar-matkul-saran"
            value="{{ old('mata_kuliah', $tugasEdit?->mata_kuliah ?? '') }}"
            placeholder="Contoh: Algoritma & Struktur Data"
            maxlength="80"
            required
          />
          {{-- Daftar saran otomatis dari mata kuliah yang pernah disimpan di database --}}
          <datalist id="daftar-matkul-saran">
            @foreach ($daftarMatkul as $namaMatkul)
              <option value="{{ $namaMatkul }}"></option>
            @endforeach
          </datalist>
        </div>

        <div class="baris-dua-kolom">
          <div class="grup-input">
            <label for="input-deadline">Deadline <span class="wajib">*</span></label>
            <input
              type="date"
              id="input-deadline"
              name="deadline"
              value="{{ old('deadline', $tugasEdit?->deadline?->format('Y-m-d') ?? '') }}"
              required
            />
          </div>

          <div class="grup-input">
            <label for="input-status">Status</label>
            @php
              $statusTerpilih = old('status', $tugasEdit?->status ?? 'belum');
            @endphp
            <select id="input-status" name="status">
              @foreach ($labelStatus as $nilaiStatus => $teksStatus)
                <option value="{{ $nilaiStatus }}" @selected($statusTerpilih === $nilaiStatus)>
                  {{ $teksStatus }}
                </option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="grup-input">
          <label for="input-catatan">Catatan (opsional)</label>
          <textarea
            id="input-catatan"
            name="catatan"
            rows="2"
            maxlength="300"
            placeholder="Contoh: Kumpulkan PDF di LMS sebelum jam 23.59"
          >{{ old('catatan', $tugasEdit?->catatan ?? '') }}</textarea>
        </div>

        {{-- Pesan validasi server dari Laravel --}}
        @if ($errors->any())
          <p id="pesan-error" class="pesan-error" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="aksi-form">
          <button type="submit" class="tombol tombol-utama" id="tombol-simpan">
            {{ $tugasEdit ? 'Simpan Perubahan' : 'Simpan Tugas' }}
          </button>
          @if ($tugasEdit)
            <a
              href="{{ route('tasks.index', $queryFilter) }}"
              class="tombol tombol-sekunder"
              id="tombol-batal"
            >
              Batal Ubah
            </a>
          @endif
        </div>
      </form>
    </section>

    {{-- Area filter dan daftar tugas --}}
    <section class="panel panel-daftar" aria-label="Daftar tugas kuliah">
      <div class="kepala-daftar">
        <h2>Daftar Tugas</h2>
        <p class="info-hasil" id="info-hasil">
          @if ($totalTugas === 0)
            Belum ada tugas
          @elseif ($tugasTampil->count() === $totalTugas)
            Menampilkan {{ $tugasTampil->count() }} tugas · Urut deadline terdekat
          @else
            Menampilkan {{ $tugasTampil->count() }} dari {{ $totalTugas }} tugas · Urut deadline terdekat
          @endif
        </p>
      </div>

      {{-- Bar filter: mata kuliah, tanggal cepat, tanggal spesifik, dan status --}}
      <form id="form-filter" method="GET" action="{{ route('tasks.index') }}" class="bar-filter" aria-label="Filter daftar tugas">
        <div class="grup-filter">
          <label for="filter-matkul">Mata Kuliah</label>
          <select id="filter-matkul" name="matkul" class="filter-otomatis">
            <option value="semua" @selected($filter['matkul'] === 'semua')>Semua Mata Kuliah</option>
            @foreach ($daftarMatkul as $namaMatkul)
              @php $nilaiMatkul = mb_strtolower($namaMatkul, 'UTF-8'); @endphp
              <option value="{{ $nilaiMatkul }}" @selected($filter['matkul'] === $nilaiMatkul)>
                {{ $namaMatkul }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="grup-filter">
          <label for="filter-tanggal-cepat">Rentang Deadline</label>
          <select id="filter-tanggal-cepat" name="rentang" class="filter-otomatis">
            <option value="semua" @selected($filter['rentang'] === 'semua')>Semua Tanggal</option>
            <option value="mendesak" @selected($filter['rentang'] === 'mendesak')>Mendesak (Lewat &amp; ≤ 2 Hari)</option>
            <option value="terlambat" @selected($filter['rentang'] === 'terlambat')>Sudah Lewat</option>
            <option value="hari-ini" @selected($filter['rentang'] === 'hari-ini')>Hari Ini</option>
            <option value="dua-hari" @selected($filter['rentang'] === 'dua-hari')>Tinggal ≤ 2 Hari</option>
            <option value="tujuh-hari" @selected($filter['rentang'] === 'tujuh-hari')>7 Hari Ke Depan</option>
          </select>
        </div>

        <div class="grup-filter">
          <label for="filter-tanggal">Tanggal Tertentu</label>
          <input
            type="date"
            id="filter-tanggal"
            name="tanggal"
            value="{{ $filter['tanggal'] }}"
            class="filter-otomatis"
          />
        </div>

        <div class="grup-filter">
          <label for="filter-status">Status</label>
          <select id="filter-status" name="status" class="filter-otomatis">
            <option value="semua" @selected($filter['status'] === 'semua')>Semua Status</option>
            @foreach ($labelStatus as $nilaiStatus => $teksStatus)
              <option value="{{ $nilaiStatus }}" @selected($filter['status'] === $nilaiStatus)>
                {{ $teksStatus }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="grup-filter-aksi">
          <a href="{{ route('tasks.index') }}" class="tombol tombol-sekunder tombol-kecil" id="tombol-reset-filter">
            Reset Filter
          </a>
        </div>
      </form>

      @if ($tugasTampil->isNotEmpty())
        {{-- Daftar kartu tugas --}}
        <ul id="daftar-tugas" class="daftar-tugas">
          @foreach ($tugasTampil as $tugas)
            @php
              $infoPeringatan = $tugas->info_peringatan;
              $kelasKartu = ['kartu-tugas'];
              if ($tugas->status === 'selesai') {
                  $kelasKartu[] = 'sudah-selesai';
              } elseif ($infoPeringatan !== null) {
                  $kelasKartu[] = $infoPeringatan['kelasKartu'];
              }
              if ($tugasEdit && $tugasEdit->id === $tugas->id) {
                  $kelasKartu[] = 'sedang-diedit';
              }
              $queryUbah = array_merge($queryFilter, ['edit' => $tugas->id]);
            @endphp
            <li class="{{ implode(' ', $kelasKartu) }}">
              <div class="kartu-atas">
                <div class="tugas-utama">
                  <h3 class="judul-tugas">{{ $tugas->judul }}</h3>
                  <div class="meta-tugas">
                    <span class="badge badge-matkul">{{ $tugas->mata_kuliah }}</span>
                    <span>Deadline: {{ $tugas->deadline_indo }}</span>
                    <span class="badge badge-status-{{ $tugas->status }}">{{ $tugas->label_status }}</span>
                  </div>
                </div>

                @if ($infoPeringatan !== null)
                  <span class="badge {{ $infoPeringatan['kelasBadge'] }}">
                    ⚠ {{ $infoPeringatan['label'] }}
                  </span>
                @endif
              </div>

              @if ($tugas->catatan)
                <p class="catatan-tugas">{{ $tugas->catatan }}</p>
              @endif

              <div class="kartu-bawah">
                {{-- Dropdown ubah status cepat --}}
                <form method="POST" action="{{ route('tasks.updateStatus', $tugas) }}" class="kontrol-status">
                  @csrf
                  @method('PATCH')
                  @foreach ($queryFilter as $kunci => $nilai)
                    <input type="hidden" name="filter_{{ $kunci }}" value="{{ $nilai }}" />
                  @endforeach
                  @if ($tugasEdit)
                    <input type="hidden" name="edit" value="{{ $tugasEdit->id }}" />
                  @endif

                  <label for="status-{{ $tugas->id }}">Status:</label>
                  <select id="status-{{ $tugas->id }}" name="status" class="select-status-kartu">
                    @foreach ($labelStatus as $nilaiStatus => $teksStatus)
                      <option value="{{ $nilaiStatus }}" @selected($tugas->status === $nilaiStatus)>
                        {{ $teksStatus }}
                      </option>
                    @endforeach
                  </select>
                </form>

                <div class="aksi-kartu">
                  {{-- Tombol cepat tandai selesai / buka kembali --}}
                  <form method="POST" action="{{ route('tasks.updateStatus', $tugas) }}">
                    @csrf
                    @method('PATCH')
                    @foreach ($queryFilter as $kunci => $nilai)
                      <input type="hidden" name="filter_{{ $kunci }}" value="{{ $nilai }}" />
                    @endforeach
                    @if ($tugasEdit)
                      <input type="hidden" name="edit" value="{{ $tugasEdit->id }}" />
                    @endif
                    <input
                      type="hidden"
                      name="status"
                      value="{{ $tugas->status === 'selesai' ? 'belum' : 'selesai' }}"
                    />
                    <button type="submit" class="tombol tombol-sukses tombol-kecil">
                      {{ $tugas->status === 'selesai' ? 'Buka Kembali' : 'Tandai Selesai' }}
                    </button>
                  </form>

                  {{-- Tautan masuk ke mode ubah tugas --}}
                  <a href="{{ route('tasks.index', $queryUbah) }}" class="tombol tombol-sekunder tombol-kecil">
                    Ubah
                  </a>

                  {{-- Form hapus tugas dengan konfirmasi JavaScript --}}
                  <form
                    method="POST"
                    action="{{ route('tasks.destroy', $tugas) }}"
                    class="form-hapus"
                    data-judul="{{ $tugas->judul }}"
                  >
                    @csrf
                    @method('DELETE')
                    @foreach ($queryFilter as $kunci => $nilai)
                      <input type="hidden" name="filter_{{ $kunci }}" value="{{ $nilai }}" />
                    @endforeach
                    @if ($tugasEdit)
                      <input type="hidden" name="edit" value="{{ $tugasEdit->id }}" />
                    @endif
                    <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                      Hapus
                    </button>
                  </form>
                </div>
              </div>
            </li>
          @endforeach
        </ul>
      @else
        {{-- Tampilan saat belum ada tugas atau hasil filter kosong --}}
        <div id="status-kosong" class="status-kosong">
          @if ($totalTugas === 0)
            <p class="kosong-judul" id="kosong-judul">Belum ada tugas kuliah.</p>
            <p class="kosong-sub" id="kosong-sub">Tambahkan tugas pertamamu lewat formulir di halaman ini.</p>
          @else
            <p class="kosong-judul" id="kosong-judul">Tidak ada tugas yang cocok dengan filter.</p>
            <p class="kosong-sub" id="kosong-sub">Coba ubah pilihan filter atau tekan tombol Reset Filter.</p>
          @endif
        </div>
      @endif
    </section>
  </div>
@endsection
