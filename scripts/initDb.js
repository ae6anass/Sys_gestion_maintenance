require('dotenv').config();
const fs = require('fs');
const path = require('path');
const mysql = require('mysql2/promise');

async function initDb() {
  const dbName = process.env.DB_NAME || 'gestion_maintenance';
  const connection = await mysql.createConnection({
    host: process.env.DB_HOST || '127.0.0.1',
    port: Number(process.env.DB_PORT) || 3306,
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || '',
    multipleStatements: true
  });

  try {
    const schemaPath = path.join(__dirname, '..', 'database', 'schema.sql');
    const seedPath = path.join(__dirname, '..', 'database', 'seed.sql');

    let schemaSql = fs.readFileSync(schemaPath, 'utf8');
    let seedSql = fs.readFileSync(seedPath, 'utf8');

    // Permettre l'utilisation d'un nom de base personnalisé via .env
    schemaSql = schemaSql.replace(/gestion_maintenance/g, dbName);
    seedSql = seedSql.replace(/gestion_maintenance/g, dbName);

    console.log(`Initialisation du schéma sur la base "${dbName}"...`);
    await connection.query(schemaSql);

    console.log('Insertion des données de démonstration...');
    await connection.query(seedSql);

    console.log('Base de données initialisée avec succès.');
  } finally {
    await connection.end();
  }
}

initDb().catch((err) => {
  console.error("Erreur lors de l'initialisation de la base de données :", err);
  process.exit(1);
});
