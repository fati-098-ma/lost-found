

---

# 🎓 Riphah Lost & Found Portal

A comprehensive web application for **Riphah International University** students to report lost and found items on campus, communicate with item owners, and facilitate the return of belongings. Built with PHP, MySQL, Bootstrap 5, and Apache.

---

## 📌 Features

- ✅ **User Authentication** – Register, login, logout (secure password hashing, CSRF protection)
- ✅ **Report Items** – Report lost or found items with category, subcategory, location, date, image upload
- ✅ **Browse & Search** – Filter items by type (lost/found), category, keyword
- ✅ **Item Details** – View full item details, status (open/claimed/returned), and conversation with the owner
- ✅ **Messaging System** – Private conversations between item reporters and interested users
- ✅ **Dashboard** – Overview of user’s reported items, stats (lost/found/returned), unread messages
- ✅ **Profile Management** – Update personal info, change password
- ✅ **Responsive Design** – Fully mobile-friendly using Bootstrap 5
- ✅ **URL Rewriting** – Clean URLs via Apache `.htaccess` (e.g., `/dashboard` instead of `index.php?url=dashboard`)

---

## 🛠️ Technology Stack

| Component       | Technology                         |
|-----------------|------------------------------------|
| Backend         | PHP 8.2 (PDO, password_hash)       |
| Database        | MySQL / MariaDB                   |
| Frontend        | HTML5, CSS3, Bootstrap 5, Font Awesome |
| Server          | Apache (with mod_rewrite)         |
| Environment     | XAMPP / WAMP / LAMP              |

---

## 📸 Screenshots


| Homepage | Dashboard | Item Details |
|---------|-----------|--------------|
| ![Home](image-2.png)| ![Dashboard](image.png) | ![Details](image-1.png) |
and much more to view....
---

## ⚙️ Installation & Setup

### 1. Clone the repository
```bash
git clone https://github.com/yourusername/lost-found-portal.git
cd lost-found-portal
```

### 2. Move to web server directory
Place the project folder inside your web server’s document root:
- **XAMPP:** `D:/xampp/htdocs/lost-found/`
- **WAMP:** `C:/wamp64/www/lost-found/`
- **LAMP:** `/var/www/html/lost-found/`

### 3. Configure Apache mod_rewrite (if not enabled)
- Open `httpd.conf` and ensure `LoadModule rewrite_module modules/mod_rewrite.so` is **uncommented**.
- Set `AllowOverride All` for your `htdocs` directory.

### 4. Create the database
- Open **phpMyAdmin**.
- Create a new database named **`lost-found`** (with hyphen).
- Import the SQL schema from [`database/lost_found_schema.sql`](database/lost_found_schema.sql) (provided below).

### 5. Configure database connection
Edit `includes/config.php`:
```php
$host = 'localhost';
$dbname = 'lost-found';
$username = 'root';
$password = '';   // change if you have a MySQL password
```

### 6. Create the uploads directory
Create the folder `uploads/` inside the project root and give it **write permissions**:
```
D:/xampp/htdocs/lost-found/uploads/
```

### 7. Start Apache & MySQL
- Ensure both services are running in XAMPP/WAMP.

### 8. Access the application
Open your browser and go to:
```
http://localhost/lost-found/
```

---

## 🔐 Default Login Credentials

| Username | Password   | Role    |
|----------|------------|---------|
| mohsin   | password123| student |

You can register new accounts or change passwords from the profile page.

---

## 📁 Project Structure

```
lost-found/
├── assets/            # CSS, JS, images
├── includes/          # Header, footer, config, functions
├── pages/             # Application pages
│   ├── auth/          # Login, register
│   └── ...           # Dashboard, browse, item_details, etc.
├── system/           # Logout, system utilities
├── uploads/          # User-uploaded images
├── index.php         # Front controller (routing)
├── .htaccess         # URL rewriting rules
└── README.md         # This file
```

---

## 🧪 Testing the Application

1. **Login** with the default credentials.
2. **Report an item** – choose lost/found, fill the form, upload an image.
3. **Browse items** – use search filters.
4. **Send a message** – open an item details page and click “Message Owner”.
5. **Check messages** – from the dropdown menu or the Messages page.
6. **Update status** – item owners can change status (open → claimed → returned).

---

## 🛡️ Security Features

- Password hashing with `password_hash()` / `password_verify()`
- CSRF protection on all forms
- Prepared statements (PDO) to prevent SQL injection
- `htmlspecialchars()` output escaping
- Session security (httponly, secure cookies, SameSite=Lax)
- File upload validation (type, size)

---

## 🤝 Contributing

Contributions are welcome! Please fork the repository and submit a pull request.

1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

## 📄 License

Distributed under the MIT License. See `LICENSE` for more information.

---

## 📧 Contact

Muntaha Fatima – [muntahafatima16081@gmail.com](mailto:muntahafatima16081@gmail.com)

Project Link: [https://github.com/yourusername/lost-found-portal](https://github.com/fati-098-ma/lost-found-portal)

---

## 🙏 Acknowledgements

- [Bootstrap](https://getbootstrap.com)
- [Font Awesome](https://fontawesome.com)
- [Riphah International University](https://riphah.edu.pk)

---

### 🗄️ Database Schema
use all the things needed in the project 

---
