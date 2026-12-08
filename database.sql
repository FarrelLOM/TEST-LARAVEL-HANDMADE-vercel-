-- Struktur database: Pembentukan Tim Pegawai RSUD Cengkareng (MySQL)
-- Jalankan pada database yang sudah dipilih (DB_NAME).

CREATE TABLE IF NOT EXISTS mst_tim (
  tim_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tim_name VARCHAR(100) NOT NULL,
  PRIMARY KEY (tim_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pegawai (
  peg_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  peg_nama VARCHAR(100) NULL,
  PRIMARY KEY (peg_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS trx_tim_peg (
  tim_peg_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tim_id     BIGINT UNSIGNED NOT NULL,
  peg_id     BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (tim_peg_id),
  UNIQUE KEY uk_tim_peg (tim_id, peg_id),
  CONSTRAINT fk_trx_tim FOREIGN KEY (tim_id) REFERENCES mst_tim (tim_id) ON DELETE CASCADE,
  CONSTRAINT fk_trx_peg FOREIGN KEY (peg_id) REFERENCES pegawai (peg_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
