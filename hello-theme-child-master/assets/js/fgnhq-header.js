/* =========================================================
   assets/js/fgnhq-header.js
   ---------------------------------------------------------
   [FGNHQ_HEADER_JS] Interazioni header FGNHQ (Hello Child — staging)
   - Toggle menù utente (modal) + chiusura esterna + ESC + focus trap
   - Upload/sostituzione immagine profilo via wp.media
   - Disegno logo da CSV (supporto: x,y,r,g,b,a e y,x,"r,g,b,a")
     ► URL CSV ASSOLUTO da PHP: FGNHQ_HEADER.csv_url
     ► Fallback <img id="fgnhqLogoFallback"> visibile di default,
       nascosto dal JS solo se il canvas viene disegnato correttamente.
   Tag utili:
   [FGNHQ_USER_MODAL], [FGNHQ_PHOTO_REPLACE],
   [FGNHQ_LOGO_PIXELS], [FGNHQ_LOGO_FALLBACK_HIDE]
   ========================================================= */
(function(){
  'use strict';

  // Helpers -------------------------------------------------
  const $  = (sel, ctx=document) => ctx.querySelector(sel);
  const $$ = (sel, ctx=document) => Array.from(ctx.querySelectorAll(sel));

  // =========================================================
  // [FGNHQ_USER_MODAL] — Gestione menu utente (modal)
  // =========================================================
  const userBtn  = $('#fgnhqUserBtn');
  const userMenu = $('#fgnhqUserMenu');

  const getFocusable = (root) =>
    $$('a,button,input,textarea,select,[tabindex]:not([tabindex="-1"])', root)
      .filter(el => !el.hasAttribute('disabled') && !el.getAttribute('aria-hidden'));

  const onEscClose = (e) => { if(e.key === 'Escape') closeUserMenu(); };

  const openUserMenu = () => {
    if(!userMenu) return;
    userMenu.removeAttribute('hidden');
    userBtn?.setAttribute('aria-expanded','true');
    const f = getFocusable(userMenu);
    if(f.length) f[0].focus();
    document.addEventListener('keydown', onEscClose, true);
  };

  const closeUserMenu = () => {
    if(!userMenu) return;
    userMenu.setAttribute('hidden','');
    userBtn?.setAttribute('aria-expanded','false');
    userBtn?.focus();
    document.removeEventListener('keydown', onEscClose, true);
  };

  const toggleUserMenu = () => {
    const isOpen = userMenu && !userMenu.hasAttribute('hidden');
    isOpen ? closeUserMenu() : openUserMenu();
  };

  if(userBtn && userMenu){
    userBtn.addEventListener('click', (e)=>{ e.preventDefault(); toggleUserMenu(); });
    document.addEventListener('click', (e)=>{
      if(!userMenu.contains(e.target) && !userBtn.contains(e.target)) closeUserMenu();
    });
    // Semplice focus trap sul modal
    userMenu.addEventListener('keydown', (e)=>{
      if(e.key !== 'Tab') return;
      const f = getFocusable(userMenu);
      if(!f.length) return;
      const first = f[0], last = f[f.length - 1];
      if(e.shiftKey && document.activeElement === first){ last.focus(); e.preventDefault(); }
      else if(!e.shiftKey && document.activeElement === last){ first.focus(); e.preventDefault(); }
    });
  }

  // =========================================================
  // [FGNHQ_PHOTO_REPLACE] — Upload / sostituzione avatar
  // =========================================================
  const changePhotoBtn = $('#fgnhqChangePhoto');
  if(changePhotoBtn && typeof wp !== 'undefined' && wp.media){
    changePhotoBtn.addEventListener('click', function(e){
      e.preventDefault();
      const frame = wp.media({
        title: 'Seleziona o carica una nuova immagine profilo',
        button:{ text: 'Usa questa immagine' },
        multiple: false,
        library: { type: 'image' }
      });
      frame.on('select', function(){
        const attachment = frame.state().get('selection').first().toJSON();
        if(!attachment || !attachment.id) return;

        if(typeof FGNHQ_HEADER === 'undefined') return;

        const form = new FormData();
        form.append('action', 'fgnhq_save_profile_image');
        form.append('nonce', FGNHQ_HEADER.nonce);
        form.append('attachment_id', String(attachment.id));

        fetch(FGNHQ_HEADER.ajax_url, {
          method:'POST',
          credentials:'same-origin',
          body: form
        })
        .then(r => r.json())
        .then(json => {
          if(json && json.success){
            changePhotoBtn.innerHTML = '';
            const img = document.createElement('img');
            img.src = json.data.url;
            img.alt = 'Foto profilo';
            img.className = 'fgnhq-user-photo__img';
            changePhotoBtn.appendChild(img);
          }
        });
      });
      frame.open();
    });
  }

  // =========================================================
  // [FGNHQ_LOGO_PIXELS] — Canvas logo da CSV
  // Supporto 2 formati:
  //  A) x,y,r,g,b,a         (senza virgolette, senza header)
  //  B) y,x,"r,g,b,a"       (con o senza header y,x,rgba)
  // =========================================================
  const canvas = $('#fgnhqLogoCanvas');
  const fallbackImg = $('#fgnhqLogoFallback');

  // Converte token "r,g,b[,a]" in rgba(...) CSS string
  function toRGBAString(parts){
    const r = parseInt(parts[0],10) || 0;
    const g = parseInt(parts[1],10) || 0;
    const b = parseInt(parts[2],10) || 0;
    const a = parts.length >= 4 ? (parseInt(parts[3],10) || 255) : 255;
    return `rgba(${r},${g},${b},${a/255})`;
  }

  // Parser robusto per riga CSV → {x,y,rgba}
  function parseRowToPoint(cols){
    if(!cols || !cols.length) return null;

    // Trim + rimuovi virgolette
    cols = cols.map(c => (c ?? '').toString().trim().replace(/^["']|["']$/g,''));

    // Caso A: x,y,r,g,b,a
    if(cols.length >= 6 && !isNaN(parseInt(cols[0],10)) && !isNaN(parseInt(cols[1],10))){
      const x = parseInt(cols[0],10), y = parseInt(cols[1],10);
      const rgba = toRGBAString(cols.slice(2,6));
      return { x, y, rgba };
    }

    // Caso B: y,x,"r,g,b,a"
    if(cols.length >= 3 && !isNaN(parseInt(cols[0],10)) && !isNaN(parseInt(cols[1],10))){
      const y = parseInt(cols[0],10), x = parseInt(cols[1],10);
      const parts = cols.slice(2).join(',').split(',').map(s=>s.trim());
      const rgba = toRGBAString(parts);
      return { x, y, rgba };
    }

    // Header tipico "y,x,rgba" → null
    const c0 = cols[0]?.toLowerCase?.() || '';
    const c1 = cols[1]?.toLowerCase?.() || '';
    if((c0 === 'y' || c0 === 'row') && (c1 === 'x' || c1 === 'col')) return null;

    return null;
  }

  if(canvas){
    const ctx = canvas.getContext('2d');
    const PIX = 2; // scala pixel (aumenta a 3/4 se serve più grande)

    const drawFromCSVText = (text) => {
      const rows = text.trim().split(/\r?\n/);
      let maxX = 0, maxY = 0;
      const points = [];

      for(const line of rows){
        if(!line) continue;
        const cols = line.split(',');
        const p = parseRowToPoint(cols);
        if(!p) continue;
        points.push(p);
        if(p.x > maxX) maxX = p.x;
        if(p.y > maxY) maxY = p.y;
      }

      if(points.length === 0) return; // fallback resta visibile

      const width  = maxX + 1;
      const height = maxY + 1;

      canvas.width  = width  * PIX;
      canvas.height = height * PIX;

      for(const p of points){
        ctx.fillStyle = p.rgba;
        ctx.fillRect(p.x * PIX, p.y * PIX, PIX, PIX); // nessuna trasposizione con CSV x,y corretto
      }

      // [FGNHQ_LOGO_FALLBACK_HIDE] — nascondo fallback solo se draw avvenuto
      if(fallbackImg){ fallbackImg.style.display = 'none'; }
    };

    try{
      if(typeof FGNHQ_HEADER !== 'undefined' && FGNHQ_HEADER.csv_url){
        const url = FGNHQ_HEADER.csv_url + '?v=' + (FGNHQ_HEADER.v_js || Date.now());
        fetch(url, { cache: 'no-store' })
          .then(r => r.text())
          .then(drawFromCSVText)
          .catch(()=>{ /* fallback resta visibile */ });
      }
    }catch(_e){ /* fallback resta visibile */ }
  }

})();