"use strict";

// Skrip interaksi ringan di browser (tanpa localStorage — semua data ada di SQLite lewat Laravel)

// 1. Kirim form filter otomatis saat pilihan mata kuliah, tanggal, atau status berubah
const formFilter = document.getElementById("form-filter");
const inputRentang = document.getElementById("filter-tanggal-cepat");
const inputTanggal = document.getElementById("filter-tanggal");

if (formFilter) {
  const semuaFilter = formFilter.querySelectorAll(".filter-otomatis");

  semuaFilter.forEach((elemen) => {
    elemen.addEventListener("change", () => {
      // Rentang deadline cepat dan tanggal tertentu saling menggantikan agar hasil tidak membingungkan
      if (elemen === inputRentang && inputRentang.value !== "semua" && inputTanggal) {
        inputTanggal.value = "";
      }
      if (elemen === inputTanggal && inputTanggal.value !== "" && inputRentang) {
        inputRentang.value = "semua";
      }

      formFilter.submit();
    });
  });
}

// 2. Kirim perubahan status otomatis saat dropdown status pada kartu tugas diubah
document.querySelectorAll(".select-status-kartu").forEach((selectStatus) => {
  selectStatus.addEventListener("change", () => {
    if (selectStatus.form) {
      selectStatus.form.submit();
    }
  });
});

// 3. Minta konfirmasi sebelum menghapus tugas agar tidak terhapus tidak sengaja
document.querySelectorAll(".form-hapus").forEach((formHapus) => {
  formHapus.addEventListener("submit", (event) => {
    const judul = formHapus.dataset.judul || "tugas ini";
    const yakin = confirm(`Hapus tugas "${judul}"? Tindakan ini tidak dapat dibatalkan.`);
    if (!yakin) {
      event.preventDefault();
    }
  });
});

// 4. Sembunyikan toast notifikasi secara otomatis setelah 3 detik
const notifikasi = document.getElementById("notifikasi");
if (notifikasi) {
  setTimeout(() => {
    notifikasi.hidden = true;
  }, 3000);
}

// 5. Gulir lembut ke form dan fokuskan input judul saat pengguna masuk ke mode Ubah Tugas
const panelForm = document.querySelector(".panel-form");
const inputJudul = document.getElementById("input-judul");
if (
  panelForm &&
  panelForm.dataset.sedangEdit === "true" &&
  window.location.search.includes("edit=") &&
  inputJudul
) {
  panelForm.scrollIntoView({ behavior: "smooth", block: "center" });
  inputJudul.focus({ preventScroll: true });
}
