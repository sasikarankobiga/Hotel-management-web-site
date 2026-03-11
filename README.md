# 🏨 Hotel Management System

A complete hotel booking and management web application built using:

- HTML
- CSS
- Bootstrap
- JavaScript
- PHP
- MySQL

## ✨ Features

### 👤 User
- Register & Login
- View available rooms
- Book rooms
- View booking history
- Send feedback & ratings
- Edit profile

### 🛠 Admin
- Dashboard overview
- Add / delete rooms
- View all bookings
- Manage users
- Read & reply to feedback
- View contact messages

## ⚙ Setup Instructions

1. Create MySQL database: `hotel`
2. Import tables (users, rooms, bookings, feedbacks, contacts)
3. Update database credentials in:
   `includes/db.php`
4. Run project in browser:
   `http://localhost/hotel-management`

## 🔐 Admin Login

Create an admin manually in database:
```sql
UPDATE users SET role='admin' WHERE email='admin@example.com';