document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.alert[data-auto-close]').forEach(el => {
    setTimeout(() => { el.style.transition='opacity .4s'; el.style.opacity='0'; setTimeout(()=>el.remove(),400); }, 4000);
  });

  document.querySelectorAll('.upload-area').forEach(area => {
    const input = area.querySelector('input[type="file"]');
    area.addEventListener('click', () => input?.click());
    area.addEventListener('dragover', e => { e.preventDefault(); area.classList.add('drag-over'); });
    area.addEventListener('dragleave', () => area.classList.remove('drag-over'));
    area.addEventListener('drop', e => {
      e.preventDefault(); area.classList.remove('drag-over');
      if (input && e.dataTransfer.files[0]) { input.files = e.dataTransfer.files; updateLabel(area, e.dataTransfer.files[0].name); }
    });
    input?.addEventListener('change', () => input.files[0] && updateLabel(area, input.files[0].name));
  });

  setTimeout(() => {
    document.querySelectorAll('[data-count]').forEach(el => {
      const t = parseInt(el.dataset.count), step = t / 40; let c = 0;
      const timer = setInterval(() => { c+=step; if(c>=t){c=t;clearInterval(timer);} el.textContent=Math.floor(c); }, 30);
    });
  }, 200);
});

function updateLabel(area, name) {
  const p = area.querySelector('p');
  if (p) { p.innerHTML = `📎 <strong>${name}</strong>`; p.style.color = 'var(--primary)'; }
}

function openModal(id) {
  const el = document.getElementById(id);
  if (el) { el.style.display='flex'; setTimeout(()=>el.classList.add('show'),10); }
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (el) { el.classList.remove('show'); setTimeout(()=>el.style.display='none',250); }
}

document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) closeModal(e.target.id);
});

function copyText(text) {
  navigator.clipboard.writeText(text).then(() => showToast('Kode berhasil disalin!', 'success'));
}

function showToast(msg, type='info') {
  let tc = document.querySelector('.toast-container');
  if (!tc) { tc = document.createElement('div'); tc.className='toast-container'; tc.style.cssText='position:fixed;bottom:24px;right:24px;z-index:9999;'; document.body.appendChild(tc); }
  const colors = {success:'#1A6B4A', danger:'#dc2626', info:'#0284c7', warning:'#d97706'};
  const t = document.createElement('div');
  t.style.cssText=`background:${colors[type]};color:white;padding:12px 20px;border-radius:10px;font-size:0.87rem;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,0.2);margin-top:8px;font-family:inherit;animation:fadeUp .3s ease;`;
  t.textContent=msg; tc.appendChild(t);
  setTimeout(()=>{t.style.opacity='0';t.style.transition='.3s';setTimeout(()=>t.remove(),300);},3000);
}

function togglePw(id) {
  const inp = document.getElementById(id);
  inp.type = inp.type==='password' ? 'text' : 'password';
}

function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return false;
  
  let valid = true;
  const required = form.querySelectorAll('[required]');
  
  required.forEach(field => {
    const group = field.closest('.form-group');
    if (!field.value.trim()) {
      field.style.borderColor = 'var(--danger)';
      if (group && !group.querySelector('.error-msg')) {
        const err = document.createElement('div');
        err.className = 'error-msg form-hint';
        err.style.color = 'var(--danger)';
        err.textContent = 'Field ini wajib diisi';
        group.appendChild(err);
      }
      valid = false;
    } else {
      field.style.borderColor = '';
      const err = group && group.querySelector('.error-msg');
      if (err) err.remove();
    }
  });
  
  return valid;
}
function confirmDelete(kode, id) {
  document.getElementById('delete-kode').textContent = kode;
  document.getElementById('delete-form-id').value = id;
  openModal('modal-delete');
}