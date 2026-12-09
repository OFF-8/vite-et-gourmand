#!/usr/bin/env node
/**
 * Accès MongoDB sans extension PHP (Alwaysdata Free).
 * Usage : node bin/mongo-cli.js <commande> [json...]
 */
const fs = require('fs');
const path = require('path');
const { MongoClient } = require('mongodb');

function loadEnv() {
  const envPath = path.join(__dirname, '..', '.env');
  const out = {};
  if (!fs.existsSync(envPath)) {
    return out;
  }
  for (const line of fs.readFileSync(envPath, 'utf8').split(/\r?\n/)) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#') || !trimmed.includes('=')) {
      continue;
    }
    const i = trimmed.indexOf('=');
    out[trimmed.slice(0, i).trim()] = trimmed.slice(i + 1).trim();
  }
  return out;
}

async function main() {
  const action = process.argv[2];
  const env = loadEnv();
  const uri = env.MONGODB_URI || process.env.MONGODB_URI || '';
  if (!uri) {
    console.error(JSON.stringify({ error: 'MONGODB_URI manquante' }));
    process.exit(1);
  }

  const client = new MongoClient(uri);
  await client.connect();
  const col = client.db('vite_et_gourmand').collection('commandes');

  try {
    if (action === 'upsert') {
      const doc = JSON.parse(process.argv[3] || '{}');
      await col.updateOne(
        { numeroCommande: doc.numeroCommande },
        { $set: doc },
        { upsert: true }
      );
      console.log(JSON.stringify({ ok: true }));
    } else if (action === 'aggregate') {
      const pipeline = JSON.parse(process.argv[3] || '[]');
      const rows = await col.aggregate(pipeline).toArray();
      console.log(JSON.stringify(rows));
    } else if (action === 'distinct-menus') {
      const ids = await col.distinct('menuId');
      const menus = [];
      for (const mid of ids) {
        const ex = await col.findOne({ menuId: Number(mid) });
        menus.push({
          id: Number(mid),
          titre: (ex && ex.titreMenu) || ('Menu #' + mid),
        });
      }
      console.log(JSON.stringify(menus));
    } else {
      console.error(JSON.stringify({ error: 'action inconnue' }));
      process.exit(1);
    }
  } finally {
    await client.close();
  }
}

main().catch((err) => {
  console.error(JSON.stringify({ error: String(err.message || err) }));
  process.exit(1);
});
