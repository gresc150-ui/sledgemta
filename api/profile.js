const mysql = require('mysql2/promise');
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

module.exports = async (req, res) => {
  try {
    const cookies = cookie.parse(req.headers.cookie || '');
    const token = cookies.ucp_token;
    if (!token) {
      return res.status(401).json({ error: 'Nincs bejelentkezve.' });
    }

    const payload = jwt.verify(token, process.env.JWT_SECRET);

    // Írd át a karaktertábla és oszlopok nevét a saját SQL sémádra
    const [characters] = await pool.execute(
      'SELECT id, name, money, bankmoney FROM characters WHERE account_id = ?',
      [payload.accountId]
    );

    return res.status(200).json({
      username: payload.username,
      characters
    });
  } catch (err) {
    return res.status(401).json({ error: 'Lejárt vagy érvénytelen munkamenet.' });
  }
};
