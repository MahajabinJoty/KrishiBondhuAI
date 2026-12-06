// KrishiBondhu AI — Clean Frontend Controller

const API = {
  register:    '../backend/auth/register.php',
  login:       '../backend/auth/login.php',
  logout:      '../backend/auth/logout.php',
  profile:     '../backend/profile/profile.php',
  uploadCrop:  '../backend/disease/upload.php',
  detect:      '../backend/disease/detect.php',
  chat:        '../backend/assistant/chat.php',
  chatHistory: '../backend/assistant/history.php',
  fertilizer:  '../backend/fertilizer/calculate.php',
  weather:     '../backend/weather/weather.php',
  history:     '../backend/includes/history.php',
  adminUsers:  '../backend/admin/users.php',
  adminUpdate: '../backend/admin/update_user.php',
  adminLogs:   '../backend/admin/logs.php',
};

let currentUser = null;
let uploadedImageId = null;
let cachedHistory = null;

// ---------------- Utilities ----------------
async function apiFetch(url, options = {}) {
  const res = await fetch(url, { credentials: 'same-origin', ...options });
  const data = await res.json().catch(() => ({ status: 'error', message: 'Invalid server response.' }));
  if (!res.ok || data.status === 'error') {
    throw new Error(data.message || 'Request failed. Please try again.');
  }
  return data;
}

function showAlert(id, msg, type = 'error') {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = msg;
  el.className = `alert alert-${type}`;
  el.classList.remove('hidden');
}

function esc(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[m]));
}

function hideAlert(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('hidden');
}

function togglePw(id) {
  const input = document.getElementById(id);
  input.type = input.type === 'password' ? 'text' : 'password';
}

function scrollToEl(id) {
  const el = document.getElementById(id);
  if (el) el.scrollIntoView({ behavior: 'smooth' });
}

function toggleSidebar(open) {
  document.getElementById('sidebar').classList.toggle('open', open);
}

// ---------------- Routing ----------------
const AUTH_PAGES = ['dashboard', 'disease', 'assistant', 'weather', 'fertilizer', 'history', 'profile', 'admin'];

async function router() {
  const hash = (location.hash || '#home').replace('#', '');
  toggleSidebar(false);

  if (['home', 'login', 'register', 'admin-login'].includes(hash)) {
    document.getElementById('view-home').classList.toggle('hidden', hash !== 'home');
    document.getElementById('view-auth').classList.toggle('hidden', hash === 'home');
    document.getElementById('view-app').classList.add('hidden');

    document.getElementById('form-login').classList.toggle('hidden', hash !== 'login');
    document.getElementById('form-register').classList.toggle('hidden', hash !== 'register');
    document.getElementById('form-admin-login').classList.toggle('hidden', hash !== 'admin-login');
    const tag = document.getElementById('auth-tagline');
    if (tag) tag.textContent = hash === 'register' ? 'Join Our Farming Community' : 'Grow Smart, Farm Better';
    return;
  }

  // Protected routes require active session
  if (!currentUser) {
    try {
      const data = await apiFetch(API.profile);
      currentUser = data.profile;
    } catch {
      location.hash = '#login';
      return;
    }
  }

  const page = AUTH_PAGES.includes(hash) ? hash : 'dashboard';
  if (page === 'admin' && currentUser.role !== 'admin') {
    location.hash = '#dashboard';
    return;
  }

  document.getElementById('view-home').classList.add('hidden');
  document.getElementById('view-auth').classList.add('hidden');
  document.getElementById('view-app').classList.remove('hidden');

  AUTH_PAGES.forEach(p => {
    document.getElementById(`page-${p}`).classList.toggle('hidden', p !== page);
  });
  document.querySelectorAll('.side-nav a').forEach(a => {
    a.classList.toggle('active', a.dataset.page === page);
  });
  document.getElementById('nav-admin').classList.toggle('hidden', currentUser.role !== 'admin');

  if (page === 'dashboard') loadDashboard();
  if (page === 'disease') loadCrops();
  if (page === 'assistant') loadChatHistory();
  if (page === 'weather') loadWeather();
  if (page === 'fertilizer') loadCrops();
  if (page === 'history') loadHistory();
  if (page === 'profile') loadProfile();
  if (page === 'admin') loadAdminData();
}

window.addEventListener('hashchange', router);

// ---------------- Authentication ----------------
document.getElementById('form-login').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert('login-alert');
  try {
    const res = await apiFetch(API.login, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        identifier: document.getElementById('login-id').value,
        password: document.getElementById('login-pw').value,
      }),
    });
    currentUser = res.user;
    location.hash = currentUser.role === 'admin' ? '#admin' : '#dashboard';
  } catch (err) {
    showAlert('login-alert', err.message);
  }
});

document.getElementById('form-admin-login').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert('admin-login-alert');
  try {
    const res = await apiFetch(API.login, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        email: document.getElementById('admin-login-id').value,
        password: document.getElementById('admin-login-pw').value,
        login_as: 'admin',
      }),
    });
    currentUser = res.user;
    location.hash = '#admin';
  } catch (err) {
    showAlert('admin-login-alert', err.message);
  }
});

document.getElementById('form-register').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert('reg-alert');
  try {
    const res = await apiFetch(API.register, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        full_name: document.getElementById('reg-name').value,
        phone_number: document.getElementById('reg-phone').value,
        email: document.getElementById('reg-email').value,
        district: document.getElementById('reg-district').value,
        land_area_bigha: document.getElementById('reg-land').value,
        password: document.getElementById('reg-pw').value,
      }),
    });
    currentUser = res.user;
    location.hash = '#dashboard';
  } catch (err) {
    showAlert('reg-alert', err.message);
  }
});

document.getElementById('btn-logout').addEventListener('click', async () => {
  await apiFetch(API.logout, { method: 'POST' }).catch(() => {});
  currentUser = null;
  location.hash = '#login';
});

// ---------------- Dashboard & Profile ----------------
async function loadDashboard() {
  try {
    const data = await apiFetch(API.profile);
    currentUser = data.profile;
    document.getElementById('topbar-greeting').textContent = `Welcome back, ${currentUser.full_name}!`;
    document.getElementById('topbar-name').textContent = `${currentUser.full_name} ▾`;
    document.getElementById('topbar-role').textContent = currentUser.role === 'admin' ? 'Admin' : 'Farmer';
    document.getElementById('dash-welcome').textContent = `Welcome back, ${currentUser.full_name}!`;
    document.getElementById('dash-location').textContent = `📍 ${currentUser.district || 'Dhaka'}`;

    document.getElementById('stat-scans').textContent = data.stats.total_scans;
    document.getElementById('stat-chats').textContent = data.stats.total_ai_queries;
    document.getElementById('stat-calcs').textContent = data.stats.total_calculations;

    // Fetch live local temp quietly for dashboard card
    apiFetch(`${API.weather}?location=${encodeURIComponent(currentUser.district || 'Dhaka')}`)
      .then(w => { document.getElementById('stat-weather').textContent = `${w.weather.temperature_c}°C`; })
      .catch(() => { document.getElementById('stat-weather').textContent = 'N/A'; });
  } catch {}
}

function toggleProfileEdit(show) {
  const form = document.getElementById('form-profile');
  const view = document.getElementById('profile-readonly');
  const editMode = show !== undefined ? show : form.classList.contains('hidden');
  form.classList.toggle('hidden', !editMode);
  view.classList.toggle('hidden', editMode);
}

async function loadProfile() {
  const data = await apiFetch(API.profile);
  const p = data.profile;
  document.getElementById('prof-name-display').textContent = p.full_name;
  document.getElementById('prof-email-display').textContent = p.email;
  document.getElementById('view-prof-name').textContent = p.full_name || '-';
  document.getElementById('view-prof-email').textContent = p.email || '-';
  document.getElementById('view-prof-phone').textContent = p.phone_number || 'Not set';
  document.getElementById('view-prof-location').textContent = [p.upazila, p.district, 'Bangladesh'].filter(Boolean).join(', ');
  document.getElementById('view-prof-land').textContent = `${p.land_area_bigha || 1} Bigha`;

  document.getElementById('prof-name').value = p.full_name || '';
  document.getElementById('prof-phone').value = p.phone_number || '';
  document.getElementById('prof-district').value = p.district || '';
  document.getElementById('prof-upazila').value = p.upazila || '';
  document.getElementById('prof-land').value = p.land_area_bigha || 1;
  document.getElementById('prof-crop').value = p.primary_crop || '';
  toggleProfileEdit(false);
}

document.getElementById('form-profile').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert('profile-alert');
  try {
    const res = await apiFetch(API.profile, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        full_name: document.getElementById('prof-name').value,
        phone_number: document.getElementById('prof-phone').value,
        district: document.getElementById('prof-district').value,
        upazila: document.getElementById('prof-upazila').value,
        land_area_bigha: document.getElementById('prof-land').value,
        primary_crop: document.getElementById('prof-crop').value,
      }),
    });
    showAlert('profile-alert', res.message, 'success');
    loadProfile();
  } catch (err) {
    showAlert('profile-alert', err.message);
  }
});

// ---------------- Crops Dropdown (Disease & Fertilizer) ----------------
async function loadCrops() {
  try {
    const data = await apiFetch(API.fertilizer);
    const options = data.crops.map(c => `<option value="${c.crop_id}">${c.crop_name_bn} (${c.crop_name_en})</option>`).join('');
    document.getElementById('disease-crop').innerHTML = options;
    document.getElementById('fert-crop').innerHTML = options;
  } catch {}
}

// ---------------- Disease Screening ----------------
const leafInput = document.getElementById('leaf-input');
const dropZone = document.getElementById('drop-zone');

dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.style.background = '#DCFCE7'; });
dropZone.addEventListener('dragleave', () => { dropZone.style.background = '#F0FDF4'; });
dropZone.addEventListener('drop', e => {
  e.preventDefault();
  dropZone.style.background = '#F0FDF4';
  if (e.dataTransfer.files[0]) handleLeafFile(e.dataTransfer.files[0]);
});
leafInput.addEventListener('change', () => {
  if (leafInput.files[0]) handleLeafFile(leafInput.files[0]);
});

async function handleLeafFile(file) {
  hideAlert('disease-alert');
  uploadedImageId = null;

  const reader = new FileReader();
  reader.onload = () => {
    document.getElementById('leaf-preview').src = reader.result;
    document.getElementById('preview-box').classList.remove('hidden');
    document.getElementById('disease-empty').classList.add('hidden');
    document.getElementById('disease-output').classList.add('hidden');
  };
  reader.readAsDataURL(file);

  const fd = new FormData();
  fd.append('leaf_image', file);
  fd.append('crop_id', document.getElementById('disease-crop').value);

  try {
    const res = await apiFetch(API.uploadCrop, { method: 'POST', body: fd });
    uploadedImageId = res.image_id;
    showAlert('disease-alert', 'Image uploaded! Now click "Run Preliminary AI Screening".', 'success');
  } catch (err) {
    showAlert('disease-alert', err.message);
  }
}

async function runScreening() {
  if (!uploadedImageId) {
    showAlert('disease-alert', 'Please upload a valid leaf image first.');
    return;
  }
  hideAlert('disease-alert');
  document.getElementById('disease-empty').classList.add('hidden');
  document.getElementById('disease-output').classList.add('hidden');
  document.getElementById('disease-loading').classList.remove('hidden');

  try {
    const res = await apiFetch(API.detect, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        image_id: uploadedImageId,
        crop_id: document.getElementById('disease-crop').value,
      }),
    });
    const r = res.result;
    document.getElementById('res-disease-name').textContent = r.disease_name_bn;
    document.getElementById('res-confidence').textContent = `Confidence: ${Math.round(r.confidence_score * 100)}%`;
    document.getElementById('res-symptoms').textContent = r.symptoms_bn;
    document.getElementById('res-prevention').textContent = r.prevention_tips_bn;
    document.getElementById('res-organic').textContent = r.organic_remedy_bn;
    document.getElementById('res-caution').textContent = r.caution_note;
    document.getElementById('btn-retry-scan').classList.remove('hidden');
    document.getElementById('disease-output').classList.remove('hidden');
  } catch (err) {
    showAlert('disease-alert', `${err.message}`);
    document.getElementById('btn-retry-scan').classList.remove('hidden');
  } finally {
    document.getElementById('disease-loading').classList.add('hidden');
  }
}

document.getElementById('btn-analyze').addEventListener('click', runScreening);
document.getElementById('btn-retry-scan').addEventListener('click', runScreening);

// ---------------- AI Assistant + Browser Voice Input ----------------
let lastInputType = 'text';

function appendMsg(text, who) {
  const box = document.getElementById('chat-messages');
  const div = document.createElement('div');
  div.className = `msg msg-${who}`;
  div.textContent = text;
  box.appendChild(div);
  box.scrollTop = box.scrollHeight;
}

function usePrompt(text) {
  document.getElementById('chat-input').value = text;
  lastInputType = 'text';
}

async function loadChatHistory() {
  try {
    const data = await apiFetch(API.chatHistory);
    const box = document.getElementById('chat-messages');
    box.innerHTML = '<div class="msg msg-bot">আসসালামু আলাইকুম! আমি কৃষিবন্ধু এআই। আপনার ফসলের যেকোনো প্রশ্ন লিখুন বা 🎙️ বাটনে চাপ দিয়ে বলুন।</div>';
    data.sessions.forEach(s => {
      appendMsg(s.query_text_bn, 'user');
      appendMsg(s.ai_response_bn, 'bot');
    });
  } catch {}
}

document.getElementById('form-chat').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert('chat-alert');
  const input = document.getElementById('chat-input');
  const text = input.value.trim();
  if (!text) return;

  appendMsg(text, 'user');
  input.value = '';
  const btn = document.getElementById('btn-send-chat');
  btn.disabled = true;

  try {
    const res = await apiFetch(API.chat, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: text, input_type: lastInputType }),
    });
    appendMsg(res.reply, 'bot');
    lastInputType = 'text';
  } catch (err) {
    showAlert('chat-alert', `${err.message} (আপনি আবার চেষ্টা করতে পারেন)`);
  } finally {
    btn.disabled = false;
  }
});

// Web Speech API Voice-to-Text
const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
const voiceBtn = document.getElementById('btn-voice');
const voiceStatus = document.getElementById('voice-status');

if (!SpeechRec) {
  voiceStatus.textContent = 'নোট: এই ব্রাউজারে ভয়েস ইনপুট সমর্থিত নয়; অনুগ্রহ করে বাংলায় লিখে প্রশ্ন করুন।';
  voiceBtn.disabled = true;
} else {
  const rec = new SpeechRec();
  rec.lang = 'bn-BD';
  rec.interimResults = false;

  voiceBtn.addEventListener('click', () => {
    voiceBtn.classList.add('listening');
    voiceStatus.textContent = '🎙️ শুনছি... বাংলায় আপনার প্রশ্ন বলুন।';
    rec.start();
  });

  rec.onresult = (e) => {
    document.getElementById('chat-input').value = e.results[0][0].transcript;
    lastInputType = 'voice';
    voiceStatus.textContent = '✅ কথা টেক্সটে রূপান্তর হয়েছে। পাঠাতে Send চাপুন।';
  };
  rec.onerror = () => {
    voiceStatus.textContent = 'ভয়েস শোনা যায়নি। আবার চেষ্টা করুন অথবা লিখে পাঠান।';
  };
  rec.onend = () => { voiceBtn.classList.remove('listening'); };
}

// ---------------- Weather Info ----------------
async function loadWeather(customLocation = '') {
  hideAlert('weather-alert');
  document.getElementById('weather-loading').classList.remove('hidden');
  document.getElementById('weather-result').classList.add('hidden');

  const loc = customLocation || document.getElementById('weather-location').value.trim();
  try {
    const url = loc ? `${API.weather}?location=${encodeURIComponent(loc)}` : API.weather;
    const res = await apiFetch(url);
    const w = res.weather;

    document.getElementById('weather-location').value = w.district;
    document.getElementById('wx-city').textContent = w.location;
    document.getElementById('wx-temp').textContent = `${w.temperature_c}°C`;
    document.getElementById('wx-cond').textContent = `${w.condition_bn} (${w.condition_en})`;
    document.getElementById('wx-hum').textContent = `${w.humidity}%`;
    document.getElementById('wx-wind').textContent = `${w.wind_kmh} km/h`;
    document.getElementById('wx-advisory').textContent = w.advisory_message_bn;
    document.getElementById('wx-caution').textContent = w.spray_caution;

    document.getElementById('wx-forecast').innerHTML = w.forecast.map(d => `
      <div class="forecast-item">
        <strong>${d.day_label}</strong>
        <div>${d.temp_max}° / ${d.temp_min}°</div>
        <small class="muted">${d.condition_bn}</small>
      </div>
    `).join('');

    document.getElementById('weather-result').classList.remove('hidden');
  } catch (err) {
    showAlert('weather-alert', err.message);
  } finally {
    document.getElementById('weather-loading').classList.add('hidden');
  }
}

document.getElementById('form-weather').addEventListener('submit', (e) => {
  e.preventDefault();
  loadWeather(document.getElementById('weather-location').value.trim());
});

// ---------------- Fertilizer Calculator ----------------
document.getElementById('form-fert').addEventListener('submit', async (e) => {
  e.preventDefault();
  hideAlert('fert-alert');
  try {
    const res = await apiFetch(API.fertilizer, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        crop_id: document.getElementById('fert-crop').value,
        area: document.getElementById('fert-area').value,
        unit: document.getElementById('fert-unit').value,
      }),
    });
    const r = res.result;
    document.getElementById('fert-empty').classList.add('hidden');
    document.getElementById('fert-result').classList.remove('hidden');
    document.getElementById('fert-title').textContent = `${r.crop_name_bn} (${r.crop_name_en})`;
    document.getElementById('fert-bigha').textContent = r.land_area_bigha;
    document.getElementById('dose-urea').textContent = `${r.urea_kg} kg`;
    document.getElementById('dose-tsp').textContent = `${r.tsp_kg} kg`;
    document.getElementById('dose-mop').textContent = `${r.mop_kg} kg`;
    document.getElementById('fert-stage').textContent = r.application_stage;
    document.getElementById('fert-note').textContent = r.reference_note;
  } catch (err) {
    showAlert('fert-alert', err.message);
  }
});

// ---------------- Activity History ----------------
async function loadHistory() {
  try {
    cachedHistory = await apiFetch(API.history);
    renderHistory('all');
  } catch {}
}

function filterHistory(type, btn) {
  document.querySelectorAll('.history-tabs .chip').forEach(c => c.classList.remove('active'));
  if (btn) btn.classList.add('active');
  renderHistory(type);
}

function renderHistory(type) {
  if (!cachedHistory) return;
  const items = [];

  if (type === 'all' || type === 'screenings') {
    cachedHistory.screenings.forEach(s => items.push({
      date: s.created_at,
      html: `<strong>🍃 Disease Screening (${esc(s.crop_name_bn || 'Crop')})</strong> — <span class="badge">${esc(s.status)}</span>
             <p class="muted">${esc(s.ai_diagnosis_bn || 'Image uploaded')}</p>`,
    }));
  }
  if (type === 'all' || type === 'chats') {
    cachedHistory.chats.forEach(c => items.push({
      date: c.created_at,
      html: `<strong>💬 AI Chat (${esc(c.input_type)})</strong><p><b>প্রশ্ন:</b> ${esc(c.query_text_bn)}</p><p class="muted">${esc(c.ai_response_bn)}</p>`,
    }));
  }
  if (type === 'all' || type === 'calculations') {
    cachedHistory.calculations.forEach(f => items.push({
      date: f.created_at,
      html: `<strong>🧮 Fertilizer (${esc(f.crop_name_bn)}, ${esc(f.land_area_bigha)} বিঘা)</strong>
             <p class="muted">Urea: ${esc(f.urea_kg)} kg · TSP: ${esc(f.tsp_kg)} kg · MOP: ${esc(f.mop_kg)} kg</p>`,
    }));
  }

  items.sort((a, b) => (b.date || '').localeCompare(a.date || ''));
  document.getElementById('history-list').innerHTML = items.length
    ? items.map(i => `<div class="history-item">${i.html}<small class="muted">${esc(i.date)}</small></div>`).join('')
    : '<div class="card muted">এখনো কোনো কার্যক্রমের রেকর্ড নেই।</div>';
}

// ---------------- Admin Panel ----------------
async function loadAdminData() {
  hideAlert('admin-alert');
  try {
    const [uRes, lRes] = await Promise.all([apiFetch(API.adminUsers), apiFetch(API.adminLogs)]);
    const s = lRes.summary;
    document.getElementById('admin-stats').innerHTML = `
      <div class="card stat-card"><span class="stat-icon">👥</span><div><strong>${s.total_users}</strong><small>Total Users</small></div></div>
      <div class="card stat-card"><span class="stat-icon">🍃</span><div><strong>${s.total_screenings}</strong><small>Disease Scans</small></div></div>
      <div class="card stat-card"><span class="stat-icon">💬</span><div><strong>${s.total_chats}</strong><small>AI Queries</small></div></div>
      <div class="card stat-card"><span class="stat-icon">🧮</span><div><strong>${s.total_calculations}</strong><small>Fertilizer Calcs</small></div></div>
    `;

    document.getElementById('admin-users-body').innerHTML = uRes.users.map(u => {
      const nextStatus = u.status === 'active' ? 'inactive' : 'active';
      return `<tr>
        <td>${esc(u.user_id)}</td><td>${esc(u.full_name)}</td><td>${esc(u.email)}</td>
        <td><span class="badge">${esc(u.role)}</span></td><td>${esc(u.status)}</td>
        <td><button class="btn btn-outline btn-sm" onclick="toggleUser(${Number(u.user_id)}, '${nextStatus}')">${u.status === 'active' ? 'Deactivate' : 'Activate'}</button></td>
      </tr>`;
    }).join('');

    document.getElementById('admin-guides-body').innerHTML = uRes.guidelines.map(g => `
      <tr>
        <td>${esc(g.crop_name_bn)}</td>
        <td><input type="number" step="0.5" id="u-${Number(g.guideline_id)}" value="${esc(g.urea_rate_bigha)}" style="width:80px"></td>
        <td><input type="number" step="0.5" id="t-${Number(g.guideline_id)}" value="${esc(g.tsp_rate_bigha)}" style="width:80px"></td>
        <td><input type="number" step="0.5" id="m-${Number(g.guideline_id)}" value="${esc(g.mop_rate_bigha)}" style="width:80px"></td>
        <td><button class="btn btn-primary btn-sm" onclick="saveGuide(${Number(g.guideline_id)})">Save</button></td>
      </tr>
    `).join('');

    document.getElementById('admin-logs-body').innerHTML = lRes.logs.map(l => `
      <tr><td>${esc(l.created_at)}</td><td>${esc(l.full_name || 'System')}</td><td>${esc(l.action)}</td><td>${esc(l.details || '')}</td></tr>
    `).join('');
  } catch (err) {
    showAlert('admin-alert', err.message);
  }
}

async function toggleUser(userId, status) {
  try {
    await apiFetch(API.adminUpdate, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: userId, status }),
    });
    loadAdminData();
  } catch (err) {
    showAlert('admin-alert', err.message);
  }
}

async function saveGuide(guidelineId) {
  try {
    await apiFetch(API.adminUpdate, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'update_guideline',
        guideline_id: guidelineId,
        urea_rate_bigha: document.getElementById(`u-${guidelineId}`).value,
        tsp_rate_bigha: document.getElementById(`t-${guidelineId}`).value,
        mop_rate_bigha: document.getElementById(`m-${guidelineId}`).value,
      }),
    });
    showAlert('admin-alert', 'Fertilizer guideline updated.', 'success');
  } catch (err) {
    showAlert('admin-alert', err.message);
  }
}

// Start app
router();
