// ================================================================
// api_client.js — Remplace le JS en mémoire par des appels PHP/MySQL
// ================================================================

const API = {
    students: 'api/students.php',
    parents:  'api/parents.php',
    admin:    'api/admin.php',
    messages: 'api/messages.php',
};

// ---- Helper fetch JSON ----
async function apiCall(url, params = {}, method = 'GET', body = null) {
    const fullUrl = method === 'GET' && Object.keys(params).length
        ? url + '?' + new URLSearchParams(params)
        : url + '?' + new URLSearchParams(params);
    const options = { method, headers: { 'Content-Type': 'application/json' } };
    if (body) options.body = JSON.stringify(body);
    try {
        const res  = await fetch(fullUrl, options);
        return await res.json();
    } catch (e) {
        return { success: false, message: 'Erreur réseau : ' + e.message };
    }
}

// ================================================================
// CONNEXION ADMIN
// ================================================================
async function login() {
    const u = document.getElementById('adminUsername').value.trim();
    const p = document.getElementById('adminPassword').value;
    const res = await apiCall(API.admin, { action: 'login' }, 'POST', { username: u, password: p });
    if (res.success) {
        isAdminLoggedIn = true;
        closeLoginModal();
        hideAllPanels();
        document.getElementById('adminPanel').style.display = 'block';
        loadStudentsList();
        loadAdminMessages();
    } else {
        alert(res.message || 'Identifiants incorrects !');
    }
}

// ================================================================
// CONNEXION ÉTUDIANT
// ================================================================
async function loginStudent() {
    const u = document.getElementById('studentLoginUsername').value.trim();
    const p = document.getElementById('studentLoginPassword').value;
    const res = await apiCall(API.students, { action: 'login' }, 'POST', { id: u, password: p });
    if (res.success) {
        currentStudentUser = res.data;
        isStudentLoggedIn  = true;
        closeStudentLoginModal();
        hideAllPanels();
        document.getElementById('studentPortalPanel').style.display = 'block';
        document.getElementById('studentPortalWelcome').textContent =
            'Connecté(e) en tant que ' + res.data.prenom + ' ' + res.data.nom;
        document.getElementById('studentPortalSearchInput').value = res.data.id;
        studentPortalSearch();
        loadStudentMessages(res.data);
    } else {
        alert(res.message || 'Identifiants incorrects !');
    }
}

// ================================================================
// INSCRIPTION ÉTUDIANT
// ================================================================
async function registerStudent() {
    const id     = document.getElementById('regStudentId').value.trim().toUpperCase();
    const prenom = document.getElementById('regStudentPrenom').value.trim();
    const nom    = document.getElementById('regStudentNom').value.trim();
    const email  = document.getElementById('regStudentEmail').value.trim();
    const pwd    = document.getElementById('regStudentPassword').value;
    const pwd2   = document.getElementById('regStudentPassword2').value;

    if (!id || !prenom || !nom || !email || !pwd) { showAlert('regStudentAlert','Remplissez tous les champs.','error'); return; }
    if (pwd !== pwd2) { showAlert('regStudentAlert','Les mots de passe ne correspondent pas.','error'); return; }
    if (pwd.length < 6) { showAlert('regStudentAlert','Mot de passe trop court.','error'); return; }

    const res = await apiCall(API.students, { action: 'register' }, 'POST', { id, prenom, nom, email, password: pwd });
    if (res.success) {
        showAlert('regStudentAlert', '✅ ' + res.message, 'success');
        setTimeout(() => { closeRegisterStudentModal(); openStudentLoginModal(); document.getElementById('studentLoginUsername').value = id; }, 2000);
    } else {
        showAlert('regStudentAlert', res.message, 'error');
    }
}

// ================================================================
// CONNEXION PARENT
// ================================================================
async function loginParent() {
    const u = document.getElementById('parentUsername').value.trim();
    const p = document.getElementById('parentPassword').value;
    const res = await apiCall(API.parents, { action: 'login' }, 'POST', { username: u, password: p });
    if (res.success) {
        currentParentUser = res.data;
        isParentLoggedIn  = true;
        closeParentLoginModal();
        hideAllPanels();
        document.getElementById('parentPanel').style.display = 'block';
        document.getElementById('parentWelcome').textContent = 'Connecté(e) en tant que ' + res.data.nom;
        if (res.data.child) renderParentDashboard(res.data.child);
        loadParentMessages(res.data);
    } else {
        alert(res.message || 'Identifiants incorrects !');
    }
}

// ================================================================
// CODE PERMISSION PARENT
// ================================================================
async function generateParentCode() {
    if (!currentStudentUser) return;
    const res = await apiCall(API.students, { action: 'generate_parent_code' }, 'POST', { id: currentStudentUser.id });
    if (res.success) {
        document.getElementById('permissionCodeDisplay').style.display = 'block';
        document.getElementById('permissionCodeValue').textContent = res.data.code;
        showAlert('studentCodeAlert', 'Code généré ! Valide 24h.', 'success');
    } else {
        showAlert('studentCodeAlert', res.message, 'error');
    }
}

async function verifyParentCode() {
    const childId = document.getElementById('regParentChildId').value.trim().toUpperCase();
    const code    = document.getElementById('regParentCode').value.trim();
    const resultEl = document.getElementById('codeVerifyResult');
    const res = await apiCall(API.students, { action: 'verify_parent_code' }, 'POST', { childId, code });
    if (res.success) {
        resultEl.innerHTML = '';
        document.getElementById('regParentStep2').style.display = 'block';
        document.getElementById('regParentChildId').disabled = true;
        document.getElementById('regParentCode').disabled = true;
    } else {
        resultEl.innerHTML = `<div style="color:#CE1126;font-size:.9rem;padding:10px;background:#fef2f2;border-radius:8px;">❌ ${res.message}</div>`;
    }
}

async function finalizeParentRegistration() {
    const nom     = document.getElementById('regParentNom').value.trim();
    const childId = document.getElementById('regParentChildId').value.trim().toUpperCase();
    const u       = document.getElementById('regParentUsername').value.trim();
    const pwd     = document.getElementById('regParentPassword').value;
    const pwd2    = document.getElementById('regParentPassword2').value;

    if (!nom || !u || !pwd) { showAlert('regParentAlert','Remplissez tous les champs.','error'); return; }
    if (pwd !== pwd2)       { showAlert('regParentAlert','Mots de passe différents.','error'); return; }
    if (pwd.length < 6)     { showAlert('regParentAlert','Mot de passe trop court.','error'); return; }

    const res = await apiCall(API.parents, { action: 'register' }, 'POST', { nom, childId, username: u, password: pwd });
    if (res.success) {
        showAlert('regParentAlert', '✅ ' + res.message, 'success');
        setTimeout(() => { closeRegisterParentModal(); openParentLoginModal(); document.getElementById('parentUsername').value = u; }, 2000);
    } else {
        showAlert('regParentAlert', res.message, 'error');
    }
}

// ================================================================
// RECHERCHE ÉTUDIANTS
// ================================================================
async function searchStudent() {
    const term    = document.getElementById('searchInput').value.trim();
    if (!term) return;
    const section = document.getElementById('resultsSection');
    section.style.display = 'block';
    section.innerHTML = '<p style="text-align:center;padding:30px;">⏳ Recherche en cours...</p>';
    const res = await apiCall(API.students, { action: 'get', term });
    if (res.success) {
        renderStudentCard(res.data, section, true);
    } else {
        section.innerHTML = '<div class="no-results"><div class="no-results-icon">🔍</div><h3>Aucun étudiant trouvé</h3><p>' + res.message + '</p></div>';
    }
}

async function studentPortalSearch() {
    const term    = document.getElementById('studentPortalSearchInput').value.trim();
    if (!term) return;
    const section = document.getElementById('studentPortalResultsSection');
    section.style.display = 'block';
    const res = await apiCall(API.students, { action: 'get', term });
    if (res.success) renderStudentCard(res.data, section, false);
    else section.innerHTML = '<div class="no-results"><div class="no-results-icon">🔍</div><h3>Aucun dossier trouvé</h3></div>';
}

async function parentSearchStudent() {
    const term    = document.getElementById('parentSearchInput').value.trim();
    if (!term) return;
    const section = document.getElementById('parentResultsSection');
    section.style.display = 'block';
    const res = await apiCall(API.students, { action: 'get', term });
    if (res.success) renderStudentCard(res.data, section, false);
    else section.innerHTML = '<div class="no-results"><div class="no-results-icon">🔍</div><h3>Introuvable</h3></div>';
}

// ================================================================
// DASHBOARD PARENT
// ================================================================
function renderParentDashboard(child) {
    if (!child) return;
    const tranches   = child.scolarite || {};
    const tousPayes  = tranches.tranche1==='payee' && tranches.tranche2==='payee' && tranches.tranche3==='payee';
    const paidCount  = Object.values(tranches).filter(t=>t==='payee').length;
    const scolariteEl = document.getElementById('parentScolariteSection');
    const scolariteClass = tousPayes ? 'scolarite-ok' : 'scolarite-nok';
    const scolariteIcon  = tousPayes ? '✅' : (paidCount===0 ? '❌' : '⚠️');
    const scolariteMsg   = tousPayes ? 'Scolarité entièrement réglée' : `${paidCount}/3 tranches payées`;
    scolariteEl.innerHTML = `
        <div class="section-title">💳 État de la Scolarité de ${child.prenom} ${child.nom}</div>
        <div class="scolarite-status-card ${scolariteClass}">
            <div class="scolarite-icon">${scolariteIcon}</div>
            <div class="scolarite-text">
                <h4>${tousPayes ? 'Scolarité à jour' : 'Scolarité incomplète'}</h4>
                <p>${scolariteMsg}</p>
            </div>
        </div>
        <div class="tranches-grid">
            ${['tranche1','tranche2','tranche3'].map((t,i)=>`
            <div class="tranche-card tranche-${tranches[t]}">
                <div class="tranche-title">Tranche ${i+1}</div>
                <div class="tranche-status">${tranches[t]==='payee'?'✅ Payée':'❌ Non payée'}</div>
            </div>`).join('')}
        </div>`;

    const obsEl = document.getElementById('parentObservationsSection');
    const obs   = child.observations || [];
    obsEl.innerHTML = `<div class="section-title" style="margin-top:20px;">📋 Observations sur ${child.prenom}</div>`
        + (obs.length ? obs.map(o=>`<div class="obs-card"><div class="obs-date">${o.date}</div><div class="obs-text">${o.texte}</div><div class="obs-author">— ${o.auteur}</div></div>`).join('') : '<p style="color:#888;font-style:italic;">Aucune observation.</p>');
}

// ================================================================
// MESSAGERIE
// ================================================================
async function sendStudentMessage() {
    if (!currentStudentUser) return;
    const subject = document.getElementById('studentMsgSubject').value.trim();
    const body    = document.getElementById('studentMsgBody').value.trim();
    if (!subject || !body) { showAlert('studentMsgAlert','Remplissez l\'objet et le message.','error'); return; }

    const res = await apiCall(API.messages, { action: 'send' }, 'POST', {
        from_type: 'student', sender_id: currentStudentUser.id,
        sender_name: currentStudentUser.prenom + ' ' + currentStudentUser.nom, subject, body
    });
    if (res.success) {
        document.getElementById('studentMsgSubject').value = '';
        document.getElementById('studentMsgBody').value    = '';
        showAlert('studentMsgAlert','✅ Message envoyé.','success');
        loadStudentMessages(currentStudentUser);
    } else { showAlert('studentMsgAlert', res.message, 'error'); }
}

async function sendParentMessage() {
    if (!currentParentUser) return;
    const subject = document.getElementById('parentMsgSubject').value.trim();
    const body    = document.getElementById('parentMsgBody').value.trim();
    if (!subject || !body) { showAlert('parentMsgAlert','Remplissez l\'objet et le message.','error'); return; }

    const res = await apiCall(API.messages, { action: 'send' }, 'POST', {
        from_type: 'parent', sender_id: currentParentUser.username,
        sender_name: currentParentUser.nom, subject, body
    });
    if (res.success) {
        document.getElementById('parentMsgSubject').value = '';
        document.getElementById('parentMsgBody').value    = '';
        showAlert('parentMsgAlert','✅ Message envoyé.','success');
        loadParentMessages(currentParentUser);
    } else { showAlert('parentMsgAlert', res.message, 'error'); }
}

async function loadStudentMessages(user) {
    const thread = document.getElementById('studentMsgThread');
    const res    = await apiCall(API.messages, { action: 'get_mine', sender_id: user.id });
    if (!res.success || !res.data.length) { thread.innerHTML = ''; return; }
    thread.innerHTML = res.data.map(m=>`
        <div class="msg-item sent">
            <strong>${m.subject}</strong><br>${m.body}
            <div class="msg-meta">Envoyé le ${m.created_at}</div>
            ${(m.replies||[]).map(r=>`<div class="msg-item received" style="margin-top:8px;"><strong>Administration :</strong> ${r.body}<div class="msg-meta">${r.date}</div></div>`).join('')}
        </div>`).join('');
}

async function loadParentMessages(user) {
    const thread = document.getElementById('parentMsgThread');
    const res    = await apiCall(API.messages, { action: 'get_mine', sender_id: user.username });
    if (!res.success || !res.data.length) { thread.innerHTML = ''; return; }
    thread.innerHTML = res.data.map(m=>`
        <div class="msg-item sent">
            <strong>${m.subject}</strong><br>${m.body}
            <div class="msg-meta">Envoyé le ${m.created_at}</div>
            ${(m.replies||[]).map(r=>`<div class="msg-item received" style="margin-top:8px;"><strong>Administration :</strong> ${r.body}<div class="msg-meta">${r.date}</div></div>`).join('')}
        </div>`).join('');
}

async function loadAdminMessages() {
    const el  = document.getElementById('adminMessagesList');
    const res = await apiCall(API.messages, { action: 'get_all' });
    if (!res.success || !res.data.length) {
        el.innerHTML = '<p style="color:#888;text-align:center;padding:30px;">Aucun message reçu.</p>';
        return;
    }
    el.innerHTML = res.data.map(m=>`
        <div class="admin-msg-item">
            <div class="admin-msg-meta">
                <span>${m.from_type==='student'?'🎓 Étudiant':'👨‍👩‍👧 Parent'} — <strong>${m.sender_name}</strong></span>
                <span>${m.created_at}</span>
            </div>
            <div class="admin-msg-subject">📌 ${m.subject}</div>
            <div class="admin-msg-body">${m.body}</div>
            ${(m.replies||[]).map(r=>`<div class="msg-item received" style="margin-top:8px;font-size:.85rem;"><strong>Vous :</strong> ${r.body}</div>`).join('')}
            <div class="admin-reply-box">
                <textarea id="adminReply_${m.id}" placeholder="Répondre..."></textarea>
                <button onclick="adminReplyMessage(${m.id})" style="width:auto;padding:8px 18px;font-size:.85rem;margin-top:6px;">Répondre</button>
            </div>
        </div>`).join('');
}

async function adminReplyMessage(msgId) {
    const body = document.getElementById('adminReply_' + msgId).value.trim();
    if (!body) return;
    const res = await apiCall(API.messages, { action: 'reply' }, 'POST', { message_id: msgId, body });
    if (res.success) loadAdminMessages();
}

// ================================================================
// ADMIN — GESTION ÉTUDIANTS
// ================================================================
async function loadStudentsList() {
    const list = document.getElementById('studentsList');
    if (!list) return;
    const res  = await apiCall(API.admin, { action: 'list_students' });
    if (!res.success || !res.data.length) {
        list.innerHTML = '<p style="color:#888;text-align:center;padding:30px;">Aucun étudiant enregistré.</p>';
        return;
    }
    list.innerHTML = res.data.map(s=>`
        <div class="student-item">
            <div class="student-item-info">
                <div class="student-item-name">${s.prenom} ${s.nom}</div>
                <div class="student-item-details">${s.id} · ${s.classe}</div>
            </div>
            <div class="student-item-actions">
                <button class="btn-small" onclick="editStudentById('${s.id}')">Modifier</button>
                <button class="btn-small btn-danger" onclick="deleteStudent('${s.id}')">Supprimer</button>
            </div>
        </div>`).join('');
}

async function searchStudentToEdit() {
    const term = document.getElementById('adminSearchInput').value.trim();
    const res  = await apiCall(API.admin, { action: 'search_students', term });
    const resultsEl = document.getElementById('searchResults');
    if (!res.success || !res.data.length) {
        resultsEl.innerHTML = '<p style="color:#CE1126;padding:10px;">Aucun résultat.</p>';
        return;
    }
    resultsEl.innerHTML = res.data.map(s=>`
        <div class="student-item" style="margin-bottom:8px;">
            <div class="student-item-info">
                <div class="student-item-name">${s.prenom} ${s.nom}</div>
                <div class="student-item-details">${s.id} · ${s.classe}</div>
            </div>
            <div class="student-item-actions">
                <button class="btn-small" onclick="editStudentById('${s.id}')">Charger</button>
            </div>
        </div>`).join('');
}

async function editStudentById(id) {
    const res = await apiCall(API.admin, { action: 'get_student', id });
    if (!res.success) { alert('Impossible de charger l\'étudiant'); return; }
    const s = res.data;
    document.getElementById('studentId').value            = s.id;
    document.getElementById('studentFirstName').value     = s.prenom;
    document.getElementById('studentLastName').value      = s.nom;
    document.getElementById('studentDateNaissance').value = s.date_naissance || '';
    document.getElementById('studentLieuNaissance').value = s.lieu_naissance || '';
    document.getElementById('studentPassword').value      = '';
    document.getElementById('tranche1').value             = s.tranche1;
    document.getElementById('tranche2').value             = s.tranche2;
    document.getElementById('tranche3').value             = s.tranche3;
    document.getElementById('absencesJustifiees').value   = s.absences_just;
    document.getElementById('absencesInjustifiees').value = s.absences_injust;
    document.getElementById('hideGrades').checked         = !!s.hide_grades;
    document.getElementById('hideValidation').checked     = !!s.hide_validation;
    document.getElementById('studentObservation').value   = '';
    document.getElementById('studentCycle').value         = s.cycle || '';
    document.getElementById('studentFiliere').value       = s.filiere || '';
    document.getElementById('studentAnnee').value         = s.annee || '';
    updateClasseLabel();

    // Charger notes
    const c1 = document.getElementById('gradesContainerSem1');
    c1.innerHTML = ''; gradesCounter = 0;
    (s.notes1||[]).forEach(n => addGradeRowWithData(1, n.matiere, n.note, n.coefficient));
    const c2 = document.getElementById('gradesContainerSem2');
    c2.innerHTML = '';
    (s.notes2||[]).forEach(n => addGradeRowWithData(2, n.matiere, n.note, n.coefficient));

    document.getElementById('searchResults').innerHTML = '<p style="color:var(--success);text-align:center;padding:10px;font-weight:600;">✓ Étudiant chargé</p>';
    setTimeout(() => { document.getElementById('studentId').scrollIntoView({ behavior:'smooth', block:'start' }); }, 300);
}

async function addStudent() {
    const id     = document.getElementById('studentId').value.trim().toUpperCase();
    const prenom = document.getElementById('studentFirstName').value.trim();
    const nom    = document.getElementById('studentLastName').value.trim();
    const classe = document.getElementById('studentClass').value.trim();
    if (!id || !prenom || !nom || !classe) { alert('Champs obligatoires manquants'); return; }

    const n1 = getGradesFromForm(1);
    const n2 = getGradesFromForm(2);
    const hideG = document.getElementById('hideGrades').checked;
    if ((n1.length===0||n2.length===0) && !hideG) { alert('Ajoutez au moins une note par semestre ou cochez "Masquer les notes"'); return; }

    const body = {
        id, nom, prenom, classe,
        cycle:    document.getElementById('studentCycle').value,
        filiere:  document.getElementById('studentFiliere').value,
        annee:    document.getElementById('studentAnnee').value,
        dateNaissance: document.getElementById('studentDateNaissance').value,
        lieuNaissance: document.getElementById('studentLieuNaissance').value,
        password: document.getElementById('studentPassword').value || 'etudiant123',
        tranche1: document.getElementById('tranche1').value,
        tranche2: document.getElementById('tranche2').value,
        tranche3: document.getElementById('tranche3').value,
        absences_just:   parseInt(document.getElementById('absencesJustifiees').value)||0,
        absences_injust: parseInt(document.getElementById('absencesInjustifiees').value)||0,
        hideGrades:     hideG ? 1 : 0,
        hideValidation: document.getElementById('hideValidation').checked ? 1 : 0,
        notes1:  n1, notes2: n2,
        observation: document.getElementById('studentObservation').value.trim(),
    };

    const res = await apiCall(API.admin, { action: 'save_student' }, 'POST', body);
    if (res.success) {
        alert('✅ ' + res.message);
        clearForm();
        loadStudentsList();
    } else {
        alert('❌ ' + res.message);
    }
}

async function deleteStudent(id) {
    if (!confirm(`Supprimer l'étudiant ${id} ?`)) return;
    const res = await apiCall(API.admin, { action: 'delete_student' }, 'POST', { id });
    if (res.success) loadStudentsList();
    else alert('Erreur : ' + res.message);
}
