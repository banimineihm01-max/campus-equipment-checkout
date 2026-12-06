# University of Central Chicago Equipment Checkout

## Data Model

```mermaid
erDiagram
    categories {
        INT_UNSIGNED category_id PK
        VARCHAR(80) name UK
        TEXT description
    }
    equipment {
        INT_UNSIGNED equipment_id PK
        INT_UNSIGNED category_id FK
        VARCHAR(50) asset_tag UK
        VARCHAR(150) name
        TEXT description
        TEXT condition_notes
        VARCHAR(20) service_status
    }
    borrowers {
        INT_UNSIGNED borrower_id PK
        VARCHAR(30) student_number UK
        VARCHAR(50) first_name
        VARCHAR(50) last_name
        VARCHAR(255) email UK
        VARCHAR(25) phone
    }
    staff {
        INT_UNSIGNED staff_id PK
        VARCHAR(50) first_name
        VARCHAR(50) last_name
        VARCHAR(255) email UK
        VARCHAR(255) password_hash
    }
    checkouts {
        INT_UNSIGNED checkout_id PK
        INT_UNSIGNED equipment_id FK
        INT_UNSIGNED borrower_id FK
        INT_UNSIGNED staff_id FK
        DATETIME checked_out_at
        DATETIME due_at
        DATETIME returned_at
        TEXT notes
        INT_UNSIGNED active_equipment_id UK "Generated; NULL after return"
    }
    categories ||--o{ equipment : groups
    equipment ||--o{ checkouts : has
    borrowers ||--o{ checkouts : borrows
    staff ||--o{ checkouts : issues
```

`INT_UNSIGNED` means `INT UNSIGNED` in MariaDB.

## Project Check-In 1

Date: November 11, 2026

### Project description

Campus Equipment Checkout is a PHP and MariaDB application for tracking campus equipment loans. The project will let staff manage equipment, record who borrows it, and track due dates and returns. The current version lets users add equipment and view the equipment list.

### Current features

- Connect PHP to MariaDB using PDO.
- View equipment stored in the database.
- Add equipment with a name, unique asset tag, and category.
- Load category choices from the database.
- Check required fields and show a message for duplicate asset tags.
- Return to the equipment list after saving.

### Database schema

The database has five tables: `categories`, `equipment`, `borrowers`, `staff`, and `checkouts`. Equipment belongs to a category. Each checkout links equipment, a borrower, and a staff member, with checkout, due, and return dates.

There are no schema changes since week 9. The Mermaid ERD in the Data Model section and [database/schema.sql](database/schema.sql) describe the current schema. The generated `active_equipment_id` column prevents the same item from having more than one active checkout.

The test data includes a Laptops category and a Dell Laptop with asset tag LAP-001. [database/sample-data.sql](database/sample-data.sql) contains this sample data.

### Screenshots

Database tables in phpMyAdmin (week 9 screenshot; table structure is unchanged):

![Database tables in phpMyAdmin](screenshots/database-tables.png)

Equipment list showing data read from MariaDB through PHP:

![Equipment list](screenshots/equipment-list.png)

Add Equipment form with categories loaded from MariaDB:

![Add Equipment form](screenshots/add-equipment.png)

### Progress summary

**Complete:** The database and relationships are set up. PHP connects to MariaDB through PDO. Adding and viewing equipment work in the VM. A Dell Laptop was added through the form and appeared on the equipment list.

**Not complete and known issues:** Editing and deleting equipment, borrower pages, checkout and return pages, availability search, and the overdue list are not built yet. The pages use basic HTML and still need styling. When the add form shows an error, the entered fields need to be filled in again. Staff login is not implemented.

**Blockers or help needed:** No current blocker for adding and viewing equipment. Feedback on the database design and the current PDO pages would help before building the checkout features.

**Next steps:** Add equipment editing and deletion, then build borrower and checkout pages. Test returns and availability, add an overdue list, and improve the page layout.

## Project Check-In 2

December 2, 2026

### Equipment workflow

The equipment list now has Edit and Delete links for each item. Add Equipment saves a name, asset tag, and category. Edit opens the same form with the item's current values. Delete shows the name and asset tag for confirmation. Each successful change returns to the list.

![Equipment list with the loaner laptop](screenshots/equipment-list-check-in-2.png)

![Edit form for equipment record 2](screenshots/equipment-edit-check-in-2.png)

![Dell and loaner laptop records in phpMyAdmin](screenshots/equipment-records.png)

[Equipment CRUD recording](screenshots/equipment-crud.mp4)

The recording shows a test item being added, displayed in the equipment list, renamed, and deleted. The original two laptops are still listed afterward.

### Validation and security

The form checks required fields, limits the length of the name and asset tag, and checks the category against the database. Each asset tag must be unique. PHP uses PDO prepared statements for user input and escapes names and tags with `htmlspecialchars` before displaying them. Each form submission checks a token stored in the user's session. The database password stays in the VM's local configuration. A foreign key prevents deleting equipment with checkout history.

### Remaining tasks

Finish borrower records, checkouts, returns, availability search, and the overdue list before the final presentation.

### Known issues

Staff login and access checks are still missing. Anyone with access to the equipment pages can change inventory. The current VM site uses HTTP.

## Running the current version

1. Use Apache, PHP with `pdo_mysql`, and MariaDB.
2. On a new database, import `database/schema.sql`. Do not rerun it over the existing VM tables.
3. Optionally import `database/sample-data.sql` to add the example category and laptop.
4. Create a MariaDB account named `equipment_app` on `localhost` with SELECT, INSERT, UPDATE, and DELETE permissions on `campus_equipment_checkout.*`.
5. Copy the `equipment` folder into the web server document root, such as `/var/www/html/`.
6. Copy `equipment/db.example.php` to `equipment/db.php` and replace `YOUR_PASSWORD` with the account's database password. The VM already has its working `db.php`; keep that file.
7. Open `/equipment/` through the web server.

The PHP pages follow the separate-page PDO approach from the week 11 CRUD demo. The real `db.php` is excluded from Git so the database password is not published.
