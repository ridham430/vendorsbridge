# VendorBridge — Procurement & Vendor Management ERP

## 🚀 Setup Instructions (5 minutes)

### Requirements
- XAMPP / WAMP / MAMP (PHP 7.4+ and MySQL 5.7+)
- Any browser

---

### Step 1 — Copy Files
```
Copy the `vendorbridge/` folder to:
- XAMPP → C:/xampp/htdocs/vendorbridge
- WAMP  → C:/wamp64/www/vendorbridge
- MAMP  → /Applications/MAMP/htdocs/vendorbridge
```

### Step 2 — Create Database
1. Open **phpMyAdmin** → http://localhost/phpmyadmin
2. Click **New** → Database name: `vendorbridge` → Create
3. Click **Import** → Choose `vendorbridge.sql` → Go

### Step 3 — Configure DB (if needed)
Edit `config/db.php` if your MySQL credentials differ:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // your MySQL username
define('DB_PASS', '');          // your MySQL password (blank for XAMPP default)
define('DB_NAME', 'vendorbridge');
```

### Step 4 — Open Browser
```
http://localhost/vendorbridge
```

---

## 🔑 Demo Login Credentials
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@vendorbridge.com | password |
| Manager / Approver | manager@vendorbridge.com | password |
| Procurement Officer | officer@vendorbridge.com | password |
| Vendor | vendor@techsupply.com | password |

---

## 📋 Complete Workflow Demo

1. **Login** as `officer@vendorbridge.com`
2. **Dashboard** — See metrics, pending approvals, recent RFQs
3. **Vendors** → Add / edit vendors with GST details
4. **RFQ Management** → Create RFQ, assign vendors
5. **Quotation Compare** → Select RFQ → View side-by-side comparison → Click "Select & Approve"
6. **Logout** → Login as `manager@vendorbridge.com`
7. **Approvals** → Click "Approve & Generate PO" → PO + Invoice auto-created!
8. **PO & Invoices** → View Invoice → Print / Send Email
9. **Activity Logs** → Full audit trail

---

## 🏗️ Tech Stack
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Icons**: Tabler Icons (CDN)
- **Fonts**: Google Fonts — Inter

## 📁 Project Structure
```
vendorbridge/
├── index.php           # Login page
├── logout.php
├── dashboard.php       # Main dashboard with analytics
├── vendors.php         # Vendor CRUD + search/filter
├── rfq.php             # RFQ creation & management
├── quotations.php      # Quotation list
├── compare.php         # Side-by-side quotation comparison
├── approvals.php       # Approval workflow (Manager only)
├── invoice.php         # PO & Invoice + Print + Email
├── activity.php        # Audit logs
├── config/
│   └── db.php          # Database + session + helpers
├── includes/
│   └── sidebar.php     # Shared navigation
├── assets/
│   ├── css/style.css   # Complete stylesheet
│   └── js/main.js      # JS utilities
└── vendorbridge.sql    # Full database with demo data
```

## ✨ Key Features
- ✅ Role-based access control (Admin / Manager / Officer / Vendor)
- ✅ Complete RFQ → Quote → Compare → Approve → PO → Invoice workflow
- ✅ Auto-generated PO & Invoice on approval
- ✅ Side-by-side quotation comparison with lowest price highlight
- ✅ GST calculation (CGST + SGST @ 18%)
- ✅ Invoice print (Ctrl+P / browser print)
- ✅ Email simulation
- ✅ Full activity audit trail
- ✅ Indian GST number format
- ✅ Responsive design
