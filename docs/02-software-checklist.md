# Ceklist Software yang Harus Diinstal

Menyusul arsitektur: **PC Host (Windows/Mac) → VirtualBox → Ubuntu Server 24.04 LTS → Docker (app + MySQL)**.
Semua dependensi runtime PHP/MySQL/Composer berada DI DALAM container, sehingga **tidak perlu
menginstall PHP, Composer, MySQL, atau Node.js** di mesin mana pun.

---

## A. PC Utama (Host: Windows / Mac) — WAJIB

| Software | Guna | Link / Cara Install |
|----------|------|---------------------|
| **Oracle VirtualBox** | Membuat & menjalankan VM Ubuntu | https://www.virtualbox.org (Windows: installer .exe; Mac: .dmg) |
| **Ubuntu Server 24.04.5 LTS ISO** | Image instalasi untuk VM | https://releases.ubuntu.com/noble/ (file `ubuntu-24.04.x-live-server-amd64.iso`) |
| **Git** | Push/clone repository ke GitHub | Windows: https://git-scm.com/downloads — Mac: `brew install git` |
| **VS Code (rekomendasi)** | Edit kode proyek di host | https://code.visualstudio.com (opsional, editor apa pun bisa) |
| **SSH Client** | Remote ke VM dari terminal | Windows 10/11: sudah built-in (`ssh`) — Mac: sudah built-in |

## B. Di dalam VM Ubuntu 24.04 — WAJIB

| Software | Guna | Perintah install |
|----------|------|------------------|
| **curl** | Unduh repo Docker, tes endpoint | `sudo apt update && sudo apt install -y curl` |
| **git** | Clone repo dari GitHub ke VM | `sudo apt install -y git` |
| **Docker Engine** | Menjalankan container app + db | Lewat repo resmi Docker (lihat Tahap 4) rangkaian `apt install docker-ce docker-ce-cli containerd.io` |
| **Docker Compose plugin (v2)** | File `docker-compose.yml` (sintaks compose v2) | `apt install docker-compose-plugin` — paket `docker-compose` v1 TIDAK dibutuhkan |

> ⚠️ Pakai **Docker Compose Versi 2** (`docker compose ...`). Jangan install `docker-compose` (Python v1) terpisah.

## C. Opsional / Sangat Dianjurkan

| Software | Guna | Keterangan |
|----------|------|------------|
| **Guest Additions VirtualBox** | Resolusi layar VM, shared folder, jaringan lebih lancar | Menu VirtualBox: Devices → Insert Guest Additions CD |
| **Jaringan Bridged adapter** | VM punya IP sendiri di LAN → diakses langsung dari PC lain | Setting VM → Network → Bridged Adapter (lihat Tahap 4) |
| **UUCP / firewall setup** | Buka port 8080 (docker) & 22 (ssh) bila memakai UFW | `sudo apt install -y ufw` lalu izinkan port (dibahas di Tahap 4) |
| **nano / vim** | Edit file `.env` di dalam VM | `sudo apt install -y nano` |
| **GitHub CLI (`gh`)** | Login GitHub & buat repo dari terminal | `sudo apt install -y gh` — atau buat repo lewat web saja |
| **DBeaver / MySQL Workbench** | Akses db MySQL untuk debugging (via `127.0.0.1:3306` di VM, sebaiknya lewat SSH tunnel) | https://dbeaver.io — **opsional**, dashboard sudah cukup |
| **PuTTY / WinSCP** (Windows) | SSH & transfer file alternatif | https://www.chiark.greenend.org.uk/~sgtatham/putty/ — opsional |

## D. Yang TIDAK Perlu Diinstall (biar jelas)

| Software | Kenapa tidak perlu |
|----------|---------------------|
| PHP / Composer | Ada di dalam image Docker (`composer:2`, `php:8.3-fpm`) saat `--build` |
| MySQL Server di host/VM | Berjalan sebagai container `db` dengan named volume persisten |
| Node.js / npm | Frontend memakai Blade + CSS statis, tanpa build-step |
| Apache/Nginx di host/VM | Nginx berjalan sebagai container `web` |
| Docker Desktop di PC Host | Deployment di VM; PC host hanya untuk **git & editor** (mengurangi beban RAM PC) |

---

## Ringkasan Instalasi Minimum (hanya 2 mesin)

**PC Host:** VirtualBox + Git (+ VS Code opsional).
**VM Ubuntu:** curl, git, Docker Engine + Compose v2 (dari repo resmi Docker).

Setelah checklist terpenuhi, lanjut ke **Tahap 4** untuk langkah perintah terminal pertama
(install Docker, clone repo, `docker compose up -d --build`, buat repo GitHub, cek IP VM).