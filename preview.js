process.env.PREVIEW_MODE = '1';

const app = require('./app');

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Aperçu unifié prêt sur : http://localhost:${PORT}`);
});
