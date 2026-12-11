create database `perpustakaan_db` character set utf8mb4;
use `perpustakaan_db`;


create table buku (
	id int auto_increment primary key,
    judul varchar(255) not null,
    penulis varchar(255) not null,
    tahun int,
    stok int default 0);
    
create table anggota (
	id int auto_increment primary key,
    nama varchar(255) not null,
    email varchar(255) unique,
    tgl_daftar date);

create table peminjaman (
	id int auto_increment primary key,
    id_anggota int not null,
    id_buku int not null,
    tgl_pinjam date,
    tgl_kembali date,
    status_peminjaman enum('Dipinjam', 'Dikembalikan') default 'Dipinjam',
    foreign key (id_anggota) references anggota(id),
    foreign key (id_buku) references buku(id)
);


CREATE TABLE users (
      id INT AUTO_INCREMENT PRIMARY KEY,
      username VARCHAR(30) NOT NULL UNIQUE,
      password VARCHAR(255) NOT NULL
  );

  CREATE TABLE api_tokens (
      id INT AUTO_INCREMENT PRIMARY KEY,
      token VARCHAR(128) NOT NULL UNIQUE,
      user_id INT NOT NULL,
      expired_at DATETIME NOT NULL,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  );

INSERT INTO users (username, password)
VALUES ('admin', '$2y$10$GantiDenganHasilPasswordHashDariPHP');

insert into buku (judul, penulis, tahun, stok) values
('Laskar Pelangi', 'Andrea Hirata', 2025, 10),
('Bumi Manusia', 'Pramoedya Ananta Toer', 1980, 5),
('5 cm', 'Donny Dhirgantoro', 2005, 15),
('Cantik Itu Luka', 'Eka Kurniawan', 2002, 20),
('Laut Bercerita', 'Leila S. Chudori', 2017, 25),
('Negeri 5 Menara', 'Ahmad Fuadi', 2009, 10),
('3726 MDPL', 'Nurwina Sari', 2024, 15),
('Hujan', 'Tere Liye', 2016, 10),
('Dune Messiah', 'Frank Herbet', 1969, 10),
('Tentang Kamu', 'Tere Liye', 2016, 15);

insert into anggota (nama, email, tgl_daftar) values
('Rina Marlina', 'rinamarlina27@gmail.com', '2026-03-02'),
('Ahmad Fauzi', 'ahmadfauzi12@gmail.com', '2026-03-02'),
('Siti Nurhaliza', 'sitinurhalizza15@gmail.com', '2026-03-04'),
('Satria Mahatir', 'satriamahatir24@gmail.com', '2026-04-01'),
('Adi Mahasaputra', 'adimahasaputra56@gmail.com', '2026-04-05');

INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_kembali, status_peminjaman)
VALUES
(1, 1, '2026-12-01', NULL, 'Dipinjam'),
(2, 2, '2026-11-25', '2026-12-03', 'Dikembalikan');

SELECT 
    p.id AS id_peminjaman,
    a.nama AS nama_anggota,
    b.judul AS judul_buku,
    p.tgl_pinjam,
    p.tgl_kembali,
    p.status_peminjaman
FROM peminjaman p
JOIN anggota a ON p.id_anggota = a.id
JOIN buku b ON p.id_buku = b.id;

