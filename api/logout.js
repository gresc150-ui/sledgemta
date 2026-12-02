const cookie = require('cookie');

module.exports = async (req, res) => {
  res.setHeader(
    'Set-Cookie',
    cookie.serialize('ucp_token', '', {
      httpOnly: true,
      secure: process.env.NODE_ENV === 'production',
      sameSite: 'lax',
      path: '/',
      maxAge: 0
    })
  );
  return res.status(200).json({ ok: true });
};
