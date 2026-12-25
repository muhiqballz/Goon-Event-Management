// JavaScript bersama untuk seluruh halaman Go-On.
$(function () {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    // --- Modal ---
    // Pesan selalu dipasang lewat .text() agar nama peserta/event tidak bisa menyisipkan HTML (XSS).
    let aksiKonfirmasi = null;

    function konfirmasi(judul, pesan, labelTombol, kelasTombol, aksi) {
        $('#modalKonfirmasiJudul').text(judul);
        $('#modalKonfirmasiIsi').text(pesan);
        $('#modalKonfirmasiTombol').attr('class', 'btn ' + kelasTombol).text(labelTombol);
        aksiKonfirmasi = aksi;
        $('#modalKonfirmasi').modal('show');
    }

    $('#modalKonfirmasiTombol').on('click', function () {
        const aksi = aksiKonfirmasi;
        aksiKonfirmasi = null;
        if (!aksi) return;
        // Tunggu modal pertama benar-benar tertutup; Bootstrap tidak mendukung dua modal sekaligus.
        $('#modalKonfirmasi').one('hidden.bs.modal', aksi).modal('hide');
    });

    function tampilStatus(judul, pesan, sukses) {
        const ikon = $('<i>').addClass(sukses ? 'fas fa-check-circle' : 'fas fa-times-circle');
        $('#modalStatusJudul').text(judul);
        $('#modalStatusIsi').empty().append(
            $('<p>').addClass(sukses ? 'text-success' : 'text-danger').append(ikon, document.createTextNode(' ' + pesan))
        );
        $('#modalStatus').modal('show');
    }

    // --- AJAX ---
    // Bila senyap, hanya kegagalan yang memunculkan modal; suksesnya cukup terlihat dari perubahan di halaman.
    function kirim(url, data, saatSukses, senyap) {
        return $.ajax({
            url: url,
            type: 'POST',
            data: data,
            dataType: 'json',
            headers: { 'X-CSRF-Token': csrfToken }
        }).done(function (res) {
            if (res.status === 'success') {
                if (!senyap) tampilStatus('Berhasil', res.message, true);
                saatSukses();
            } else {
                tampilStatus('Gagal', res.message, false);
            }
        }).fail(function (xhr) {
            const pesan = xhr.responseJSON && xhr.responseJSON.message;
            tampilStatus('Terjadi Kesalahan', pesan || 'Server tidak merespons dengan benar. Silakan coba lagi.', false);
        });
    }

    // Hapus elemen dari daftar; bila daftar menjadi kosong, muat ulang agar PHP menampilkan keadaan kosong.
    function hilangkan($item) {
        const $daftar = $item.parent();
        $item.fadeOut(400, function () {
            $item.remove();
            if ($daftar.children().length > 0) return;
            if ($('#modalStatus').hasClass('show')) {
                $('#modalStatus').one('hidden.bs.modal', function () { location.reload(); });
            } else {
                location.reload();
            }
        });
    }

    // --- Peserta: daftar event (cari-event.php, detail-event.php) ---
    $(document).on('click', '.tombol-daftar', function () {
        const $tombol = $(this);
        konfirmasi('Konfirmasi Pendaftaran', 'Daftar untuk event "' + $tombol.attr('data-event-name') + '"?', 'Ya, Daftar', 'btn-success', function () {
            kirim('php/proses_pendaftaran_event.php', { event_id: $tombol.attr('data-event-id') }, function () {
                $tombol.removeClass('btn-success tombol-daftar').addClass('btn-warning').prop('disabled', true).text('Menunggu Konfirmasi');
            });
        });
    });

    // --- Panitia: hapus event (dashboard-panitia.php, event-dikelola.php) ---
    $(document).on('click', '.tombol-hapus-event', function () {
        const $tombol = $(this);
        konfirmasi('Hapus Event', 'Hapus event "' + $tombol.attr('data-event-name') + '"? Data pendaftaran, sertifikat, dan ulasannya ikut terhapus permanen.', 'Hapus', 'btn-danger', function () {
            kirim('php/proses_hapus_event.php', { event_id: $tombol.attr('data-event-id') }, function () {
                hilangkan($tombol.closest('[data-item-event]'));
            });
        });
    });

    // --- Panitia: konfirmasi/tolak pendaftaran (dashboard-panitia.php) ---
    $(document).on('click', '.tombol-proses-pendaftaran', function () {
        const $tombol = $(this);
        const terima = $tombol.attr('data-aksi') === 'konfirmasi';
        const pesan = (terima ? 'Konfirmasi' : 'Tolak') + ' pendaftaran ' + $tombol.attr('data-peserta-name') + ' untuk event "' + $tombol.attr('data-event-name') + '"?';
        konfirmasi(terima ? 'Konfirmasi Pendaftaran' : 'Tolak Pendaftaran', pesan, terima ? 'Konfirmasi' : 'Tolak', terima ? 'btn-success' : 'btn-danger', function () {
            kirim('php/proses-konfirmasi-pendaftaran.php', {
                pendaftaran_id: $tombol.attr('data-registration-id'),
                action: $tombol.attr('data-aksi')
            }, function () {
                hilangkan($tombol.closest('.pending-registration-item'));
            });
        });
    });

    // --- Panitia: catat kehadiran (lihat-peserta.php) ---
    $(document).on('click', '.tombol-kehadiran', function () {
        const $tombol = $(this);
        const $grup = $tombol.parent().children();
        const status = $tombol.hasClass('active') ? 'terkonfirmasi' : $tombol.attr('data-status');

        $grup.prop('disabled', true);
        kirim('php/proses_kehadiran.php', { pendaftaran_id: $tombol.attr('data-pendaftaran-id'), status: status }, function () {
            $grup.each(function () {
                const aktif = $(this).attr('data-status') === status;
                $(this).toggleClass('active', aktif).attr('aria-pressed', aktif);
            });
            const hadir = $('.tombol-kehadiran.active[data-status="hadir"]').length;
            const tidakHadir = $('.tombol-kehadiran.active[data-status="tidak_hadir"]').length;
            $('#jumlahHadir').text(hadir);
            $('#jumlahTidakHadir').text(tidakHadir);
            $('#jumlahBelum').text($('#participantTableBody tr[data-peserta]').length - hadir - tidakHadir);
        }, true).always(function () {
            $grup.prop('disabled', false);
        });
    });

    // --- Form yang butuh konfirmasi: <form data-konfirmasi="pesan"> ---
    $('form[data-konfirmasi]').on('submit', function () {
        return window.confirm($(this).attr('data-konfirmasi'));
    });

    // --- Tampilkan nama file terpilih pada input file Bootstrap ---
    $('.custom-file-input').on('change', function () {
        const $label = $(this).next('.custom-file-label');
        if ($label.data('awal') === undefined) $label.data('awal', $label.text());
        $label.text(this.files.length ? this.files[0].name : $label.data('awal'));
    });

    // --- Pencarian pada tabel peserta (lihat-peserta.php) ---
    $('#searchParticipant').on('input', function () {
        const kata = this.value.trim().toLowerCase();
        let cocok = 0;
        $('#participantTableBody tr[data-peserta]').each(function () {
            const tampil = $(this).text().toLowerCase().includes(kata);
            $(this).toggle(tampil);
            if (tampil) cocok++;
        });
        $('#barisTidakDitemukan').prop('hidden', cocok > 0);
    });

    // --- Buka tab sesuai hash URL, mis. event-saya.php#past-events ---
    if (/^#[\w-]+$/.test(location.hash)) {
        $('a[data-toggle="tab"][href="' + location.hash + '"]').tab('show');
    }
});
