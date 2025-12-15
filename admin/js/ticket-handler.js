/**
 * Ticket Handler for Admin Panel
 * Optimized for faster response
 */

window.processTicket = function (ticketId, difficulty) {
  const form = document.getElementById(`ticketForm${ticketId}`);
  if (!form) {
    Swal.fire({
      icon: "error",
      title: "Error",
      text: "Form tidak ditemukan. Silakan refresh halaman dan coba lagi.",
    });
    return;
  }

  const adminNotif = form.querySelector('textarea[name="admin_notif"]');
  const actionInput = form.querySelector('input[name="action"]');
  const difficultyInput = form.querySelector('input[name="difficulty"]');
  const supportSelect = form.querySelector(
    'select[name="assigned_it_support_id"]'
  );

  if (!adminNotif || !adminNotif.value.trim()) {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Silakan isi catatan untuk user terlebih dahulu.",
    });
    adminNotif?.focus();
    return;
  }

  if (difficulty === "high" && (!supportSelect || !supportSelect.value)) {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Silakan pilih IT Support untuk tiket high difficulty.",
    });
    supportSelect?.focus();
    return;
  }

  actionInput.value = "process";
  difficultyInput.value = difficulty;

  const confirmText =
    difficulty === "high"
      ? "Apakah Anda yakin ingin menugaskan tiket ini ke IT Support?"
      : "Apakah Anda yakin ingin menandai tiket ini sebagai selesai (Low Difficulty)?";

  Swal.fire({
    title: "Konfirmasi",
    text: confirmText,
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ya, Lanjutkan",
    cancelButtonText: "Batal",
    allowOutsideClick: false,
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire({
        title: "Memproses...",
        text: "Sedang memproses tiket",
        allowOutsideClick: false,
        showConfirmButton: false,
        willOpen: () => {
          Swal.showLoading();
          const formData = new FormData(form);
          fetch("process_ticket.php", {
            method: "POST",
            body: formData,
            headers: { "X-Requested-With": "XMLHttpRequest" },
          })
            .then((response) => response.json())
            .then((data) => {
              if (data.success) {
                Swal.fire({
                  icon: "success",
                  title: "Berhasil",
                  text: data.message || "Tiket berhasil diproses.",
                });
                const row = form.closest("tr");
                if (row) row.remove();
              } else {
                Swal.fire({
                  icon: "error",
                  title: "Gagal",
                  text: data.message || "Gagal memproses tiket.",
                });
              }
            })
            .catch((err) => {
              Swal.fire({
                icon: "error",
                title: "Error",
                text: "Gagal menghubungi server.",
              });
            });
        },
      });
    }
  });
};

function showError(title, message) {
  Swal.fire({
    icon: "error",
    title: title || "Error",
    text: message || "Terjadi kesalahan. Silakan coba lagi.",
    confirmButtonText: "Mengerti",
  });
}