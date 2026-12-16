# Smart Healthcare Appointment and Patient Record System

A full-stack healthcare web application with a modern **React + Vite** frontend and a **PHP 8.2 + MySQL** backend powered by **XAMPP Apache**.

---

## 🚀 Tech Stack

- **Frontend:** React 19 + Vite, Vanilla CSS design system
- **Backend:** PHP 8.2 (REST API, PDO prepared statements)
- **Database:** MySQL (phpMyAdmin `smart_healthcare` database)
- **Web Server:** XAMPP Apache (`http://localhost`)

---

## 📁 Project Architecture

```text
Smart-Healthcare-System/
├── backend/
│   ├── config/
│   │   └── database.php             # PDO database connection, CORS & helpers
│   ├── api/
│   │   ├── auth/
│   │   │   ├── login.php            # Patient, Doctor, Admin login
│   │   │   └── register.php         # Patient registration
│   │   ├── doctors/
│   │   │   ├── list.php             # Doctor directory & search/filter
│   │   │   └── get.php              # Single doctor detail & slots
│   │   ├── appointments/
│   │   │   ├── create.php           # Book appointment
│   │   │   ├── list.php             # View appointments by patient/doctor
│   │   │   ├── update.php           # Update status (Confirmed/Completed/Cancelled)
│   │   │   └── cancel.php           # Cancel appointment
│   │   ├── patients/
│   │   │   └── profile.php          # Get & update patient profile
│   │   ├── medical_records/
│   │   │   └── list.php             # Get & create clinical history records
│   │   └── prescriptions/
│   │       └── list.php             # Get & create digital e-prescriptions
│   ├── database_seed.sql            # Complete database dump with tables & seed records
│   ├── seed.php                     # Automated database seeder script
│   └── index.php                    # API Health check & discovery endpoint
├── src/
│   ├── components/                  # Navbar, Footer, DashboardLayout, etc.
│   ├── pages/                       # Public & role-specific pages
│   │   ├── admin/                   # Admin portal
│   │   ├── doctor/                  # Doctor console
│   │   └── patient/                 # Patient dashboard & records
│   └── services/
│       └── api.js                   # REST client for backend communication
└── README.md
```

---

## ⚙️ How to Run the PHP Backend Using XAMPP

### 1. Start XAMPP Control Panel
1. Open the **XAMPP Control Panel** as Administrator.
2. Click **Start** for **Apache**.
3. Click **Start** for **MySQL**.

### 2. Verify Database in phpMyAdmin
1. Navigate to: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Ensure the database `smart_healthcare` exists.
   - If not yet created, click **New**, set database name to `smart_healthcare` with collation `utf8mb4_general_ci`, and click **Create**.
3. If tables are empty or need sample data:
   - Import `backend/database_seed.sql` in phpMyAdmin, OR
   - Open in your browser: [http://localhost/backend/seed.php?force=1](http://localhost/backend/seed.php?force=1)

### 3. Link Backend to XAMPP Apache
The backend files must be accessible by Apache.

#### Method A: Directory Junction (Already created)
If you are running on this machine, a directory junction has already been created from `C:\xampp\htdocs\backend` to `d:\Smart-Healthcare-System\backend`.

If you ever move the project or reinstall XAMPP, open Command Prompt as Administrator and run:
```cmd
mklink /J "C:\xampp\htdocs\backend" "d:\Smart-Healthcare-System\backend"
```

#### Method B: Direct Copy
Alternatively, copy the `backend` folder into `C:\xampp\htdocs\`:
```text
C:\xampp\htdocs\backend\
```

### 4. Verify Backend Health
Open this URL in your web browser:
```text
http://localhost/backend/index.php
```
You should see a JSON status response confirming MySQL connection and table row counts:
```json
{
  "success": true,
  "message": "Smart Healthcare System REST API is operational and connected to MySQL.",
  "data": {
    "system": "Smart Healthcare API",
    "version": "1.0.0",
    "php_version": "8.2.12",
    "database": "smart_healthcare"
  }
}
```

---

## 💻 How to Run the Frontend

1. In the project root directory, start the Vite development server:
   ```bash
   npm run dev
   ```
2. Open your browser and navigate to:
   ```text
   http://localhost:5173
   ```

---

## 🧪 Testing Login, Registration, and Appointments

### 1. Test Demo Accounts
The database comes seeded with the following credentials:

| Role | Email | Password | Dashboard URL |
| :--- | :--- | :--- | :--- |
| **Patient** | `rahul.sharma@example.com` | `password123` | `/patient/dashboard` |
| **Doctor** | `priya.sharma@healthcare.com` | `doctor123` | `/doctor/dashboard` |
| **Pharmacist** | `pharmacist@healthcare.com` | `pharma123` | `/pharmacist/dashboard` |
| **Admin** | `admin@healthcare.com` | `admin123` | `/admin/dashboard` |

---

## 💊 Integrated MediFlow Smart Pharmacy Features

The **MediFlow** pharmacy ordering and FEFO management system has been seamlessly integrated into this platform:

1. **Public & Patient Pharmacy Store (`/pharmacy`)**:
   - Browse certified pharmaceutical catalog with product images, generic compositions, dosages, and pack sizes.
   - Filter by categories (*Pain Relief, Antibiotics, Heart Care, Diabetes Care, Vitamins, Digestion*).
   - Search by brand or generic salt name; filter by **OTC** vs **℞ Prescription Required**.
   - Grounded **Clinical AI Drug Assistant** modal to check approved indications, safe dosing limits, food interactions, and contraindications.

2. **Cart & Prescription Checkout (`/pharmacy/cart` & `/pharmacy/checkout`)**:
   - Interactive shopping cart with item quantity adjustments and line totals.
   - Prescription verification alert when prescription-required drugs are added.
   - Option to link official clinic e-Rx consultations directly or upload prescription slips.
   - Simulated payment via UPI, Credit/Debit Card, or Cash on Delivery.

3. **Live Order Tracking (`/pharmacy/orders/:id`)**:
   - Visual 5-stage progress timeline (*Order Placed → Verified by Pharmacist → Packed → Dispatched → Out for Delivery → Delivered*).
   - Complete itemized invoice and fulfillment receipts.

4. **Chief Pharmacist Console (`/pharmacist/*`)**:
   - **Prescription Queue**: Review uploaded customer prescriptions against pharmaceutical guidelines with Approve / Reject / Clarify actions.
   - **Order Pipeline**: Advance orders from verification through dispatch and delivery.
   - **FEFO Inventory**: First-Expiry-First-Out stock control with rack locations, lot codes, and near-expiry alerts.

5. **Admin Pharmacy Management (`/admin/pharmacy`)**:
   - Add, edit, or delete medicines in the active catalog.
   - Real-time stock counts and warehouse batch tracking.
   - Platform-wide pharmacy revenue and order oversight.

