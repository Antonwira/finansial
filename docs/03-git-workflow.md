# Panduan Git & Push ke GitHub

Prasyarat: **Git sudah terinstall** di PC utama (Windows: https://git-scm.com — Mac: `brew install git`).
Opsional: [GitHub CLI `gh`](https://cli.github.com) bila ingin buat repo dari terminal.

---

## 1. Inisialisasi repo lokal (dari root proyek, SEKALI SAJA)

```bash
# cd ke root folder proyek — CONTOH di Windows Command Prompt:
cd /d D:\develops\finansialku

git init
git branch -M main
```

> JANGAN jalankan `git init` di dalam `src/` — cukup di root agar seluruh proyek
> (docker/, docs/, src/, docker-compose.yml) menjadi satu repo.

## 2. Commit awal

```bash
git add .
git commit -m "Tahap 1-2: Infrastruktur Docker + Backend Laravel"
```

Cek file yang akan ikut vs yang dikecualikan:

```bash
git status            # daftar file bertahap
git ls-files          # file yang benar-benar akan di-push
# pastikan tidak ada: src/vendor/, .env, src/.env, storage/logs
```

## 3. Buat repo di GitHub

**Opsi A — lewat website** (paling mudah):
1. Buka github.com → **New repository**.
2. Nama repo, misal `finansialku`. **Jangan** centang "Add a README / .gitignore / license".
3. Salin URL remote yang ditampilkan.

**Opsi B — lewat GitHub CLI:**

```bash
gh auth login
gh repo create finansialku --public --source=. --push
```

## 4. Hubungkan & push

```bash
# ganti <USERNAME> dan <NAMA_REPO> sesuai akun Anda
git remote add origin https://github.com/<USERNAME>/<NAMA_REPO>.git
git push -u origin main
```

Jika diminta kredensial: gunakan **Personal Access Token (PAT)** sebagai password
(langkah: GitHub → Settings → Developer settings → Personal access tokens → Generate new token,
centang scope `repo`). Git akan menyimpannya di credential manager platform Anda.

## 5. Alur commit berikutnya (setiap ada perubahan)

```bash
git add .
git commit -m "pesan perubahan yang jelas"
git push
```

---

## File yang aman di-commit vs dikecualikan

| Ikut di-commit | Dikecualikan (.gitignore) |
|----------------|---------------------------|
| docker-compose.yml, Dockerfile, nginx.conf | `.env`, `src/.env` (berisi password) |
| src/ seluruh kode aplikasi | `src/vendor/`, `src/node_modules/` |
| docs/ (skema DB, checklist, dll) | `storage/logs/*`, cache, `*.key` |
| `.env.example`, `.env.example` | file OS, .idea/, .vscode/ |

**Verifikasi terakhir sebelum push:**

```bash
git ls-files | grep -iE "(^|/)\.env$|vendor/"   # seharusnya TIDAK ada hasil
```

## Catatan penting
- Repo Git **tidak diperlukan** untuk menjalankan aplikasi di VM (Docker cukup membaca folder).
  Git dibutuhkan hanya untuk **version control & push ke GitHub** (sesuai butir 4 requirement).
- Di VM Ubuntu, bila ingin `git clone` langsung dari GitHub, install `git` di VM
  (`sudo apt install -y git`) lalu clone. Selebihnya lihat **Tahap 4 (Deployment)**.