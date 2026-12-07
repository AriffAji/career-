# ERD SI-CAREER

Versi 1 (Hari 3). Hanya kolom kunci yang ditampilkan; daftar kolom lengkap ada di data dictionary (DATABASE.md).
Catatan: CHECK constraint "tepat satu kolom sumber terisi" memerlukan MySQL 8.0.16 ke atas.

## 1. Master dan impor

```mermaid
erDiagram
    organizational_units ||--o{ departments : memiliki
    organizational_units ||--o{ employees : menaungi
    departments ||--o{ employees : menaungi
    import_batches ||--o{ import_staging_rows : berisi
    import_batches ||--o{ employee_change_flags : menghasilkan
    import_batches ||--o{ employees : "last_import_batch_id"
    employees ||--o{ employee_change_flags : memiliki
    employees ||--o{ import_staging_rows : "dicocokkan"

    employees {
        bigint id PK
        char nip UK
        varchar full_name
        date pns_tmt
        varchar grade
        date rank_tmt
        bigint organizational_unit_id FK
        bigint department_id FK
        varchar employment_status
        date retirement_date
        varchar source
        bigint last_import_batch_id FK
    }
    import_batches {
        bigint id PK
        varchar file_name
        json column_mapping
        varchar status
        datetime synced_at
    }
    import_staging_rows {
        bigint id PK
        bigint import_batch_id FK
        char nip
        bigint employee_id FK
        varchar result
        json errors
    }
    employee_change_flags {
        bigint id PK
        bigint employee_id FK
        bigint import_batch_id FK
        varchar field_name
        boolean affects_calculation
        varchar status
    }
```

## 2. Riwayat, KGB, dan transaksi

```mermaid
erDiagram
    employees ||--o{ employee_rank_histories : memiliki
    employees ||--o{ employee_position_histories : memiliki
    employees ||--o{ kgb_records : memiliki
    employees ||--o{ promotion_records : memiliki
    employees ||--o{ functional_position_records : memiliki
    employees ||--o| retirement_records : memiliki
    promotion_records ||--o{ employee_rank_histories : "menghasilkan"
    functional_position_records ||--o{ employee_position_histories : "menghasilkan"
    kgb_records ||--o{ kgb_postponements : "ditunda oleh"
    kgb_records ||--o{ kgb_status_histories : "riwayat status"
    kgb_records ||--o| kgb_records : "previous_kgb_id"
    kgb_records }o--o| employee_rank_histories : "rank_history_id"
    kgb_records }o--o| salary_table_versions : "versi gaji dipakai"
    salary_table_versions ||--o{ salary_table_items : berisi

    kgb_records {
        bigint id PK
        bigint employee_id FK
        int sequence_no
        bigint previous_kgb_id FK
        date scheduled_tmt
        date effective_tmt
        varchar status
        bigint rank_history_id FK
        varchar grade_used
        tinyint service_years_used
        bigint salary_table_version_id FK
        decimal old_salary
        decimal new_salary
        varchar sk_number
        date sk_date
    }
    kgb_postponements {
        bigint id PK
        bigint kgb_record_id FK
        date original_tmt
        date new_tmt
        date decision_date
        varchar decision_number
    }
    employee_rank_histories {
        bigint id PK
        bigint employee_id FK
        varchar grade
        date effective_tmt
        bigint promotion_record_id FK
    }
    promotion_records {
        bigint id PK
        bigint employee_id FK
        varchar old_grade
        varchar new_grade
        date new_tmt
        varchar status
    }
    functional_position_records {
        bigint id PK
        bigint employee_id FK
        varchar new_position
        date new_tmt
        varchar status
    }
    retirement_records {
        bigint id PK
        bigint employee_id FK "unique"
        date estimated_date
        date retirement_tmt
        varchar status
    }
    salary_table_versions {
        bigint id PK
        varchar version_name
        date valid_from
        date valid_to
    }
    salary_table_items {
        bigint id PK
        bigint salary_table_version_id FK
        varchar grade
        tinyint service_years
        decimal basic_salary
    }
```

## 3. Timeline, dokumen, checklist, dan sistem

```mermaid
erDiagram
    employees ||--o{ employee_career_events : memiliki
    employees ||--o{ employee_documents : memiliki
    employees ||--o{ reminders : memiliki
    employees ||--o{ generated_documents : memiliki
    document_templates ||--o{ generated_documents : "dasar"
    kgb_records ||--o{ generated_documents : "SK KGB"
    process_requirements ||--o{ process_requirement_completions : "dicentang pada"
    employee_documents ||--o| employee_documents : "replaced_by_id"
    users ||--o{ activity_logs : mencatat

    employee_career_events {
        bigint id PK
        bigint employee_id FK
        varchar category
        date event_date
        bigint kgb_record_id FK "salah satu terisi"
        bigint kgb_postponement_id FK
        bigint promotion_record_id FK
        bigint functional_position_record_id FK
        bigint retirement_record_id FK
        bigint rank_history_id FK
        bigint position_history_id FK
        json detail
    }
    employee_documents {
        bigint id PK
        bigint employee_id FK
        varchar category
        varchar stored_path
        varchar checksum
        boolean is_current
        bigint replaced_by_id FK
        bigint kgb_record_id FK
        bigint promotion_record_id FK
    }
    reminders {
        bigint id PK
        bigint employee_id FK
        varchar type
        date target_date
        date remind_at
        varchar dedupe_key UK
        datetime read_at
        boolean is_superseded
    }
    process_requirements {
        bigint id PK
        varchar process_type
        varchar name
        boolean is_active
    }
    process_requirement_completions {
        bigint id PK
        bigint process_requirement_id FK
        boolean is_completed
    }
    document_templates {
        bigint id PK
        varchar code
        json placeholder_map
        boolean is_active
    }
    generated_documents {
        bigint id PK
        bigint document_template_id FK
        bigint employee_id FK
        varchar format
        json data_snapshot
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        json properties
    }
    application_settings {
        bigint id PK
        varchar key UK
        json value
    }
```

## 4. Aturan integritas penting

1. `employees.nip` unik. Impor dan input manual memakai kunci yang sama.
2. Sinkronisasi impor hanya menulis ke `employees` dan `employee_change_flags`. Tabel riwayat dan transaksi tidak disentuh.
3. `employee_career_events`: CHECK agar tepat satu kolom sumber terisi (atau `source_type = manual`), dan UNIQUE pada setiap kolom sumber sehingga satu transaksi hanya muncul satu kali.
4. `kgb_records`: nominal dan golongan adalah snapshot. Perubahan tabel gaji tidak mengubah baris lama.
5. `kgb_postponements` tidak pernah di-update atau dihapus. Penundaan baru adalah baris baru.
6. `employee_documents`: penggantian dokumen membuat baris baru, baris lama diberi `replaced_by_id`.
7. `reminders.dedupe_key` unik. Jadwal berubah: baris lama `is_superseded = true`, baris baru dibuat.
