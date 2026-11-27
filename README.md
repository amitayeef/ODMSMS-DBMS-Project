# Online Digital Marketing Service Management System (ODMSMS)

**Course:** Database Management System Lab (CSE-2424)

A centralized database-driven web platform where a digital marketing agency/engineer manages services, packages, coupons, orders, payments, deliverables, and sales analytics, while clients browse services, place orders, track progress, and leave reviews.

## Key Features
- **Role-Based Authentication:** Separate portals for **Client** and **Admin / Engineer** with `AccessLog` login/logout tracking.
- **18 Normalized Tables (4 Modules):** Users & Security, Service Catalog, Orders & Payments, and Delivery & Feedback.
- **ACID Transaction Order Placement:** Atomic order creation, coupon validation/usage update, invoice generation, and audit logging.
- **Automated Database Triggers:** Automatically logs order status transitions (`OrderStatusHistory`), writes system `AuditLog`, and sends client `Notification`.
- **SQL Analytics Views:** Live monthly revenue (`vw_sales_analytics`) and top services (`vw_top_services`).
- **Payment Verification & Deliverables:** Admin verifies bKash/Nagad/Bank `Transaction ID`, updates order lifecycle, and uploads campaign reports.

## Tech Stack
- **Database:** MySQL / MariaDB (XAMPP)
- **Backend:** PHP (MySQLi Prepared Statements, ACID Transactions)
- **Frontend:** HTML5, Bootstrap 5

## Local Setup (XAMPP)
1. Clone or copy this folder into `xampp/htdocs/ODMSMS`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `odmsms_db`, and import `odmsms_db.sql`.
4. Visit `http://localhost/ODMSMS/` in your browser.

## Demo Credentials
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@odmsms.com` | `123456` |
| **Client** | `client@odmsms.com` | `123456` |
