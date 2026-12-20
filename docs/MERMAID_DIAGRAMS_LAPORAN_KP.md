# Diagram Mermaid AI — Laporan Kerja Praktik
## SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako

Dokumen ini berisi seluruh kode **Mermaid** siap *copy-paste* ke **Mermaid AI (Mermaid Chart)** maupun `mermaid.live`, disusun berdasarkan kode aktual repositori (**55 migrasi**, **28 tabel aplikasi** di `docs/03_DATABASE.md`, **25 model Eloquent**, `routes/web.php`, dan `routes/auth.php`).

---

## 1. Use Case Diagram — SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako

> **Catatan Standar UML 2.5:**
> - Garis lurus (`---`) menyatakan asosiasi antara aktor dan *use case*.
> - Panah `mewarisi` (`-->`) menyatakan pewarisan hak akses berjenjang dari tingkat dasar ke tingkat lebih tinggi (*Generalization*).
> - Panah putus-putus `«include»` mengarah dari *use case* utama ke sub-proses yang wajib dijalankan.
> - Panah putus-putus `«extend»` mengarah dari *use case* perluasan opsional (seperti `Logout` dan cetak PDF) menuju *use case* utama.

```mermaid
%%{init: {"theme": "base", "themeVariables": {"background": "#ffffff", "fontFamily": "Arial", "lineColor": "#475569", "textColor": "#1e293b"}, "flowchart": {"nodeSpacing": 24, "rankSpacing": 52, "curve": "basis"}}}%%
flowchart LR
    %% ===== AKTOR INTERNAL (PEWARISAN BERJENJANG) =====
    A1["PIC Unit Kerja"]
    A2["Staf Sekretariat Komisaris"]
    A3["Pimpinan Komisaris<br/>Komisaris, Komite Audit, Manager"]
    A4["Super Admin"]

    A2 -->|"mewarisi"| A1
    A3 -->|"mewarisi"| A2
    A4 -->|"mewarisi"| A3

    %% ===== BATAS SISTEM =====
    subgraph Sistem["SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako"]
        %% --- Use Case Level 1: PIC Unit Kerja (Biru Muda) ---
        UC1(["Login"])
        UC1a(["Validasi Kredensial & Turnstile"])
        UC2(["Logout"])
        UC3(["Mengelola Profil & Kata Sandi"])
        UC4(["Melihat Dashboard Analitik"])
        UC5(["Melihat & Mengunduh Dokumen SOP"])
        UC6(["Melihat Arsip Surat Internal & Eksternal"])
        UC7(["Melihat & Melaporkan Progres Disposisi"])
        UC8(["Melihat Jadwal Rapat & Konfirmasi RSVP"])
        UC9(["Membaca & Mengunduh E-Notulen"])
        UC10(["Membaca & Mengunduh E-Book Panduan"])

        %% --- Use Case Level 2: Staf Sekretariat Komisaris (Hijau Muda) ---
        UC11(["Mencatat Surat Masuk, Keluar & Tembusan"])
        UC12(["Mengelola E-Notulen & Arsip Rapat Lampau"])
        UC12a(["Mencetak PDF E-Notulen"])
        UC13(["Melihat Target & Capaian KPI"])

        %% --- Use Case Level 3: Pimpinan Komisaris & PJS Aktif (Teal / Ungu Muda) ---
        UC14(["Menyetujui / Menolak Surat Keluar"])
        UC14a(["Penomoran Otomatis KOM-BSP / LHA-KOM"])
        UC15(["Menerbitkan & Mengelola Disposisi Multi-Penerima"])
        UC15a(["Mencetak PDF Lembar Disposisi"])
        UC16(["Mengelola Jadwal Rapat"])
        UC16a(["Mengirim Email Undangan & Token RSVP"])
        UC17(["Mengelola Target & Capaian KPI"])
        UC17a(["Mencetak PDF Ringkasan KPI"])

        %% --- Use Case Level 4: Super Admin (Oranye / Kuning Muda) ---
        UC18(["Mengelola Dokumen Master SOP"])
        UC18a(["Auto-Versioning & Arsip Kedaluwarsa"])
        UC19(["Mengelola Pengguna, Hak Akses (RBAC) & PJS Satu Pintu"])
        UC20(["Mengelola 4 Grup Data Master (14 Tabel)"])
        UC22(["Memantau Log Aktivitas (Audit Trail)"])

        %% --- Use Case Akses Publik RSVP ---
        UC23(["Konfirmasi Kehadiran RSVP via Email"])

        %% --- Relasi Include & Extend ---
        UC1 -.->|"«include»"| UC1a
        UC2 -.->|"«extend»"| UC1
        UC12a -.->|"«extend»"| UC12
        UC14 -.->|"«include»"| UC14a
        UC15a -.->|"«extend»"| UC15
        UC16 -.->|"«include»"| UC16a
        UC17a -.->|"«extend»"| UC17
        UC18 -.->|"«include»"| UC18a
        UC16a -.->|"tautan token"| UC23
    end

    %% ===== AKTOR EKSTERNAL (SISI KANAN) =====
    A5["Peserta Rapat (Publik)"]

    %% ===== ASOSIASI AKTOR KE USE CASE =====
    A1 --- UC1
    A1 --- UC3
    A1 --- UC4
    A1 --- UC5
    A1 --- UC6
    A1 --- UC7
    A1 --- UC8
    A1 --- UC9
    A1 --- UC10

    A2 --- UC11
    A2 --- UC12
    A2 --- UC13

    A3 --- UC14
    A3 --- UC15
    A3 --- UC16
    A3 --- UC17

    A4 --- UC18
    A4 --- UC19
    A4 --- UC20
    A4 --- UC22

    UC23 --- A5

    %% ===== PEWARNAAN (CLASSDEF) =====
    classDef aktor fill:#ffffff,stroke:#194f2b,stroke-width:2px,color:#194f2b,font-weight:bold;
    classDef aktorEksternal fill:#f8fafc,stroke:#475569,stroke-width:2px,stroke-dasharray:4 4,color:#334155,font-weight:bold;
    classDef pic fill:#e0f2fe,stroke:#0284c7,stroke-width:1.5px,color:#0c4a6e;
    classDef staf fill:#dcfce7,stroke:#16a34a,stroke-width:1.5px,color:#14532d;
    classDef pimpinan fill:#f3e8ff,stroke:#7e22ce,stroke-width:1.5px,color:#581c87;
    classDef admin fill:#ffedd5,stroke:#ea580c,stroke-width:1.5px,color:#7c2d12;
    classDef helper fill:#f1f5f9,stroke:#64748b,stroke-width:1.5px,color:#334155;
    classDef publik fill:#ccfbf1,stroke:#0f766e,stroke-width:1.5px,color:#134e4a;

    class A1,A2,A3,A4 aktor;
    class A5 aktorEksternal;
    class UC1,UC3,UC4,UC5,UC6,UC7,UC8,UC9,UC10 pic;
    class UC11,UC12,UC13 staf;
    class UC14,UC15,UC16,UC17 pimpinan;
    class UC18,UC19,UC20,UC22 admin;
    class UC1a,UC2,UC12a,UC14a,UC15a,UC16a,UC17a,UC18a helper;
    class UC23 publik;

    style Sistem fill:#ffffff,stroke:#194f2b,stroke-width:2px,color:#194f2b
```

---

## 2. Entity Relationship Diagram (ERD)

> **Konvensi Visual & Relasi:**
> - Latar belakang putih (`#ffffff`), header entitas hijau korporat PT Bumi Siak Pusako (`#194f2b`) dengan teks putih tebal, baris atribut bergantian putih/hijau lembut (`#ffffff` / `#f0fdf4`), serta kolom teknis berulang (`created_at`, `updated_at`, `remember_token`) diringkas agar optimal dicetak di kertas laporan A5/A4.
> - Garis utuh (`--`) menunjukkan *Foreign Key* fisik di MySQL; garis putus-putus (`..`) menunjukkan referensi logis dinamis ke Data Master (`master_roles.code`, `disposition_instructions.name`, `meeting_types.name`, `meeting_rooms.name`, `meeting_platforms.name`, `kpi_categories.name`).

### ERD 1 — Modul Pengguna, Hak Akses (RBAC), dan Organisasi (8 Tabel)

```mermaid
%%{init: {"theme": "base", "themeVariables": {"background": "#ffffff", "fontFamily": "Arial", "primaryColor": "#194f2b", "primaryTextColor": "#ffffff", "primaryBorderColor": "#194f2b", "secondaryColor": "#f0fdf4", "tertiaryColor": "#ffffff", "lineColor": "#194f2b", "textColor": "#1f2937", "edgeLabelBackground": "#ffffff", "attributeBackgroundColorOdd": "#ffffff", "attributeBackgroundColorEven": "#f0fdf4"}, "themeCSS": ".er.entityBox, .node.entity .basic.label-container { fill: #194f2b; stroke: #194f2b; } .er.attributeBoxOdd, .row-rect-odd path, .row-rect-odd rect { fill: #ffffff; stroke: #194f2b; } .er.attributeBoxEven, .row-rect-even path, .row-rect-even rect { fill: #f0fdf4; stroke: #194f2b; } .er.entityLabel { fill: #1f2937; } text.er.entityLabel[id^='text-entity-'], .label.name, .label.name p, .label.name span { color: #ffffff !important; fill: #ffffff !important; font-weight: 700 !important; } .label.attribute-type, .label.attribute-name, .label.attribute-keys, .label.attribute-comment, .label.attribute-type p, .label.attribute-name p, .label.attribute-keys p, .label.attribute-comment p { color: #1f2937 !important; fill: #1f2937 !important; } .er.relationshipLabelBox, .edgeLabel rect { fill: #ffffff !important; } .er.relationshipLabel, .edgeLabel span, .edgeLabel p { color: #194f2b !important; fill: #194f2b !important; font-weight: 600; }"}}%%
erDiagram
    departments {
        bigint id PK
        varchar code UK
        varchar name
        timestamp deleted_at
    }

    employees {
        bigint id PK
        varchar name
        varchar email UK
        bigint department_id FK
        varchar position
        timestamp deleted_at
    }

    master_roles {
        bigint id PK
        varchar code UK
        varchar name UK
        varchar description
        varchar access_scope
        boolean is_system
        boolean is_active
        int order_index
        timestamp deleted_at
    }

    users {
        bigint id PK
        bigint employee_id FK
        bigint department_id FK
        varchar name
        varchar email UK
        varchar role FK
        varchar password
        boolean is_pjs
        varchar pjs_role
        date pjs_start_date
        date pjs_end_date
        boolean has_custom_permissions
        timestamp deleted_at
    }

    permissions {
        bigint id PK
        varchar name UK
        varchar label
        varchar module
    }

    user_permissions {
        bigint id PK
        bigint user_id FK
        bigint permission_id FK
    }

    activity_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        text description
        json old_values
        json new_values
        varchar ip_address
    }

    notifications {
        uuid id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id FK
        text data
        timestamp read_at
    }

    departments |o--o{ employees : "menaungi"
    departments |o--o{ users : "menjadi unit kerja"
    employees |o--o| users : "ditautkan ke"
    master_roles ||..o{ users : "menentukan peran"
    users ||--o{ user_permissions : "memiliki izin"
    permissions ||--o{ user_permissions : "diberikan melalui"
    users |o--o{ activity_logs : "merekam aktivitas"
    users ||--o{ notifications : "menerima notifikasi"
```

---

### ERD 2 — Modul Dokumen Master SOP, Persuratan, Disposisi & Lampiran Multi-File (12 Tabel)

```mermaid
%%{init: {"theme": "base", "themeVariables": {"background": "#ffffff", "fontFamily": "Arial", "primaryColor": "#194f2b", "primaryTextColor": "#ffffff", "primaryBorderColor": "#194f2b", "secondaryColor": "#f0fdf4", "tertiaryColor": "#ffffff", "lineColor": "#194f2b", "textColor": "#1f2937", "edgeLabelBackground": "#ffffff", "attributeBackgroundColorOdd": "#ffffff", "attributeBackgroundColorEven": "#f0fdf4"}, "themeCSS": ".er.entityBox, .node.entity .basic.label-container { fill: #194f2b; stroke: #194f2b; } .er.attributeBoxOdd, .row-rect-odd path, .row-rect-odd rect { fill: #ffffff; stroke: #194f2b; } .er.attributeBoxEven, .row-rect-even path, .row-rect-even rect { fill: #f0fdf4; stroke: #194f2b; } .er.entityLabel { fill: #1f2937; } text.er.entityLabel[id^='text-entity-'], .label.name, .label.name p, .label.name span { color: #ffffff !important; fill: #ffffff !important; font-weight: 700 !important; } .label.attribute-type, .label.attribute-name, .label.attribute-keys, .label.attribute-comment, .label.attribute-type p, .label.attribute-name p, .label.attribute-keys p, .label.attribute-comment p { color: #1f2937 !important; fill: #1f2937 !important; } .er.relationshipLabelBox, .edgeLabel rect { fill: #ffffff !important; } .er.relationshipLabel, .edgeLabel span, .edgeLabel p { color: #194f2b !important; fill: #194f2b !important; font-weight: 600; }"}}%%
erDiagram
    departments {
        bigint id PK
        varchar code UK
        varchar name
    }

    users {
        bigint id PK
        bigint employee_id FK
        bigint department_id FK
        varchar name
        varchar email UK
        varchar role FK
    }

    document_types {
        bigint id PK
        varchar code UK
        varchar name
        boolean is_active
        timestamp deleted_at
    }

    document_classifications {
        bigint id PK
        varchar code UK
        varchar name UK
        boolean is_active
        timestamp deleted_at
    }

    letter_types {
        bigint id PK
        varchar code UK
        varchar name UK
        varchar description
        boolean is_active
        timestamp deleted_at
    }

    master_documents {
        bigint id PK
        varchar document_number UK
        varchar title
        bigint department_id FK
        bigint document_type_id FK
        varchar version
        date effective_date
        date expired_date
        enum control_status
        varchar confidentiality
        bigint classification_id FK
        varchar file_path
        bigint created_by FK
        timestamp deleted_at
    }

    letters {
        bigint id PK
        varchar agenda_number
        varchar letter_number UK
        enum scope
        enum direction
        varchar letter_type_code
        bigint letter_type_id FK
        varchar subject
        varchar sender
        bigint sender_department_id FK
        varchar sender_pic
        varchar recipient_institution
        varchar recipient
        varchar recipient_pic
        bigint recipient_department_id FK
        date letter_date
        date received_date
        varchar confidentiality
        bigint classification_id FK
        enum approval_status
        bigint approved_by FK
        text approval_notes
        varchar file_path
        enum followup_status
        text followup_notes
        date followup_due_date
        bigint created_by FK
        timestamp deleted_at
    }

    letter_departments {
        bigint id PK
        bigint letter_id FK
        bigint department_id FK
    }

    file_attachments {
        bigint id PK
        varchar attachable_type
        bigint attachable_id
        varchar original_name
        varchar stored_path
        varchar mime_type
        bigint file_size
        bigint uploaded_by FK
        timestamp deleted_at
    }

    disposition_instructions {
        bigint id PK
        varchar name UK
        varchar description
        int order_index
        boolean is_active
        timestamp deleted_at
    }

    dispositions {
        bigint id PK
        bigint letter_id FK
        bigint from_user_id FK
        bigint to_user_id FK
        enum urgency
        varchar instruction
        text notes
        date due_date
        enum status
        text completion_notes
        timestamp completed_at
        timestamp deleted_at
    }

    disposition_recipients {
        bigint id PK
        bigint disposition_id FK
        bigint user_id FK
        enum status
        text completion_notes
        timestamp completed_at
    }

    document_types ||--o{ master_documents : "mengklasifikasi"
    document_classifications |o--o{ master_documents : "kerahasiaan"
    departments ||--o{ master_documents : "memiliki"
    users ||--o{ master_documents : "mengunggah"
    letter_types |o--o{ letters : "jenis surat"
    document_classifications |o--o{ letters : "kerahasiaan"
    departments |o--o{ letters : "asal / tujuan"
    letters ||--o{ letter_departments : "multi-tujuan"
    departments ||--o{ letter_departments : "tujuan keluar"
    users ||--o{ letters : "mencatat"
    users |o--o{ letters : "menyetujui"
    letters ||--o{ dispositions : "didisposisikan"
    users ||--o{ dispositions : "menerbitkan"
    disposition_instructions |o..o{ dispositions : "menjadi arahan"
    dispositions ||--|{ disposition_recipients : "diteruskan ke"
    users ||--o{ disposition_recipients : "menindaklanjuti"
    users |o--o{ file_attachments : "mengunggah multi-file"
```

---

### ERD 3 — Modul Manajemen Rapat, RSVP, dan E-Notulen (6 Tabel)

```mermaid
%%{init: {"theme": "base", "themeVariables": {"background": "#ffffff", "fontFamily": "Arial", "primaryColor": "#194f2b", "primaryTextColor": "#ffffff", "primaryBorderColor": "#194f2b", "secondaryColor": "#f0fdf4", "tertiaryColor": "#ffffff", "lineColor": "#194f2b", "textColor": "#1f2937", "edgeLabelBackground": "#ffffff", "attributeBackgroundColorOdd": "#ffffff", "attributeBackgroundColorEven": "#f0fdf4"}, "themeCSS": ".er.entityBox, .node.entity .basic.label-container { fill: #194f2b; stroke: #194f2b; } .er.attributeBoxOdd, .row-rect-odd path, .row-rect-odd rect { fill: #ffffff; stroke: #194f2b; } .er.attributeBoxEven, .row-rect-even path, .row-rect-even rect { fill: #f0fdf4; stroke: #194f2b; } .er.entityLabel { fill: #1f2937; } text.er.entityLabel[id^='text-entity-'], .label.name, .label.name p, .label.name span { color: #ffffff !important; fill: #ffffff !important; font-weight: 700 !important; } .label.attribute-type, .label.attribute-name, .label.attribute-keys, .label.attribute-comment, .label.attribute-type p, .label.attribute-name p, .label.attribute-keys p, .label.attribute-comment p { color: #1f2937 !important; fill: #1f2937 !important; } .er.relationshipLabelBox, .edgeLabel rect { fill: #ffffff !important; } .er.relationshipLabel, .edgeLabel span, .edgeLabel p { color: #194f2b !important; fill: #194f2b !important; font-weight: 600; }"}}%%
erDiagram
    users {
        bigint id PK
        bigint employee_id FK
        varchar name
        varchar email UK
        varchar role FK
    }

    meeting_types {
        bigint id PK
        varchar name UK
        text description
        timestamp deleted_at
    }

    meeting_rooms {
        bigint id PK
        varchar name UK
        int capacity
        bigint created_by FK
        bigint updated_by FK
        timestamp deleted_at
    }

    meeting_platforms {
        bigint id PK
        varchar name UK
        boolean is_active
        timestamp deleted_at
    }

    meetings {
        bigint id PK
        varchar title
        varchar letter_number
        varchar sub_agenda
        varchar meeting_type
        enum meeting_mode
        varchar platform
        date meeting_date_start
        date meeting_date_end
        time start_time
        time end_time
        varchar location
        json invitees
        longtext minutes_attendees
        longtext minutes_basis
        longtext minutes_opening
        longtext minutes_directions
        longtext minutes_responses
        longtext minutes_decisions
        json minutes_point_titles
        json additional_minutes_points
        enum confidentiality
        enum status
        varchar attachment_path
        boolean is_past_archive
        varchar minutes_attachment_path
        bigint created_by FK
        timestamp deleted_at
    }

    meeting_attendances {
        bigint id PK
        bigint meeting_id FK
        varchar email
        varchar name
        enum status
        text decline_reason
        varchar token UK
        timestamp responded_at
    }

    users ||--o{ meetings : "menjadwalkan"
    users |o--o{ meeting_rooms : "mengelola"
    meeting_types |o..o{ meetings : "mengelompokkan"
    meeting_rooms |o..o{ meetings : "digunakan offline"
    meeting_platforms |o..o{ meetings : "digunakan online"
    meetings ||--o{ meeting_attendances : "mengonfirmasi RSVP"
```

---

### ERD 4 — Modul Target dan Capaian Kinerja / KPI (5 Tabel)

```mermaid
%%{init: {"theme": "base", "themeVariables": {"background": "#ffffff", "fontFamily": "Arial", "primaryColor": "#194f2b", "primaryTextColor": "#ffffff", "primaryBorderColor": "#194f2b", "secondaryColor": "#f0fdf4", "tertiaryColor": "#ffffff", "lineColor": "#194f2b", "textColor": "#1f2937", "edgeLabelBackground": "#ffffff", "attributeBackgroundColorOdd": "#ffffff", "attributeBackgroundColorEven": "#f0fdf4"}, "themeCSS": ".er.entityBox, .node.entity .basic.label-container { fill: #194f2b; stroke: #194f2b; } .er.attributeBoxOdd, .row-rect-odd path, .row-rect-odd rect { fill: #ffffff; stroke: #194f2b; } .er.attributeBoxEven, .row-rect-even path, .row-rect-even rect { fill: #f0fdf4; stroke: #194f2b; } .er.entityLabel { fill: #1f2937; } text.er.entityLabel[id^='text-entity-'], .label.name, .label.name p, .label.name span { color: #ffffff !important; fill: #ffffff !important; font-weight: 700 !important; } .label.attribute-type, .label.attribute-name, .label.attribute-keys, .label.attribute-comment, .label.attribute-type p, .label.attribute-name p, .label.attribute-keys p, .label.attribute-comment p { color: #1f2937 !important; fill: #1f2937 !important; } .er.relationshipLabelBox, .edgeLabel rect { fill: #ffffff !important; } .er.relationshipLabel, .edgeLabel span, .edgeLabel p { color: #194f2b !important; fill: #194f2b !important; font-weight: 600; }"}}%%
erDiagram
    users {
        bigint id PK
        bigint employee_id FK
        varchar name
        varchar email UK
        varchar role FK
    }

    kpi_categories {
        bigint id PK
        varchar name UK
        text description
        timestamp deleted_at
    }

    kpi_periods {
        bigint id PK
        varchar year UK
        boolean is_active
        timestamp deleted_at
    }

    kpi_units {
        bigint id PK
        varchar name UK
        varchar symbol
        boolean is_active
        timestamp deleted_at
    }

    kpis {
        bigint id PK
        varchar title
        varchar category
        decimal target_value
        decimal realization_value
        varchar unit
        bigint kpi_unit_id FK
        bigint kpi_period_id FK
        enum polarity
        enum status
        text notes
        varchar evidence_path
        int order_index
        bigint created_by FK
        bigint updated_by FK
        timestamp deleted_at
    }

    kpi_periods |o--o{ kpis : "menentukan periode"
    kpi_units |o--o{ kpis : "satuan ukur"
    kpi_categories |o..o{ kpis : "mengelompokkan"
    users |o--o{ kpis : "membuat"
    users |o--o{ kpis : "memperbarui"
```

---

### ERD 5 — Ringkasan Keseluruhan Sistem (27 Tabel Aplikasi SIAK)

> Menampilkan seluruh 27 tabel aplikasi SIAK secara ringkas (`PK`, `FK`, `UK`, dan 1–2 atribut kunci per tabel), termasuk 5 tabel baru Gelombang 9 (`letter_types`, `kpi_units`, `document_classifications`, `letter_departments`, dan `file_attachments`).

```mermaid
%%{init: {"theme": "base", "themeVariables": {"background": "#ffffff", "fontFamily": "Arial", "primaryColor": "#194f2b", "primaryTextColor": "#ffffff", "primaryBorderColor": "#194f2b", "secondaryColor": "#f0fdf4", "tertiaryColor": "#ffffff", "lineColor": "#194f2b", "textColor": "#1f2937", "edgeLabelBackground": "#ffffff", "attributeBackgroundColorOdd": "#ffffff", "attributeBackgroundColorEven": "#f0fdf4"}, "themeCSS": ".er.entityBox, .node.entity .basic.label-container { fill: #194f2b; stroke: #194f2b; } .er.attributeBoxOdd, .row-rect-odd path, .row-rect-odd rect { fill: #ffffff; stroke: #194f2b; } .er.attributeBoxEven, .row-rect-even path, .row-rect-even rect { fill: #f0fdf4; stroke: #194f2b; } .er.entityLabel { fill: #1f2937; } text.er.entityLabel[id^='text-entity-'], .label.name, .label.name p, .label.name span { color: #ffffff !important; fill: #ffffff !important; font-weight: 700 !important; } .label.attribute-type, .label.attribute-name, .label.attribute-keys, .label.attribute-comment, .label.attribute-type p, .label.attribute-name p, .label.attribute-keys p, .label.attribute-comment p { color: #1f2937 !important; fill: #1f2937 !important; } .er.relationshipLabelBox, .edgeLabel rect { fill: #ffffff !important; } .er.relationshipLabel, .edgeLabel span, .edgeLabel p { color: #194f2b !important; fill: #194f2b !important; font-weight: 600; }"}}%%
erDiagram
    departments {
        bigint id PK
        varchar code UK
        varchar name
    }

    employees {
        bigint id PK
        varchar email UK
        bigint department_id FK
        varchar position
    }

    master_roles {
        bigint id PK
        varchar code UK
        varchar access_scope
    }

    users {
        bigint id PK
        bigint employee_id FK
        bigint department_id FK
        varchar email UK
        varchar role FK
        boolean is_pjs
    }

    permissions {
        bigint id PK
        varchar name UK
        varchar module
    }

    user_permissions {
        bigint id PK
        bigint user_id FK
        bigint permission_id FK
    }

    activity_logs {
        bigint id PK
        bigint user_id FK
        varchar action
    }

    notifications {
        uuid id PK
        bigint notifiable_id FK
        timestamp read_at
    }

    document_types {
        bigint id PK
        varchar code UK
        varchar name
    }

    master_documents {
        bigint id PK
        varchar document_number UK
        bigint department_id FK
        bigint document_type_id FK
        bigint created_by FK
        enum control_status
    }

    letters {
        bigint id PK
        varchar letter_number UK
        bigint recipient_department_id FK
        bigint approved_by FK
        bigint created_by FK
        enum direction
        enum approval_status
    }

    disposition_instructions {
        bigint id PK
        varchar name UK
    }

    dispositions {
        bigint id PK
        bigint letter_id FK
        bigint from_user_id FK
        bigint to_user_id FK
        enum urgency
        enum status
    }

    disposition_recipients {
        bigint id PK
        bigint disposition_id FK
        bigint user_id FK
        enum status
    }

    meeting_types {
        bigint id PK
        varchar name UK
    }

    meeting_rooms {
        bigint id PK
        varchar name UK
        bigint created_by FK
    }

    meeting_platforms {
        bigint id PK
        varchar name UK
    }

    meetings {
        bigint id PK
        varchar title
        date meeting_date_start
        enum status
        boolean is_past_archive
        bigint created_by FK
    }

    meeting_attendances {
        bigint id PK
        bigint meeting_id FK
        varchar email
        varchar token UK
        enum status
    }

    kpi_categories {
        bigint id PK
        varchar name UK
    }

    kpi_periods {
        bigint id PK
        varchar year UK
    }

    kpis {
        bigint id PK
        varchar title
        bigint kpi_period_id FK
        bigint created_by FK
        bigint updated_by FK
        enum status
    }

    departments |o--o{ employees : "menaungi"
    departments |o--o{ users : "unit kerja"
    employees |o--o| users : "ditautkan"
    master_roles ||..o{ users : "peran"
    users ||--o{ user_permissions : "memiliki"
    permissions ||--o{ user_permissions : "izin"
    users |o--o{ activity_logs : "mencatat"
    users ||--o{ notifications : "menerima"
    document_types ||--o{ master_documents : "tipe"
    departments ||--o{ master_documents : "pemilik"
    users ||--o{ master_documents : "mengunggah"
    departments |o--o{ letters : "tujuan"
    users ||--o{ letters : "mencatat"
    letters ||--o{ dispositions : "didisposisikan"
    users ||--o{ dispositions : "menerbitkan"
    disposition_instructions |o..o{ dispositions : "instruksi"
    dispositions ||--|{ disposition_recipients : "penerima"
    users ||--o{ disposition_recipients : "menindaklanjuti"
    users ||--o{ meetings : "menjadwalkan"
    users |o--o{ meeting_rooms : "mengelola"
    meeting_types |o..o{ meetings : "jenis"
    meeting_rooms |o..o{ meetings : "ruangan"
    meeting_platforms |o..o{ meetings : "platform"
    meetings ||--o{ meeting_attendances : "RSVP"
    kpi_periods |o--o{ kpis : "periode"
    kpi_categories |o..o{ kpis : "kategori"
    users |o--o{ kpis : "mengelola"
```

---

## 3. Bonus: Prompt Pendek untuk Mermaid AI Chat (Mermaid Chart)

Setelah menempelkan kode **Use Case Diagram** di editor **Mermaid Chart (Mermaid AI)**, Anda dapat menempelkan prompt singkat berikut di kolom **Mermaid AI Chat** jika ingin merapikan posisi aktor secara vertikal di sisi kiri dan menampilkan ikon *stick figure* UML standar:

> **Prompt untuk Use Case Diagram:**
> *"Pertahankan seluruh nama aktor, use case, warna kapsul, serta relasi «include», «extend», dan mewarisi persis seperti kode saat ini tanpa menerjemahkan atau mengubah teksnya. Susun 4 aktor internal (PIC Unit Kerja, Staf Sekretariat Komisaris, Pimpinan Komisaris, Super Admin) secara vertikal rapi di sisi kiri luar kotak sistem dan Peserta Rapat (Publik) di sisi kanan luar, ubah bentuk node aktor menjadi ikon stick figure UML jika didukung, serta pastikan seluruh garis asosiasi rapi dan tidak saling bertumpuk di atas latar belakang putih."*
