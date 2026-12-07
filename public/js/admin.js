document.addEventListener('DOMContentLoaded', () => {
  initSidebarToggle();
  initFormValidation();
  initAutoDismissAlerts();
  initDashboardCharts();
  initEquipmentModals();
  initUserModals();
  initPanneModals();
  initInterventionModals();
});

function initSidebarToggle() {
  const toggleBtn = document.getElementById('sidebarToggle');
  const backdrop = document.getElementById('sidebarBackdrop');
  const body = document.body;

  if (window.innerWidth >= 992 && localStorage.getItem('adminSidebarCollapsed') === '1') {
    body.classList.add('sidebar-collapsed');
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth >= 992) {
        body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(
          'adminSidebarCollapsed',
          body.classList.contains('sidebar-collapsed') ? '1' : '0'
        );
      } else {
        body.classList.toggle('sidebar-open');
      }
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', () => {
      body.classList.remove('sidebar-open');
    });
  }
}

function initFormValidation() {
  const forms = document.querySelectorAll('.needs-validation');
  forms.forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
}

function initAutoDismissAlerts() {
  const alerts = document.querySelectorAll('.alert-autoclose');
  alerts.forEach((alertEl) => {
    setTimeout(() => {
      if (window.bootstrap && window.bootstrap.Alert) {
        const bsAlert = window.bootstrap.Alert.getOrCreateInstance(alertEl);
        bsAlert.close();
      }
    }, 5000);
  });
}

function initDashboardCharts() {
  const dataEl = document.getElementById('dashboardChartsData');
  if (!dataEl || typeof window.Chart === 'undefined') return;

  let chartsData;
  try {
    chartsData = JSON.parse(dataEl.textContent);
  } catch (err) {
    console.error('Impossible de lire les données des graphiques :', err);
    return;
  }

  // 1. Pannes par statut (Doughnut)
  const statusCanvas = document.getElementById('chartPannesStatus');
  if (statusCanvas && chartsData.byStatus) {
    const statusColors = {
      'signalée': '#ef4444',
      'en cours': '#3b82f6',
      'en réparation': '#f59e0b',
      'réparée': '#10b981',
      'non réparable': '#475569'
    };
    new window.Chart(statusCanvas, {
      type: 'doughnut',
      data: {
        labels: chartsData.byStatus.map((s) => s.label),
        datasets: [
          {
            data: chartsData.byStatus.map((s) => s.count),
            backgroundColor: chartsData.byStatus.map((s) => statusColors[s.label] || '#94a3b8'),
            borderWidth: 2,
            borderColor: '#ffffff'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } }
        },
        cutout: '62%'
      }
    });
  }

  // 2. Tendance mensuelle + Priorités
  const trendCanvas = document.getElementById('chartMonthlyTrend');
  if (trendCanvas && chartsData.monthlyTrend) {
    new window.Chart(trendCanvas, {
      type: 'bar',
      data: {
        labels: chartsData.monthlyTrend.map((m) => m.label),
        datasets: [
          {
            label: 'Pannes signalées',
            data: chartsData.monthlyTrend.map((m) => m.count),
            backgroundColor: '#3b82f6',
            borderRadius: 6,
            maxBarThickness: 38
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  // 3. Pannes par priorité
  const priorityCanvas = document.getElementById('chartPannesPriority');
  if (priorityCanvas && chartsData.byPriority) {
    new window.Chart(priorityCanvas, {
      type: 'bar',
      data: {
        labels: chartsData.byPriority.map((p) => p.label.toUpperCase()),
        datasets: [
          {
            label: 'Nombre de pannes',
            data: chartsData.byPriority.map((p) => p.count),
            backgroundColor: ['#ef4444', '#f59e0b', '#64748b'],
            borderRadius: 6,
            maxBarThickness: 44
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  // 4. Top équipements problématiques
  const topEqCanvas = document.getElementById('chartTopEquipements');
  if (topEqCanvas && chartsData.topEquipements) {
    new window.Chart(topEqCanvas, {
      type: 'bar',
      data: {
        labels: chartsData.topEquipements.map((e) => e.nom),
        datasets: [
          {
            label: 'Total pannes',
            data: chartsData.topEquipements.map((e) => e.total_pannes),
            backgroundColor: '#6366f1',
            borderRadius: 6,
            maxBarThickness: 26
          }
        ]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
          y: { grid: { display: false } }
        }
      }
    });
  }
}

function initEquipmentModals() {
  const editModal = document.getElementById('editEquipementModal');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      const form = editModal.querySelector('form');
      form.action = `/admin/equipements/${btn.dataset.id}/update`;
      editModal.querySelector('#editEqNumero').value = btn.dataset.numero || '';
      editModal.querySelector('#editEqNom').value = btn.dataset.nom || '';
      editModal.querySelector('#editEqType').value = btn.dataset.type || '';
      editModal.querySelector('#editEqMarque').value = btn.dataset.marque || '';
      editModal.querySelector('#editEqDate').value = btn.dataset.date || '';
      editModal.querySelector('#editEqEtat').value = btn.dataset.etat || 'fonctionnel';
    });
  }

  const deleteModal = document.getElementById('deleteEquipementModal');
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      deleteModal.querySelector('form').action = `/admin/equipements/${btn.dataset.id}/delete`;
      deleteModal.querySelector('#deleteEqLabel').textContent = btn.dataset.nom || '';
    });
  }
}

function initUserModals() {
  const editModal = document.getElementById('editUserModal');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      const form = editModal.querySelector('form');
      form.action = `/admin/users/${btn.dataset.id}/update`;
      editModal.querySelector('#editUserNom').value = btn.dataset.nom || '';
      editModal.querySelector('#editUserPrenom').value = btn.dataset.prenom || '';
      editModal.querySelector('#editUserEmail').value = btn.dataset.email || '';
      editModal.querySelector('#editUserTel').value = btn.dataset.telephone || '';
      editModal.querySelector('#editUserService').value = btn.dataset.service || '';
      editModal.querySelector('#editUserRole').value = btn.dataset.role || 'employe';
      editModal.querySelector('#editUserPassword').value = '';
    });
  }

  const deleteModal = document.getElementById('deleteUserModal');
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      deleteModal.querySelector('form').action = `/admin/users/${btn.dataset.id}/delete`;
      deleteModal.querySelector('#deleteUserLabel').textContent = btn.dataset.nom || '';
    });
  }
}

function initPanneModals() {
  const assignModal = document.getElementById('assignTechModal');
  if (assignModal) {
    assignModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      assignModal.querySelector('form').action = `/admin/pannes/${btn.dataset.id}/assign`;
      assignModal.querySelector('#assignPanneEquipement').textContent = btn.dataset.equipement || '';
      assignModal.querySelector('#assignPanneDesc').textContent = btn.dataset.description || '';
      const select = assignModal.querySelector('#assignTechSelect');
      if (select && btn.dataset.techId) {
        select.value = btn.dataset.techId;
      } else if (select) {
        select.value = '';
      }
    });
  }

  const editModal = document.getElementById('editPanneModal');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      editModal.querySelector('form').action = `/admin/pannes/${btn.dataset.id}/status`;
      editModal.querySelector('#editPanneTitle').textContent = `#${btn.dataset.id} — ${btn.dataset.equipement || ''}`;
      editModal.querySelector('#editPanneStatut').value = btn.dataset.statut || 'signalée';
      editModal.querySelector('#editPannePriorite').value = btn.dataset.priorite || 'moyenne';
    });
  }

  const deleteModal = document.getElementById('deletePanneModal');
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      deleteModal.querySelector('form').action = `/admin/pannes/${btn.dataset.id}/delete`;
      deleteModal.querySelector('#deletePanneLabel').textContent = `#${btn.dataset.id} (${btn.dataset.equipement || ''})`;
    });
  }
}

function initInterventionModals() {
  const editModal = document.getElementById('editInterventionModal');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      editModal.querySelector('form').action = `/admin/interventions/${btn.dataset.id}/update`;
      editModal.querySelector('#editIntTitle').textContent = `Intervention #${btn.dataset.id} — ${btn.dataset.equipement || ''}`;
      editModal.querySelector('#editIntTech').value = btn.dataset.techId || '';
      editModal.querySelector('#editIntDate').value = btn.dataset.date || '';
      editModal.querySelector('#editIntStatut').value = btn.dataset.statut || 'en cours';
      editModal.querySelector('#editIntDuree').value = btn.dataset.duree || '';
      editModal.querySelector('#editIntPieces').value = btn.dataset.pieces || '';
      editModal.querySelector('#editIntDesc').value = btn.dataset.description || '';
    });
  }

  const deleteModal = document.getElementById('deleteInterventionModal');
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;
      deleteModal.querySelector('form').action = `/admin/interventions/${btn.dataset.id}/delete`;
      deleteModal.querySelector('#deleteIntLabel').textContent = `#${btn.dataset.id}`;
    });
  }
}
