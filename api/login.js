const mysql = require('mysql2/promise');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const cookie = require('cookie');

const pool = mysql.createPool({
  host: process.env.DB_HOST,
  port: Number(process.env.DB_PORT || 3306),
  user: process.env.DB_USER,
  password: process.env.DB_PASSWORD,
  database: process.env.DB_NAME,
  waitForConnections: true,
  connectionLimit: 5,
  connectTimeout: 10000
});

// Állítsd be a gamemode jelszótárolásához (bcrypt | sha256 | md5)
const HASH_TYPE = 'bcrypt';

function verifyPassword(plainPassword, storedHash) {
  const input = String(plainPassword);
  const stored = String(storedHash || '');

  if (HASH_TYPE === 'bcrypt') {
    return bcrypt.compareSync(input, stored);
  }
  if (HASH_TYPE === 'sha256') {
    const digest = crypto.createHash('sha256').update(input).digest('hex');
    return digest === stored.toLowerCase();
  }
  if (HASH_TYPE === 'md5') {
    const digest = crypto.createHash('md5').update(input).digest('hex');
    return digest === stored.toLowerCase();
  }
  return false;
}

module.exports = async (req, res) => {
  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'Method not allowed' });
  }

  try {
    const { username, password } = req.body || {};
    if (!username || !password) {
      return res.status(400).json({ error: 'Add meg a felhasználónevet és a jelszót.' });
    }

    // Írd át a tábla- és oszlopneveket a saját s7553_sledge sémádra
    const [rows] = await pool.execute(
      'SELECT id, username, password FROM accounts WHERE username = ? LIMIT 1',
      [String(username).trim()]
    );

    if (!rows.length || !verifyPassword(password, rows[0].password)) {
      return res.status(401).json({ error: 'Hibás felhasználónév vagy jelszó.' });
    }

    const user = rows[0];
    const token = jwt.sign(
      { accountId: user.id, username: user.username },
      process.env.JWT_SECRET,
      { expiresIn: '2d' }
    );

    res.setHeader(
      'Set-Cookie',
      cookie.serialize('ucp_token', token, {
        httpOnly: true,
        secure: process.env.NODE_ENV === 'production',
        sameSite: 'lax',
        path: '/',
        maxAge: 60 * 60 * 48
      })
    );

    return res.status(200).json({ ok: true, username: user.username });
  } catch (err) {
    console.error('Login error:', err);
    return res.status(500).json({ error: 'Adatbázis vagy szerverhiba belépéskor.' });
  }
};
