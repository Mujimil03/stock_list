
# 📦 Stock List Management System

A simple and user-friendly **Stock List Management System** developed to manage, organize, and monitor product inventory.

This application allows users to add, view, edit, delete, search, and update stock items. It displays product information in a clear table format with categories, item names, quantities, and units.

## 🚀 Features

- Add new stock items.
- View all stock items.
- Edit existing stock details.
- Delete stock items.
- Update product quantities.
- Search products by name.
- Filter products by category.
- Highlight zero-quantity items.
- Responsive design for desktop and mobile.
- Store stock information in MySQL database.

## 💻 Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | UI design and styling |
| JavaScript | Interactive functions |
| PHP | Backend development |
| MySQL | Database management |
| XAMPP | Local server |

## 📂 Project Structure

```text
stock_list/
│
├── index.php
├── dashboard.php
├── db.php
├── add_item.php
├── edit_item.php
├── delete_item.php
├── fetch_items.php
├── style.css
├── script.js
├── database.sql
└── README.md
```

## ⚙️ Installation and Setup

### Step 1: Install XAMPP

Download and install XAMPP on your computer.

### Step 2: Clone Repository

```bash
git clone YOUR_GITHUB_REPOSITORY_URL
```

### Step 3: Move Project Folder

Copy the project folder into:

```text
C:\xampp\htdocs\stock_list
```

### Step 4: Start XAMPP

Start the following services:

- Apache
- MySQL

### Step 5: Create Database

1. Open `http://localhost/phpmyadmin`
2. Create database named `stock_list_db`.
3. Import the `database.sql` file.

### Step 6: Configure Database

Check the database settings in `db.php` and update them if necessary.

### Step 7: Run Application

Open your browser and visit:

```text
http://localhost/stock_list/
```

## 📱 Device Compatibility

- Windows Desktop
- Laptop
- Android Mobile Browser

Mobile and laptop can access the local application when connected to the same Wi-Fi network and the laptop's XAMPP server is running.

## 🎯 Project Objective

The main objective of this project is to provide a simple and efficient way to manage product stock details, maintain inventory records, and monitor available quantities.

## 🔮 Future Enhancements

- User login and authentication.
- Export stock details to Excel and PDF.
- Stock history tracking.
- Advanced inventory reports.
- Automatic low-stock notifications.

## 👨‍💻 Developer

**Developed as a Stock List Management System project.**

## 📄 License

This project is available for learning and educational purposes.
