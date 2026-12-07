# Analisis dan Perancangan: Monitoring & Pelaporan Kegiatan

## ERD
```mermaid
erDiagram
    users ||--o{ activities : "bertanggung jawab"
    activities ||--o{ documents : "memiliki"
    activities ||--o{ progress_logs : "mencatat"
    users ||--o{ documents : "mengunggah"
    users ||--o{ progress_logs : "memperbarui"
    users { int id PK
      string name
      string email UK
      string password
      enum role "Admin, Pelaksana" }
    activities { int id PK
      string title
      enum type "Pelatihan, Penelitian, Pengabdian Masyarakat"
      int owner_id FK
      string location
      date start_date
      date end_date
      decimal budget
      tinyint progress "0-100"
      enum status "Direncanakan, Berjalan, Selesai, Tertunda"
      text description }
    documents { int id PK
      int activity_id FK
      enum doc_type "Proposal, Laporan, Foto"
      string original_name
      string stored_name
      int size
      int uploaded_by FK }
    progress_logs { int id PK
      int activity_id FK
      tinyint progress
      string note
      int user_id FK
      timestamp created_at }
```

## Penjelasan tabel
| Tabel | Fungsi |
|---|---|
| `users` | Akun pengguna. Sandi disimpan sebagai hash (`password_hash`). `role` menentukan hak akses. |
| `activities` | Data kegiatan, termasuk periode, anggaran, progres terkini (0 sampai 100), dan status. |
| `documents` | Metadata dokumen. File disimpan di folder `uploads/` dengan nama acak (`stored_name`), nama asli disimpan di `original_name`. Dihapus otomatis bersama kegiatannya (`ON DELETE CASCADE`). |
| `progress_logs` | Riwayat setiap perubahan progres. Menjadi sumber grafik garis di halaman detail. |

## Use Case
```mermaid
flowchart LR
    A([Admin]) --> U1[Kelola semua kegiatan]
    A --> U5[Tetapkan penanggung jawab]
    P([Pelaksana]) --> U2[Kelola kegiatan miliknya]
    P --> U3[Perbarui progres]
    P --> U4[Unggah dokumen]
    A --> U3
    A --> U4
    A --> U6[Lihat dashboard dan rekap]
    P --> U6
    U6 --> U7[Ekspor PDF atau Excel]
```

## Activity Diagram: Perbarui Progres
```mermaid
flowchart TD
    S([Mulai]) --> L{Sudah login dan berhak?}
    L -- Tidak --> X[Tolak 403]
    L -- Ya --> T{Token CSRF valid?}
    T -- Tidak --> Y[Tolak 400]
    T -- Ya --> V[Batasi nilai 0 sampai 100]
    V --> K{Progres = 100?}
    K -- Ya --> S1[Status = Selesai]
    K -- Tidak --> M{Progres > 0 dan status Direncanakan?}
    M -- Ya --> S2[Status = Berjalan]
    M -- Tidak --> N{Progres < 100 dan status Selesai?}
    N -- Ya --> S2
    N -- Tidak --> S3[Status tetap]
    S1 --> W[Simpan progres dan catat riwayat]
    S2 --> W
    S3 --> W
    W --> E([Selesai])
```

## Keamanan
Query memakai prepared statement, keluaran di-escape (`htmlspecialchars`), formulir dilindungi token CSRF, ID sesi diperbarui saat login, file unggahan dinamai acak dan disimpan di folder yang tidak dapat diakses langsung (`uploads/.htaccess`), dan unduhan hanya lewat `download.php` yang mewajibkan login.
