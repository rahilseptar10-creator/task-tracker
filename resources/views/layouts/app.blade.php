<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'Task Tracker Tugas Kuliah')</title>
  <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
</head>
<body>
  {{-- Header utama aplikasi --}}
  <header class="header">
    <div class="container header-isi">
      <div>
        <h1>Task Tracker Tugas Kuliah</h1>
        <p class="subjudul">Kelola deadline, status, dan mata kuliah tanpa ribet.</p>
      </div>
      <div class="tanggal-header" id="tanggal-hari-ini" aria-label="Tanggal hari ini">
        {{ $tanggalHariIni ?? '' }}
      </div>
    </div>
  </header>

  <main class="container">
    @yield('content')
  </main>

  <footer class="footer">
    <div class="container">
      Data disimpan otomatis di database <code>SQLite</code> melalui Laravel — tanpa <code>localStorage</code>.
    </div>
  </footer>

  {{-- Notifikasi singkat (flash message) setelah aksi tambah/ubah/hapus/status --}}
  @if (session('sukses'))
    <div id="notifikasi" class="notifikasi" role="status" aria-live="polite">
      {{ session('sukses') }}
    </div>
  @elseif (session('error'))
    <div id="notifikasi" class="notifikasi error" role="alert" aria-live="assertive">
      {{ session('error') }}
    </div>
  @endif

  <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
