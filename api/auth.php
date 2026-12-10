import mysql from 'mysql2/promise';
import crypto from 'crypto';

function getPool() {
  return mysql.createPool({
    host: process.env.DBHOST,
    port: Number(process.env.DBPORT || 4000),
    user: process.env.DBUSERNAME,
    password: process.env.DBPASSWORD,
    database: process.env.DBDATABASE,
    ssl: {
      minVersion: 'TLSv1.2',
      rejectUnauthorized: true
    },
    waitForConnections: true,
    connectionLimit: 5
  });
}

function hashPassword(password) {
  const salt = crypto.randomBytes(16).toString('hex');
  const derived = crypto.scryptSync(password, salt, 64).toString('hex');
  return `${salt}:${derived}`;
}

function verifyPassword(password, stored) {
  if (!stored || !stored.includes(':')) return false;
  const [salt, key] = stored.split(':');
  const keyBuf = Buffer.from(key, 'hex');
  const derivedBuf = crypto.scryptSync(password, salt, 64);
  if (keyBuf.length !== derivedBuf.length) return false;
  return crypto.timingSafeEqual(keyBuf, derivedBuf);
}

export default async function handler(req, res) {
  res.setHeader('Content-Type', 'application/json; charset=utf-8');
  const action = req.query.action || '';

  let body = req.body;
  if (typeof body === 'string') {
    try {
      body = JSON.parse(body);
    } catch {
      body = {};
    }
  }
  body = body || {};

  if (action === 'session') {
    return res.status(200).json({ status: 'guest', message: 'Belum login', data: null });
  }

  if (action === 'register') {
    const nama = String(body.nama_lengkap || '').trim();
    const telepon = String(body.nomor_telepon || '').trim();
    const email = String(body.email || '').trim();
    const pass = String(body.password || '');
    const konfirmasi = String(body.konfirmasi_password || '');

    if (!nama || !telepon || !email || !pass) {
      return res.status(200).json({ status: 'error', message: 'Semua kolom wajib diisi.' });
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return res.status(200).json({ status: 'error', message: 'Format alamat email tidak valid.' });
    }
    if (pass.length < 8 || !/[A-Z]/.test(pass) || !/[a-z]/.test(pass) || !/[0-9]/.test(pass)) {
      return res.status(200).json({
        status: 'error',
        message: 'Kata sandi minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.'
      });
    }
    if (pass !== konfirmasi) {
      return res.status(200).json({ status: 'error', message: 'Konfirmasi kata sandi tidak cocok.' });
    }

    try {
      const pool = getPool();
      const [existing] = await pool.execute('SELECT id FROM users WHERE email = ?', [email]);
      if (existing.length > 0) {
        return res.status(200).json({ status: 'error', message: 'Alamat email sudah terdaftar. Silakan masuk.' });
      }

      const hashed = hashPassword(pass);
      await pool.execute(
        'INSERT INTO users (nama_lengkap, nomor_telepon, email, password) VALUES (?, ?, ?, ?)',
        [nama, telepon, email, hashed]
      );

      return res.status(200).json({
        status: 'success',
        message: 'Akun Anda berhasil dibuat. Silakan masuk untuk mulai membuat pengaduan dan memantau laporan Anda.'
      });
    } catch (err) {
      return res.status(500).json({ status: 'error', message: 'Gagal menyimpan akun ke database.' });
    }
  }

  if (action === 'login') {
    const email = String(body.email || '').trim();
    const pass = String(body.password || '');

    if (!email || !pass) {
      return res.status(200).json({ status: 'error', message: 'Email dan kata sandi wajib diisi.' });
    }

    try {
      const pool = getPool();
      const [rows] = await pool.execute('SELECT * FROM users WHERE email = ?', [email]);
      const user = rows[0];

      if (!user || !verifyPassword(pass, user.password)) {
        return res.status(200).json({ status: 'error', message: 'Alamat email atau kata sandi salah.' });
      }

      delete user.password;
      return res.status(200).json({
        status: 'success',
        message: 'Selamat datang! Anda berhasil masuk. Silakan lanjutkan untuk membuat pengaduan dan memantau laporan Anda.',
        data: user
      });
    } catch (err) {
      return res.status(500).json({ status: 'error', message: 'Gagal memproses login ke database.' });
    }
  }

  if (action === 'update_profile') {
    const nama = String(body.nama_lengkap || '').trim();
    const telepon = String(body.nomor_telepon || '').trim();
    const alamat = String(body.alamat || '').trim();
    const email = String(body.email || '').trim();

    if (!nama || !telepon) {
      return res.status(200).json({ status: 'error', message: 'Nama lengkap dan nomor telepon wajib diisi.' });
    }

    try {
      const pool = getPool();
      if (email) {
        await pool.execute(
          'UPDATE users SET nama_lengkap = ?, nomor_telepon = ?, alamat = ? WHERE email = ?',
          [nama, telepon, alamat, email]
        );
      }
      return res.status(200).json({
        status: 'success',
        message: 'Profil berhasil diperbarui.',
        data: { nama_lengkap: nama, nomor_telepon: telepon, alamat, email }
      });
    } catch (err) {
      return res.status(500).json({ status: 'error', message: 'Gagal memperbarui profil.' });
    }
  }

  if (action === 'logout') {
    return res.status(200).json({ status: 'success', message: 'Berhasil keluar dari akun.' });
  }

  return res.status(200).json({ status: 'error', message: 'Aksi auth tidak dikenali.' });
}