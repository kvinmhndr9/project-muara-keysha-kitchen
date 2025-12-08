# PANDUAN PUSH KE GITHUB

## Info Repositori
- **GitHub Username:** magicvinz
- **Repository URL:** https://github.com/magicvinz/project-muara
- **Email:** mahendrakevin869@gmail.com
- **Local Path:** C:\xampp\htdocs\pbo

---

## LANGKAH-LANGKAH PUSH

### 1. Install Git (jika belum)
Download dari: https://git-scm.com/download/win
- Pilih "64-bit Git for Windows Setup"
- Install dengan default settings
- Restart PowerShell/CMD setelah install

### 2. Setup Git Config
```powershell
git config --global user.name "magicvinz"
git config --global user.email "mahendrakevin869@gmail.com"
```

### 3. Navigate ke Folder Project
```powershell
cd C:\xampp\htdocs\pbo
```

### 4. Inisialisasi Git Repository
```powershell
git init
git remote add origin https://github.com/magicvinz/project-muara.git
```

### 5. Add Semua Files
```powershell
git add .
```

### 6. Commit dengan Pesan
```powershell
git commit -m "Initial commit - Keysha Kitchen aplikasi dengan fitur:
- Customer dashboard dengan profil dan alamat lengkap
- Form alamat tersimpan ke database (t_user)
- Metode pembayaran (COD dan Dana) terhubung dengan database
- Admin panel untuk manage metode pembayaran
- Payment status tracking
- Order management system"
```

### 7. Push ke GitHub
```powershell
git branch -M main
git push -u origin https://github.com/magicvinz/project-muara.git main
```

Jika diminta authentication:
- Username: magicvinz
- Password: Gunakan Personal Access Token (buat di GitHub Settings)

---

## JIKA REPOSITORY SUDAH ADA

Jika repository sudah dibuat di GitHub dengan beberapa files:

```powershell
git clone https://github.com/magicvinz/project-muara.git
# Copy files dari C:\xampp\htdocs\pbo ke folder hasil clone
# Lalu:
git add .
git commit -m "Update project files"
git push
```

---

## TIPS GIT

**Check status:**
```powershell
git status
```

**Lihat log:**
```powershell
git log --oneline
```

**Pull dari remote:**
```powershell
git pull origin main
```

---

## JIKA MASIH ERROR

1. **Check Git installed:** `git --version`
2. **Check git config:** `git config --global --list`
3. **Test connection:** `git ls-remote https://github.com/magicvinz/project-muara.git`

---

## STRUKTUR PROJECT YANG AKAN DI-PUSH

```
project-muara/
├── admin/
│   ├── manage-payment-methods.php (NEW - Admin manage metode pembayaran)
│   ├── dashboard.php
│   ├── orders.php
│   └── ... (other admin files)
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   ├── config.php
│   └── database.php
├── includes/
│   ├── auth.php (UPDATED - Tambah address fields)
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/
│   │   ├── style.css (UPDATED - Tambah spacing dan form styling)
│   │   └── admin.css
│   ├── js/
│   └── images/
├── customer-dashboard.php (COMPLETELY REWRITTEN - Sidebar + Tab + Alamat)
├── order.php (UPDATED - Dynamic payment methods dari database)
├── index.php
├── products.php
├── about.php
└── ... (other public files)
```

---

## CATATAN PENTING

✅ **Features yang sudah implemented:**
1. Customer dashboard dengan sidebar navigation
2. Tab-based interface (Profil, Riwayat Pembelian, Keamanan)
3. Address management dengan 5 fields (Alamat, Kota, Kecamatan, Provinsi, Kode Pos)
4. Payment methods management di admin panel
5. Dynamic payment methods di customer order
6. Proper styling dan responsive design
7. Form validation dan error handling

✅ **Database tables:**
- t_user (dengan Alamat, Kota, Kecamatan, Provinsi, Kode_Pos)
- t_metode_pembayaran (NEW - untuk manage payment methods)
- Existing: t_pembelian, t_pembayaran, t_produk, t_ulasan, dll

---

Selamat push! 🚀
