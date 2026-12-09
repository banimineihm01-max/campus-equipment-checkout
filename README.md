# University of Central Chicago Equipment Checkout

## Final application

University of Central Chicago Equipment Checkout lets staff manage inventory and borrowers, check out items, and record returns. The app uses PHP 8.1 or newer, PDO MySQL, Apache, and MariaDB.

- Equipment and borrowers each support adding, viewing, editing, and deleting records. Loan history prevents deletion of referenced equipment or borrowers.
- The equipment list supports text search and an availability filter. New Checkout records a borrower, item, signed-in staff member, and due date. The database prevents two active loans for the same item.
- Returns lists open loans, includes an overdue filter, and makes returned equipment available again if it is in service. The application uses Chicago time for loan dates.
- Staff accounts use hashed passwords. PHP checks each session before displaying or changing records. Write forms check a session token. The local VM demo uses HTTP. Use HTTPS before deploying for real users.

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

## Setup

1. Install Apache, PHP with `pdo_mysql`, and MariaDB. For a fresh database, import `database/schema.sql`. For demo inventory, import `database/sample-data.sql`. An existing Check-In 2 database already has the required tables.
2. Create the local MariaDB account `equipment_app` with SELECT, INSERT, UPDATE, and DELETE privileges on `campus_equipment_checkout.*`.
3. In a local checkout of this repo, copy `equipment/db.example.php` to `equipment/db.php` and enter the database password. On an existing VM, you can copy the current working `db.php` into the local checkout for the next step.
4. From the repo root, create the first staff account in Bash. Replace the sample name and email. Enter a unique password when prompted.

   ```bash
   read -rsp 'Staff password: ' staff_password
   printf '\n'
   printf '%s\n' "$staff_password" | php scripts/create-staff.php Demo Staff staff@example.test
   unset staff_password
   ```

5. Deploy the contents of `equipment/` to the server's `equipment/` directory. Keep the working `db.php` there. Keep `scripts/` outside the web root. Open `/equipment/` and sign in with the account you just created.

## Staff sign-in

1. Open `http://ucc.test/equipment/login.php` on the demo PC. If you use a different VM address, open `/equipment/login.php` on that address.
2. Enter `staff@example.test` in **Email** for the demo account, or use the email you chose in Setup step 4.
3. Enter the password set when the account was created. For the existing class demo, get the password from the project team.
4. Click **Sign in** to open the Equipment page.

## Demo

1. Sign in and demonstrate creating, reading, editing, and deleting a test equipment record.
2. Create a test borrower, find it in the list, edit it, and delete it. Use a separate borrower for loan history.
3. Check out an available item. Show it in Returns, confirm it disappears from Available only, record the return, then confirm the item is available again.
4. Show the overdue filter using an active past-due loan in the demo database. Sign out and confirm a direct link to a protected page redirects to sign-in.

## AI assistance

ChatGPT helped draft PHP, SQL sample data, setup instructions, and the demo walkthrough.
