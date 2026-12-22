<!-- cspell:disable -->
# ER Diagram Database JPT Groserindo

Dokumen ini memakai notasi Chen seperti contoh: entitas berbentuk kotak, relasi berbentuk belah ketupat, atribut berbentuk oval, dan kardinalitas ditulis `1`, `0..1`, atau `N` pada garis relasi.

## ER Diagram versi Chen

```mermaid
flowchart LR
    %% ===== Style =====
    classDef entity fill:#ffffff,stroke:#111827,stroke-width:2px,color:#111827
    classDef relation fill:#ffffff,stroke:#111827,stroke-width:2px,color:#111827
    classDef attr fill:#ffffff,stroke:#111827,stroke-width:2px,color:#111827
    classDef note fill:#fef3c7,stroke:#92400e,stroke-width:1px,color:#111827

    %% ===== Entity: users =====
    USERS[Users]:::entity
    U_id(["<u>id_user</u>"]):::attr
    U_nama([nama_lengkap]):::attr
    U_username(["<u>username</u>"]):::attr
    U_password([password]):::attr
    U_role([role]):::attr
    USERS --- U_id
    USERS --- U_nama
    USERS --- U_username
    USERS --- U_password
    USERS --- U_role

    %% ===== Entity: suppliers =====
    SUPPLIERS[Suppliers]:::entity
    S_id(["<u>id_supplier</u>"]):::attr
    S_nama([nama_supplier]):::attr
    S_alamat([alamat]):::attr
    S_telepon([telepon]):::attr
    SUPPLIERS --- S_id
    SUPPLIERS --- S_nama
    SUPPLIERS --- S_alamat
    SUPPLIERS --- S_telepon

    %% ===== Entity: barang =====
    BARANG[Barang]:::entity
    B_id(["<u>id_barang</u>"]):::attr
    B_nama([nama_barang]):::attr
    B_merek([merek]):::attr
    B_satuan([satuan]):::attr
    B_harga([harga]):::attr
    B_stok([stok]):::attr
    B_lokasi([lokasi]):::attr
    BARANG --- B_id
    BARANG --- B_nama
    BARANG --- B_merek
    BARANG --- B_satuan
    BARANG --- B_harga
    BARANG --- B_stok
    BARANG --- B_lokasi

    %% ===== Entity: gambar_barang =====
    GAMBAR[Gambar Barang]:::entity
    G_id(["<u>id_gambar</u>"]):::attr
    G_file([nama_file]):::attr
    GAMBAR --- G_id
    GAMBAR --- G_file

    %% ===== Entity: purchase_orders =====
    PO[Purchase Orders]:::entity
    PO_id(["<u>id_po</u>"]):::attr
    PO_kode(["<u>kode_po</u>"]):::attr
    PO_tanggal([tanggal_po]):::attr
    PO_status([status]):::attr
    PO_approval([status_approval]):::attr
    PO_at([approved_at]):::attr
    PO_notes([approval_notes]):::attr
    PO --- PO_id
    PO --- PO_kode
    PO --- PO_tanggal
    PO --- PO_status
    PO --- PO_approval
    PO --- PO_at
    PO --- PO_notes

    %% ===== Entity: po_details =====
    POD[PO Details]:::entity
    POD_id(["<u>id_po_detail</u>"]):::attr
    POD_jumlah([jumlah_pesan]):::attr
    POD_satuan([satuan]):::attr
    POD_harga([harga_satuan]):::attr
    POD_subtotal([subtotal]):::attr
    POD --- POD_id
    POD --- POD_jumlah
    POD --- POD_satuan
    POD --- POD_harga
    POD --- POD_subtotal

    %% ===== Entity: barang_masuk =====
    BM[Barang Masuk]:::entity
    BM_id(["<u>id_bm</u>"]):::attr
    BM_nomor(["<u>nomor_bm</u>"]):::attr
    BM_tanggal([tanggal_terima]):::attr
    BM_catatan([catatan]):::attr
    BM_approval([status_approval]):::attr
    BM_at([approved_at]):::attr
    BM_notes([approval_notes]):::attr
    BM --- BM_id
    BM --- BM_nomor
    BM --- BM_tanggal
    BM --- BM_catatan
    BM --- BM_approval
    BM --- BM_at
    BM --- BM_notes

    %% ===== Entity: barang_masuk_detail =====
    BMD[Barang Masuk Detail]:::entity
    BMD_id(["<u>id_bm_detail</u>"]):::attr
    BMD_jumlah([jumlah_masuk]):::attr
    BMD_satuan([satuan]):::attr
    BMD --- BMD_id
    BMD --- BMD_jumlah
    BMD --- BMD_satuan

    %% ===== Entity: barang_keluar =====
    BK[Barang Keluar]:::entity
    BK_id(["<u>id_bk</u>"]):::attr
    BK_tanggal([tanggal_bk]):::attr
    BK_catatan([catatan]):::attr
    BK_approval([status_approval]):::attr
    BK_at([approved_at]):::attr
    BK_notes([approval_notes]):::attr
    BK --- BK_id
    BK --- BK_tanggal
    BK --- BK_catatan
    BK --- BK_approval
    BK --- BK_at
    BK --- BK_notes

    %% ===== Entity: barang_keluar_detail =====
    BKD[Barang Keluar Detail]:::entity
    BKD_id(["<u>id_bk_detail</u>"]):::attr
    BKD_jumlah([jumlah_keluar]):::attr
    BKD_satuan([satuan]):::attr
    BKD --- BKD_id
    BKD --- BKD_jumlah
    BKD --- BKD_satuan

    %% ===== Entity: delivery_orders =====
    DO[Delivery Orders]:::entity
    DO_id(["<u>id_do</u>"]):::attr
    DO_tanggal([tanggal_terima]):::attr
    DO --- DO_id
    DO --- DO_tanggal

    %% ===== Entity: notifications =====
    NOTIF[Notifications]:::entity
    N_id(["<u>id_notification</u>"]):::attr
    N_type([type]):::attr
    N_ref([reference_id]):::attr
    N_title([title]):::attr
    N_message([message]):::attr
    N_read([is_read]):::attr
    N_created([created_at]):::attr
    NOTIF --- N_id
    NOTIF --- N_type
    NOTIF --- N_ref
    NOTIF --- N_title
    NOTIF --- N_message
    NOTIF --- N_read
    NOTIF --- N_created

    %% ===== Relations =====
    R_SUP_BAR{Menyuplai}:::relation
    SUPPLIERS -- "0..1" --- R_SUP_BAR
    R_SUP_BAR -- "N" --- BARANG

    R_BAR_GAM{Memiliki}:::relation
    BARANG -- "1" --- R_BAR_GAM
    R_BAR_GAM -- "N" --- GAMBAR

    R_SUP_PO{Menerima}:::relation
    SUPPLIERS -- "1" --- R_SUP_PO
    R_SUP_PO -- "N" --- PO

    R_USER_PO{Membuat}:::relation
    USERS -- "1" --- R_USER_PO
    R_USER_PO -- "N" --- PO

    R_APPROVE_PO{Menyetujui}:::relation
    USERS -- "0..1" --- R_APPROVE_PO
    R_APPROVE_PO -- "N" --- PO

    R_PO_POD{Memiliki Detail}:::relation
    PO -- "1" --- R_PO_POD
    R_PO_POD -- "N" --- POD

    R_BAR_POD{Dipesan}:::relation
    BARANG -- "1" --- R_BAR_POD
    R_BAR_POD -- "N" --- POD

    R_PO_BM{Dasar Penerimaan}:::relation
    PO -- "0..1" --- R_PO_BM
    R_PO_BM -- "N" --- BM

    R_SUP_BM{Mengirim}:::relation
    SUPPLIERS -- "1" --- R_SUP_BM
    R_SUP_BM -- "N" --- BM

    R_USER_BM{Mencatat}:::relation
    USERS -- "1" --- R_USER_BM
    R_USER_BM -- "N" --- BM

    R_APPROVE_BM{Menyetujui}:::relation
    USERS -- "0..1" --- R_APPROVE_BM
    R_APPROVE_BM -- "N" --- BM

    R_BM_BMD{Memiliki Detail}:::relation
    BM -- "1" --- R_BM_BMD
    R_BM_BMD -- "N" --- BMD

    R_BAR_BMD{Diterima}:::relation
    BARANG -- "1" --- R_BAR_BMD
    R_BAR_BMD -- "N" --- BMD

    R_USER_BK{Mencatat}:::relation
    USERS -- "1" --- R_USER_BK
    R_USER_BK -- "N" --- BK

    R_APPROVE_BK{Menyetujui}:::relation
    USERS -- "0..1" --- R_APPROVE_BK
    R_APPROVE_BK -- "N" --- BK

    R_BK_BKD{Memiliki Detail}:::relation
    BK -- "1" --- R_BK_BKD
    R_BK_BKD -- "N" --- BKD

    R_BAR_BKD{Dikeluarkan}:::relation
    BARANG -- "1" --- R_BAR_BKD
    R_BAR_BKD -- "N" --- BKD

    R_PO_DO{Memiliki DO}:::relation
    PO -- "1" --- R_PO_DO
    R_PO_DO -- "N" --- DO

    R_USER_DO{Menerima DO}:::relation
    USERS -- "1" --- R_USER_DO
    R_USER_DO -- "N" --- DO

    R_USER_NOTIF{Menerima}:::relation
    USERS -- "1" --- R_USER_NOTIF
    R_USER_NOTIF -- "N" --- NOTIF

    REF_NOTE["notifications.reference_id adalah referensi logis ke PO/BM/BK, bukan foreign key fisik"]:::note
    NOTIF -.-> REF_NOTE
```

## Legenda

| Bentuk | Makna |
| --- | --- |
| Kotak | Entitas/tabel |
| Belah ketupat | Relasi antar entitas |
| Oval | Atribut/kolom |
| Atribut bergaris bawah | Primary key atau unique key |
| `1` | Tepat satu data terkait |
| `0..1` | Nol atau satu data terkait |
| `N` | Banyak data terkait |
| Garis putus-putus | Catatan, bukan foreign key fisik |

## Penjelasan relasi

### 1. Suppliers — Menyuplai — Barang

- Kardinalitas: `Suppliers 0..1` ke `Barang N`.
- Satu supplier dapat menyuplai banyak barang.
- Satu barang boleh tidak memiliki supplier karena `barang.id_supplier` nullable.
- Foreign key: `barang.id_supplier` ke `suppliers.id_supplier`.
- Aksi hapus: `ON DELETE SET NULL`.

### 2. Barang — Memiliki — Gambar Barang

- Kardinalitas: `Barang 1` ke `Gambar Barang N`.
- Satu barang dapat memiliki banyak gambar.
- Satu gambar wajib terkait satu barang.
- Foreign key: `gambar_barang.id_barang` ke `barang.id_barang`.
- Aksi hapus/update: `ON DELETE CASCADE ON UPDATE CASCADE`.

### 3. Suppliers — Menerima — Purchase Orders

- Kardinalitas: `Suppliers 1` ke `Purchase Orders N`.
- Satu supplier dapat menerima banyak PO.
- Satu PO wajib terkait satu supplier.
- Foreign key: `purchase_orders.id_supplier` ke `suppliers.id_supplier`.

### 4. Users — Membuat — Purchase Orders

- Kardinalitas: `Users 1` ke `Purchase Orders N`.
- Satu user dapat membuat banyak PO.
- Satu PO wajib dibuat oleh satu user.
- Foreign key: `purchase_orders.id_user` ke `users.id_user`.

### 5. Users — Menyetujui — Purchase Orders

- Kardinalitas: `Users 0..1` ke `Purchase Orders N`.
- Satu user dapat menyetujui banyak PO.
- Satu PO boleh belum memiliki approver karena `purchase_orders.approved_by` nullable.
- Foreign key: `purchase_orders.approved_by` ke `users.id_user`.

### 6. Purchase Orders — Memiliki Detail — PO Details

- Kardinalitas: `Purchase Orders 1` ke `PO Details N`.
- Satu PO memiliki banyak detail barang.
- Satu detail PO wajib milik satu PO.
- Foreign key: `po_details.id_po` ke `purchase_orders.id_po`.
- Aksi hapus/update: `ON DELETE CASCADE ON UPDATE CASCADE`.

### 7. Barang — Dipesan — PO Details

- Kardinalitas: `Barang 1` ke `PO Details N`.
- Satu barang dapat muncul dalam banyak detail PO.
- Satu detail PO wajib mengacu ke satu barang.
- Foreign key: `po_details.id_barang` ke `barang.id_barang`.

### 8. Purchase Orders — Dasar Penerimaan — Barang Masuk

- Kardinalitas: `Purchase Orders 0..1` ke `Barang Masuk N`.
- Satu PO dapat menjadi dasar banyak transaksi barang masuk.
- Satu barang masuk boleh kehilangan relasi PO jika PO dihapus, karena `barang_masuk.id_po` nullable.
- Foreign key: `barang_masuk.id_po` ke `purchase_orders.id_po`.
- Aksi hapus/update: `ON DELETE SET NULL ON UPDATE CASCADE`.

### 9. Suppliers — Mengirim — Barang Masuk

- Kardinalitas: `Suppliers 1` ke `Barang Masuk N`.
- Satu supplier dapat mengirim banyak transaksi barang masuk.
- Satu barang masuk wajib terkait satu supplier.
- Foreign key: `barang_masuk.id_supplier` ke `suppliers.id_supplier`.

### 10. Users — Mencatat — Barang Masuk

- Kardinalitas: `Users 1` ke `Barang Masuk N`.
- Satu user dapat mencatat banyak transaksi barang masuk.
- Satu barang masuk wajib dicatat oleh satu user.
- Foreign key: `barang_masuk.id_user` ke `users.id_user`.

### 11. Users — Menyetujui — Barang Masuk

- Kardinalitas: `Users 0..1` ke `Barang Masuk N`.
- Satu user dapat menyetujui banyak transaksi barang masuk.
- Satu barang masuk boleh belum memiliki approver karena `barang_masuk.approved_by` nullable.
- Foreign key: `barang_masuk.approved_by` ke `users.id_user`.

### 12. Barang Masuk — Memiliki Detail — Barang Masuk Detail

- Kardinalitas: `Barang Masuk 1` ke `Barang Masuk Detail N`.
- Satu transaksi barang masuk memiliki banyak detail item.
- Satu detail barang masuk wajib milik satu transaksi barang masuk.
- Foreign key: `barang_masuk_detail.id_bm` ke `barang_masuk.id_bm`.
- Aksi hapus: `ON DELETE CASCADE`.

### 13. Barang — Diterima — Barang Masuk Detail

- Kardinalitas: `Barang 1` ke `Barang Masuk Detail N`.
- Satu barang dapat muncul dalam banyak detail barang masuk.
- Satu detail barang masuk wajib mengacu ke satu barang.
- Foreign key: `barang_masuk_detail.id_barang` ke `barang.id_barang`.

### 14. Users — Mencatat — Barang Keluar

- Kardinalitas: `Users 1` ke `Barang Keluar N`.
- Satu user dapat mencatat banyak transaksi barang keluar.
- Satu barang keluar wajib dicatat oleh satu user.
- Foreign key: `barang_keluar.id_user` ke `users.id_user`.

### 15. Users — Menyetujui — Barang Keluar

- Kardinalitas: `Users 0..1` ke `Barang Keluar N`.
- Satu user dapat menyetujui banyak transaksi barang keluar.
- Satu barang keluar boleh belum memiliki approver karena `barang_keluar.approved_by` nullable.
- Foreign key: `barang_keluar.approved_by` ke `users.id_user`.

### 16. Barang Keluar — Memiliki Detail — Barang Keluar Detail

- Kardinalitas: `Barang Keluar 1` ke `Barang Keluar Detail N`.
- Satu transaksi barang keluar memiliki banyak detail item.
- Satu detail barang keluar wajib milik satu transaksi barang keluar.
- Foreign key: `barang_keluar_detail.id_bk` ke `barang_keluar.id_bk`.
- Aksi hapus/update: `ON DELETE CASCADE ON UPDATE CASCADE`.

### 17. Barang — Dikeluarkan — Barang Keluar Detail

- Kardinalitas: `Barang 1` ke `Barang Keluar Detail N`.
- Satu barang dapat muncul dalam banyak detail barang keluar.
- Satu detail barang keluar wajib mengacu ke satu barang.
- Foreign key: `barang_keluar_detail.id_barang` ke `barang.id_barang`.

### 18. Purchase Orders — Memiliki DO — Delivery Orders

- Kardinalitas: `Purchase Orders 1` ke `Delivery Orders N`.
- Satu PO dapat memiliki banyak delivery order.
- Satu delivery order wajib terkait satu PO.
- Foreign key: `delivery_orders.id_po` ke `purchase_orders.id_po`.

### 19. Users — Menerima DO — Delivery Orders

- Kardinalitas: `Users 1` ke `Delivery Orders N`.
- Satu user dapat menerima banyak delivery order.
- Satu delivery order wajib diterima oleh satu user.
- Foreign key: `delivery_orders.id_user_penerima` ke `users.id_user`.

### 20. Users — Menerima — Notifications

- Kardinalitas: `Users 1` ke `Notifications N`.
- Satu user dapat menerima banyak notifikasi.
- Satu notifikasi wajib ditargetkan ke satu user.
- Foreign key: `notifications.id_user_target` ke `users.id_user`.

## Catatan relasi logis

`notifications.reference_id` bukan foreign key fisik. Kolom ini menunjuk transaksi berdasarkan nilai `notifications.type`:

| `notifications.type` | `reference_id` mengarah ke |
| --- | --- |
| `PO` | `purchase_orders.id_po` |
| `Barang_Masuk` | `barang_masuk.id_bm` |
| `Barang_Keluar` | `barang_keluar.id_bk` |

Relasi ini logis di aplikasi, bukan dipaksa oleh constraint database.
