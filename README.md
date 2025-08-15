# E-Commerce Website Project

This is a sample e-Commerce website built with **PHP** and **MySQL**.  
It demonstrates **object-oriented programming (OOP)**, CRUD operations, file uploads, session management, search filtering, and PDF invoice generation.

---

## Features

- **Front End**
  - Product listing with search/filter options
  - Product detail pages
  - Shopping cart (add/update/remove items)
  - User registration and login
  - Checkout process with PDF invoice generation
- **Admin Panel**
  - Manage products and users (Create/Read/Update/Delete)
  - Product image uploads
- **REST API**
  - `api.php` returns product data in JSON format
- **Security**
  - Uses PDO with prepared statements to prevent SQL Injection & XSS
- **Database**
  - Normalized (3NF) structure
  - SQL dump included for quick setup

---

## Project Structure

- **/includes/** → configuration & shared header/footer files  
- **/classes/** → object-oriented classes (Database, Product, User, Order)  
- **/admin/** → admin panel pages  
- **/lib/** → third-party libraries (FPDF for invoice generation)  
- **/assets/** → CSS, product images, and uploads  

---

## Installation & Setup (XAMPP)

1. **Copy Project**
   - Place this folder in:  
     `C:\xampp\htdocs\EcommerceProject`  

2. **Start XAMPP**
   - Open **XAMPP Control Panel**
   - Start **Apache** and **MySQL**

3. **Create Database**
   - Go to: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
   - Create a new database: `ecommerce`

4. **Import SQL Data**
   - Select the `ecommerce` database
   - Click **Import**
   - Choose `database/ecommerce.sql` and click **Go**

5. **Configure Database Connection**
   - Copy `includes/config.example.php` → `includes/config.php`
   - Edit `config.php` and update with your local DB credentials:
     ```php
     $host = 'localhost';
     $db   = 'ecommerce';
     $user = 'root';
     $pass = ''; // empty password for XAMPP by default
     ```

6. **Run the Project**
   - Open your browser and go to:  
     [http://localhost/EcommerceProject](http://localhost/EcommerceProject)

---

## Admin Login
- **Email:** `admin@example.com`  
- **Password:** *(the original password you hashed, e.g., YourNewPassword123!)* 

---

## Notes
- Requires PHP 8.x (tested on XAMPP v8.x)  
- Store credentials in `config.php` locally (never commit this file to GitHub)  
- If you change DB name, update it in `config.php`

---
