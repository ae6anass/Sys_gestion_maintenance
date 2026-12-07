const db = require('../config/db');

function parseDurationMinutes(raw) {
  if (raw === null || raw === undefined) return null;
  const str = String(raw).trim().toLowerCase();
  if (!str) return null;

  // Format "2h30" ou "2h 30" ou "2h"
  const hmMatch = str.match(/^(\d+(?:[.,]\d+)?)\s*h\s*(\d+)?/);
  if (hmMatch) {
    const hours = parseFloat(hmMatch[1].replace(',', '.'));
    const mins = hmMatch[2] ? parseInt(hmMatch[2], 10) : 0;
    return Math.round(hours * 60 + mins);
  }

  // Format "45 min" ou "45m" ou "90"
  const minMatch = str.match(/(\d+(?:[.,]\d+)?)/);
  if (minMatch) {
    return Math.round(parseFloat(minMatch[1].replace(',', '.')));
  }

  return null;
}

function formatMinutes(totalMinutes) {
  if (totalMinutes === null || Number.isNaN(totalMinutes)) return '—';
  const mins = Math.round(totalMinutes);
  if (mins < 60) return `${mins} min`;
  const h = Math.floor(mins / 60);
  const m = mins % 60;
  return m > 0 ? `${h}h ${String(m).padStart(2, '0')}m` : `${h}h`;
}

class DashboardStats {
  static async getDashboardData() {
    const [[eqKpi]] = await db.query(`
      SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN etat = 'fonctionnel' THEN 1 ELSE 0 END) AS fonctionnels,
        SUM(CASE WHEN etat = 'en maintenance' THEN 1 ELSE 0 END) AS en_maintenance,
        SUM(CASE WHEN etat = 'hors service' THEN 1 ELSE 0 END) AS hors_service
      FROM equipements
    `);

    const [[panneKpi]] = await db.query(`
      SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN statut IN ('signalée', 'en cours', 'en réparation') THEN 1 ELSE 0 END) AS ouvertes,
        SUM(CASE WHEN statut = 'signalée' THEN 1 ELSE 0 END) AS signalees,
        SUM(CASE WHEN priorite = 'urgente' AND statut IN ('signalée', 'en cours', 'en réparation') THEN 1 ELSE 0 END) AS urgentes_ouvertes,
        SUM(CASE WHEN statut IN ('en cours', 'en réparation') THEN 1 ELSE 0 END) AS interventions_actives,
        SUM(CASE WHEN statut = 'réparée' THEN 1 ELSE 0 END) AS reparees,
        SUM(CASE WHEN statut = 'non réparable' THEN 1 ELSE 0 END) AS non_reparables
      FROM pannes
    `);

    const totalPannes = Number(panneKpi.total || 0);
    const reparees = Number(panneKpi.reparees || 0);
    const tauxResolution = totalPannes > 0 ? Math.round((reparees / totalPannes) * 100) : 0;

    // Données Chart.js : Pannes par statut
    const [statusRows] = await db.query(
      'SELECT statut, COUNT(*) AS total FROM pannes GROUP BY statut'
    );
    const allStatuses = ['signalée', 'en cours', 'en réparation', 'réparée', 'non réparable'];
    const statusMap = new Map(statusRows.map((r) => [r.statut, Number(r.total)]));
    const byStatus = allStatuses.map((s) => ({ label: s, count: statusMap.get(s) || 0 }));

    // Données Chart.js : Pannes par priorité
    const [priorityRows] = await db.query(
      'SELECT priorite, COUNT(*) AS total FROM pannes GROUP BY priorite'
    );
    const allPriorities = ['urgente', 'moyenne', 'faible'];
    const priorityMap = new Map(priorityRows.map((r) => [r.priorite, Number(r.total)]));
    const byPriority = allPriorities.map((p) => ({ label: p, count: priorityMap.get(p) || 0 }));

    // Données Chart.js : Tendance mensuelle (6 derniers mois)
    const [monthlyRows] = await db.query(`
      SELECT DATE_FORMAT(date_signalement, '%Y-%m') AS ym, COUNT(*) AS total
      FROM pannes
      WHERE date_signalement >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
      GROUP BY ym
      ORDER BY ym ASC
    `);
    const monthlyMap = new Map(monthlyRows.map((r) => [r.ym, Number(r.total)]));
    const monthlyTrend = [];
    const now = new Date();
    for (let offset = 5; offset >= 0; offset -= 1) {
      const d = new Date(now.getFullYear(), now.getMonth() - offset, 1);
      const ym = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
      const label = d.toLocaleDateString('fr-FR', { month: 'short', year: '2-digit' });
      monthlyTrend.push({ label, count: monthlyMap.get(ym) || 0 });
    }

    // Top équipements problématiques
    const [topEquipements] = await db.query(`
      SELECT e.id, e.numero_equipement, e.nom, e.type, e.etat, COUNT(p.id) AS total_pannes
      FROM equipements e
      JOIN pannes p ON p.equipement_id = e.id
      GROUP BY e.id
      ORDER BY total_pannes DESC, e.nom ASC
      LIMIT 5
    `);

    // Pannes urgentes et/ou non assignées à traiter rapidement
    const [urgentUnassigned] = await db.query(`
      SELECT p.*, e.nom AS equipement_nom, e.numero_equipement,
             u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.service AS demandeur_service,
             i.id AS intervention_id, t.nom AS tech_nom, t.prenom AS tech_prenom
      FROM pannes p
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN users u ON p.user_id = u.id
      LEFT JOIN interventions i ON i.id = (
        SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
      )
      LEFT JOIN users t ON i.technicien_id = t.id
      WHERE p.statut = 'signalée' OR (p.priorite = 'urgente' AND p.statut IN ('en cours', 'en réparation'))
      ORDER BY FIELD(p.statut, 'signalée', 'en cours', 'en réparation'),
               FIELD(p.priorite, 'urgente', 'moyenne', 'faible'),
               p.date_signalement ASC
      LIMIT 8
    `);

    // Activité récente (dernières interventions)
    const [recentInterventions] = await db.query(`
      SELECT i.id, i.date_intervention, i.duree_reparation, i.description_reparation,
             p.id AS panne_id, p.statut, p.priorite,
             e.id AS equipement_id, e.nom AS equipement_nom, e.numero_equipement,
             t.nom AS tech_nom, t.prenom AS tech_prenom
      FROM interventions i
      JOIN pannes p ON i.panne_id = p.id
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN users t ON i.technicien_id = t.id
      ORDER BY i.date_intervention DESC, i.id DESC
      LIMIT 6
    `);

    return {
      kpis: {
        equipements: {
          total: Number(eqKpi.total || 0),
          fonctionnels: Number(eqKpi.fonctionnels || 0),
          en_maintenance: Number(eqKpi.en_maintenance || 0),
          hors_service: Number(eqKpi.hors_service || 0)
        },
        pannes: {
          total: totalPannes,
          ouvertes: Number(panneKpi.ouvertes || 0),
          signalees: Number(panneKpi.signalees || 0),
          urgentes_ouvertes: Number(panneKpi.urgentes_ouvertes || 0),
          interventions_actives: Number(panneKpi.interventions_actives || 0),
          reparees,
          non_reparables: Number(panneKpi.non_reparables || 0),
          taux_resolution: tauxResolution
        }
      },
      charts: {
        byStatus,
        byPriority,
        monthlyTrend,
        topEquipements
      },
      urgentUnassigned,
      recentInterventions
    };
  }

  static async getHistorique({ date_from = '', date_to = '', equipement_id = '', technicien_id = '', statut = '' } = {}) {
    let sql = `
      SELECT i.id AS intervention_id, i.date_intervention, i.description_reparation,
             i.duree_reparation, i.pieces_remplacees,
             p.id AS panne_id, p.description AS panne_description, p.date_signalement,
             p.priorite, p.statut,
             e.id AS equipement_id, e.numero_equipement, e.nom AS equipement_nom, e.type AS equipement_type,
             t.id AS technicien_id, t.nom AS tech_nom, t.prenom AS tech_prenom,
             u.nom AS demandeur_nom, u.prenom AS demandeur_prenom
      FROM pannes p
      LEFT JOIN interventions i ON i.id = (
        SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
      )
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN users t ON i.technicien_id = t.id
      LEFT JOIN users u ON p.user_id = u.id
      WHERE p.statut IN ('réparée', 'non réparable')
    `;
    const params = [];

    if (statut && (statut === 'réparée' || statut === 'non réparable')) {
      sql += ' AND p.statut = ?';
      params.push(statut);
    }
    if (date_from) {
      sql += ' AND DATE(COALESCE(i.date_intervention, p.date_signalement)) >= ?';
      params.push(date_from);
    }
    if (date_to) {
      sql += ' AND DATE(COALESCE(i.date_intervention, p.date_signalement)) <= ?';
      params.push(date_to);
    }
    if (equipement_id) {
      sql += ' AND p.equipement_id = ?';
      params.push(Number(equipement_id));
    }
    if (technicien_id) {
      sql += ' AND i.technicien_id = ?';
      params.push(Number(technicien_id));
    }

    sql += ' ORDER BY COALESCE(i.date_intervention, p.date_signalement) DESC, p.id DESC';
    const [records] = await db.query(sql, params);

    const parsedDurations = records
      .map((r) => parseDurationMinutes(r.duree_reparation))
      .filter((m) => m !== null && m >= 0);

    const avgMinutes =
      parsedDurations.length > 0
        ? parsedDurations.reduce((acc, v) => acc + v, 0) / parsedDurations.length
        : null;

    const repareesCount = records.filter((r) => r.statut === 'réparée').length;
    const nonReparablesCount = records.filter((r) => r.statut === 'non réparable').length;

    const [topEquipements] = await db.query(`
      SELECT e.id, e.numero_equipement, e.nom, e.type, e.marque, e.etat,
             COUNT(p.id) AS total_pannes,
             SUM(CASE WHEN p.statut = 'réparée' THEN 1 ELSE 0 END) AS pannes_reparees,
             SUM(CASE WHEN p.statut = 'non réparable' THEN 1 ELSE 0 END) AS pannes_non_reparables
      FROM equipements e
      JOIN pannes p ON p.equipement_id = e.id
      GROUP BY e.id
      ORDER BY total_pannes DESC, e.nom ASC
      LIMIT 6
    `);

    return {
      records,
      summary: {
        totalCloturees: records.length,
        repareesCount,
        nonReparablesCount,
        avgDurationFormatted: formatMinutes(avgMinutes)
      },
      topEquipements
    };
  }
}

module.exports = DashboardStats;
