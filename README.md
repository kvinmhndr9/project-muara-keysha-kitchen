# Keysha Kitchen - Project Muara

Aplikasi e-commerce toko bahan makanan online dengan fitur dashboard customer yang lengkap, manajemen metode pembayaran, dan order tracking.

## 🎯 Fitur Utama

### Customer Features
- ✅ **Dashboard Customer** - Sidebar navigation dengan tab-based interface
- ✅ **Profil Management** - Edit nama, email, nomor telepon
- ✅ **Address Management** - Simpan alamat lengkap (Alamat, Kota, Kecamatan, Provinsi, Kode Pos)
- ✅ **Riwayat Pembelian** - Lihat dan track order status
- ✅ **Review & Rating** - Beri rating dan ulasan untuk produk
- ✅ **Password Change** - Ubah password dengan aman
- ✅ **Order Management** - Pilih produk, metode pembayaran, dan checkout

### Admin Features
- ✅ **Dashboard Analytics** - Lihat ringkasan penjualan dan customer
- ✅ **Manage Products** - CRUD produk dengan upload gambar
- ✅ **Manage Users** - Lihat dan edit profil customer
- ✅ **Manage Payment Methods** - Tambah/edit/hapus metode pembayaran
- ✅ **Payment Status Tracking** - Update status pembayaran
- ✅ **Order Management** - Lihat detail order dan status
- ✅ **Sales Reports** - Laporan penjualan dan revenue
- ✅ **Reviews Management** - Kelola review dan rating

## 🗄️ Database Schema

### Key Tables
```sql
t_user
├── Alamat (VARCHAR 255)
├── Kota (VARCHAR 100)
├── Kecamatan (VARCHAR 100)
├── Provinsi (VARCHAR 100)
└── Kode_Pos (VARCHAR 10)

t_metode_pembayaran (NEW)
├── ID_Metode
├── Nama_Metode
├── Deskripsi
└── Status_Aktif

t_pembelian
├── ID_Pembelian
├── ID_User
├── ID_Produk
├── Jumlah_Beli
├── Total_Harga
└── Status_Order

t_pembayaran
├── ID_Pembayaran
├── ID_Pembelian
├── Metode_Bayar (FK ke t_metode_pembayaran)
├── Status
└── Tanggal_Bayar
```

## 🚀 Setup & Installation

### Requirements
- PHP 7.4+
- MySQL 5.7+
- XAMPP atau Server lokal

### Steps

1. **Clone Repository**
```bash
git clone https://github.com/magicvinz/project-muara.git
cd project-muara
```

2. **Setup Database**
```sql
CREATE DATABASE project;
-- Import dari database dump atau jalankan:
-- php C:\xampp\htdocs\pbo\setup-payment-methods.php
```

3. **Configure Database**
Edit `config/database.php`:
```php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'project';
```

4. **Access Aplikasi**
- **Customer:** http://localhost/pbo/
- **Admin:** http://localhost/pbo/admin/
- **Login:** Email-based untuk customer, hardcoded untuk admin

## 📝 Default Credentials

### Admin
- Username: `admin`
- Password: `admin123`

### Test Customer
- Email: `test@example.com`
- Password: `test123456`

### Default Payment Methods
- COD (Bayar di Tempat)
- Dana (E-Wallet)

## 📂 Project Structure

```
project-muara/
├── admin/                      # Admin panel
│   ├── manage-payment-methods.php    (NEW)
│   ├── dashboard.php
│   ├── orders.php
│   ├── products.php
│   ├── users.php
│   └── includes/
│       ├── admin-header.php
│       └── sidebar.php
├── auth/                       # Authentication
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/                     # Configuration
│   ├── config.php
│   └── database.php
├── includes/                   # Shared includes
│   ├── auth.php                (UPDATED - Address fields)
│   ├── header.php
│   ├── footer.php
│   └── messages.php
├── assets/                     # Static files
│   ├── css/
│   │   ├── style.css           (UPDATED)
│   │   └── admin.css
│   ├── js/
│   │   └── script.js
│   ├── images/
│   └── uploads/
├── customer-dashboard.php      (COMPLETELY REWRITTEN)
├── order.php                   (UPDATED - Dynamic payment methods)
├── order-success.php
├── products.php
├── product-detail.php
├── about.php
├── index.php
└── README.md (this file)
```

## 🔄 Recent Updates

### v1.1 - Address & Payment Management
- ✅ Tambah 5 fields alamat ke t_user (Alamat, Kota, Kecamatan, Provinsi, Kode_Pos)
- ✅ Redesign customer dashboard dengan sidebar & tabs
- ✅ Create t_metode_pembayaran table untuk manage payment methods
- ✅ Admin panel untuk manage metode pembayaran
- ✅ Dynamic payment methods di customer order
- ✅ Improved UI/UX dengan proper spacing dan styling

## 🔐 Security Features

- ✅ Password hashing dengan bcrypt
- ✅ Session-based authentication
- ✅ Input validation dan sanitization
- ✅ SQL injection prevention (prepared statements)
- ✅ CSRF protection
- ✅ Role-based access control (customer/admin)

## 🎨 UI/UX Improvements

- ✅ Responsive design (mobile, tablet, desktop)
- ✅ Modern dashboard dengan sidebar navigation
- ✅ Tab-based interface untuk multiple sections
- ✅ Consistent color scheme (green #2E8B57)
- ✅ Font: Poppins
- ✅ Icons: Font Awesome 6.0
- ✅ Form validation dengan user-friendly messages

## 🐛 Known Issues / TODO

- [ ] Email verification untuk register
- [ ] Forgot password functionality
- [ ] Payment gateway integration (real Stripe/Dana API)
- [ ] Notification system
- [ ] Search & filter untuk products
- [ ] Wishlist functionality
- [ ] Shipping calculator
- [ ] Invoice PDF generator

## 📞 Support

Untuk pertanyaan atau issues, silakan buat issue di GitHub atau hubungi:
- Email: mahendrakevin869@gmail.com
- GitHub: https://github.com/magicvinz

## 📄 License

Private Project - Keysha Kitchen (2025)

---

**Last Updated:** December 8, 2025
**Version:** 1.1
**Author:** Mahendra Kevin / magicvinz
