<?php /* Isian form event; dipakai buat-event.php dan edit-event.php. Butuh $form_input dan $form_errors. */ ?>
                    <?php if ($form_errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <strong>Oops! Periksa kembali input Anda:</strong>
                            <ul>
                                <?php foreach ($form_errors as $error): ?>
                                    <li><?php echo e($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <?php echo csrf_input(); ?>

                    <h4 class="section-subtitle">Informasi Dasar Event</h4>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="eventName">Nama Event</label>
                            <input type="text" class="form-control" id="eventName" name="nama_event" maxlength="255" placeholder="Masukkan nama event" value="<?php echo e($form_input['nama_event']); ?>" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="eventCategory">Kategori Event</label>
                            <select id="eventCategory" name="kategori_event" class="custom-select" required>
                                <option value="" disabled <?php echo $form_input['kategori_event'] === '' ? 'selected' : ''; ?>>Pilih kategori...</option>
                                <?php foreach (KATEGORI_EVENT as $nilai => $label): ?>
                                    <option value="<?php echo $nilai; ?>" <?php echo $form_input['kategori_event'] === $nilai ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="eventBanner">Gambar Banner Event</label>
                        <?php if (file_ada($form_input['banner_path'])): ?>
                        <div class="mb-2">
                            <small>Banner Saat Ini:</small><br>
                            <img src="<?php echo e($form_input['banner_path']); ?>" alt="Banner saat ini" class="current-banner-preview">
                        </div>
                        <?php endif; ?>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="eventBanner" name="eventBanner" accept=".jpg,.jpeg,.png,.gif">
                            <label class="custom-file-label" for="eventBanner">Pilih file gambar...</label>
                        </div>
                        <small class="form-text text-muted">Format: JPG, PNG, GIF. Ukuran maks: 2MB. Rekomendasi rasio 16:9.</small>
                    </div>

                    <h4 class="section-subtitle">Waktu & Tempat</h4>
                    <div class="form-row">
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventStartDate">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="eventStartDate" name="tanggal_mulai_event" value="<?php echo e($form_input['tanggal_mulai_event']); ?>" required>
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventStartTime">Waktu Mulai</label>
                            <input type="time" class="form-control" id="eventStartTime" name="waktu_mulai_event" value="<?php echo e($form_input['waktu_mulai_event']); ?>" required>
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventEndDate">Tanggal Selesai</label>
                            <input type="date" class="form-control" id="eventEndDate" name="tanggal_selesai_event" value="<?php echo e($form_input['tanggal_selesai_event']); ?>" required>
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventEndTime">Waktu Selesai</label>
                            <input type="time" class="form-control" id="eventEndTime" name="waktu_selesai_event" value="<?php echo e($form_input['waktu_selesai_event']); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="eventLocation">Lokasi Event</label>
                        <input type="text" class="form-control" id="eventLocation" name="lokasi_event" maxlength="255" placeholder="Nama gedung, ruangan, atau platform online" value="<?php echo e($form_input['lokasi_event']); ?>" required>
                    </div>

                    <h4 class="section-subtitle">Deskripsi & Detail Tambahan</h4>
                    <div class="form-group">
                        <label for="eventDescription">Deskripsi Lengkap Event</label>
                        <textarea class="form-control" id="eventDescription" name="deskripsi_event" rows="6" placeholder="Jelaskan secara detail mengenai event Anda..." required><?php echo e($form_input['deskripsi_event']); ?></textarea>
                    </div>
                     <div class="form-group">
                        <label for="eventAudience">Target Audiens</label>
                        <input type="text" class="form-control" id="eventAudience" name="target_audiens" maxlength="255" placeholder="Contoh: Mahasiswa Teknik Informatika, Umum" value="<?php echo e($form_input['target_audiens']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="eventSpeakers">Pembicara / Bintang Tamu (jika ada)</label>
                        <textarea class="form-control" id="eventSpeakers" name="pembicara" rows="3" placeholder="Pisahkan dengan baris baru jika lebih dari satu."><?php echo e($form_input['pembicara']); ?></textarea>
                    </div>
                     <div class="form-group">
                        <label for="eventAgenda">Agenda / Rundown (opsional)</label>
                        <textarea class="form-control" id="eventAgenda" name="agenda" rows="4" placeholder="Tuliskan susunan acara jika ada."><?php echo e($form_input['agenda']); ?></textarea>
                    </div>

                    <h4 class="section-subtitle">Pendaftaran & Tiket</h4>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="eventPrice">Harga Tiket (Rp)</label>
                            <input type="number" class="form-control" id="eventPrice" name="harga_tiket" value="<?php echo e((float) $form_input['harga_tiket']); ?>" min="0" max="99999999" required>
                            <small class="form-text text-muted">Isi 0 jika event gratis.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="eventQuota">Kuota Peserta</label>
                            <input type="number" class="form-control" id="eventQuota" name="kuota_peserta" value="<?php echo e($form_input['kuota_peserta']); ?>" min="1">
                            <small class="form-text text-muted">Kosongkan jika tidak ada batasan kuota.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="eventRegDeadline">Batas Akhir Pendaftaran</label>
                            <input type="date" class="form-control" id="eventRegDeadline" name="batas_pendaftaran" value="<?php echo e($form_input['batas_pendaftaran']); ?>">
                            <small class="form-text text-muted">Opsional, paling lambat tanggal mulai event.</small>
                        </div>
                    </div>

                    <h4 class="section-subtitle">Informasi Kontak Panitia (untuk Event Ini)</h4>
                     <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="contactName">Nama Narahubung</label>
                            <input type="text" class="form-control" id="contactName" name="narahubung_nama" maxlength="255" value="<?php echo e($form_input['narahubung_nama']); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="contactEmail">Email Narahubung</label>
                            <input type="email" class="form-control" id="contactEmail" name="narahubung_email" value="<?php echo e($form_input['narahubung_email']); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="contactPhone">Telepon Narahubung</label>
                            <input type="tel" class="form-control" id="contactPhone" name="narahubung_telepon" maxlength="20" value="<?php echo e($form_input['narahubung_telepon']); ?>">
                        </div>
                    </div>
