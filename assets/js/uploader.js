/**
 * Adjuntos CF7 - InforCom | Frontend Uploader v1.2
 */
(function($) {
  'use strict';

  const cfg = window.acf7ic || {};
  const ICONS = { jpg:'🖼️',jpeg:'🖼️',png:'🖼️',gif:'🖼️',webp:'🖼️',svg:'🖼️',
    pdf:'📄',doc:'📝',docx:'📝',xls:'📊',xlsx:'📊',ppt:'📑',pptx:'📑',txt:'📄',
    zip:'🗜️',rar:'🗜️','7z':'🗜️',mp3:'🎵',wav:'🎵',mp4:'🎬',mov:'🎬',
    json:'💻',csv:'📊',default:'📎' };

  function icon(name) { return ICONS[name.split('.').pop().toLowerCase()] || ICONS.default; }
  function size(b) { if(b<1024) return b+'B'; if(b<1048576) return (b/1024).toFixed(1)+'KB'; return (b/1048576).toFixed(2)+'MB'; }
  function tpl(s, v) { return s.replace(/\{(\w+)\}/g, (_,k) => v[k]!==undefined?v[k]:'{'+k+'}'); }
  function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

  function loadFont(name) {
    if (!name) return;
    const id = 'gf-' + name.replace(/\s+/g,'-').toLowerCase();
    if (document.getElementById(id)) return;
    const lk = document.createElement('link');
    lk.id = id; lk.rel = 'stylesheet';
    lk.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(name) + ':wght@100;300;400;600;700;900&display=swap';
    document.head.appendChild(lk);
  }

  function typoStyle(styles, el, defSize, defWeight) {
    const font   = styles['font'+el]   || '';
    const size   = parseInt(styles['size'+el])   || defSize;
    const weight = parseInt(styles['weight'+el]) || defWeight;
    const style  = styles['style'+el]  || 'normal';
    if (font) loadFont(font);
    return (font ? 'font-family:"'+font+'",sans-serif;' : '')
         + (size   ? 'font-size:'+size+'px;'     : '')
         + (weight ? 'font-weight:'+weight+';'   : '')
         + (style!=='normal' ? 'font-style:'+style+';' : '');
  }

  function initUploader($el) {
    if ($el.data('acf7ic-init')) return;
    $el.data('acf7ic-init', true);

    const fieldName = $el.data('field') || 'acf7ic_files';
    const formId    = parseInt($el.data('form-id')) || 0;
    const isReq     = $el.data('required') == '1';
    // Leer config del data attribute (por formulario) o del global como fallback
    let config  = cfg.config  || {};
    let strings = cfg.strings || {};
    let errors  = cfg.errors  || {};
    try {
      const dc = $el.attr('data-config');
      const ds = $el.attr('data-strings');
      const de = $el.attr('data-errors');
      if (dc) config  = JSON.parse(dc);
      if (ds) strings = JSON.parse(ds);
      if (de) errors  = JSON.parse(de);
    } catch(e) { /* usa globals si falla el parse */ }
    const styles = config.styles || {};
    const files  = [];

    /* ── Construir el HTML del área ── */
    const marginTop = styles.areaMarginTop || '0';
    const marginBot = styles.areaMarginBottom || '0';
    const areaCSS = [
      `background:${styles.areaBg||'#020B31'}`,
      `border:${styles.areaBorderWidth||2}px ${styles.areaBorderStyle||'dashed'} ${styles.areaBorderColor||'#07325A'}`,
      `border-radius:${styles.areaBorderRadius||12}px`,
      `padding:${styles.areaPadding||40}px 20px`,
      `min-height:${styles.areaMinHeight||200}px`,
      `margin-top:${marginTop}px`,
      `margin-bottom:${marginBot}px`,
      `display:flex`,`flex-direction:column`,`align-items:center`,`justify-content:center`,`text-align:center`,
      `cursor:pointer`,`transition:all ${styles.areaHoverSpeed||250}ms`,`position:relative`,`overflow:hidden`,`box-sizing:border-box`,
    ].join(';');

    const btnFixedW = parseInt(styles.btnFixedWidth)||200;
    const btnW = styles.btnWidth==='full' ? 'width:100%;display:block;' : styles.btnWidth==='fixed' ? `width:${btnFixedW}px;` : '';
    const btnTypo = typoStyle(styles,'Btn',13,600);
    const btnCSS = `background:${styles.btnBg||'#00BCFF'};color:${styles.btnColor||'#050018'};border:none;border-radius:${styles.btnRadius||8}px;padding:${styles.btnPaddingV||12}px ${styles.btnPaddingH||24}px;${btnTypo}cursor:pointer;transition:all ${styles.btnHoverSpeed||200}ms;${btnW}margin-top:12px`;

    const infoHtml = buildInfo(config, strings, styles);
    const iconHtml = buildIcon(config, styles);

    $el.html(`
      <input type="file" class="acf7ic-file-input" multiple accept="${buildAccept(config.allowedTypes)}" />
      ${config.errPosition==='above' ? '<div class="acf7ic-errors-wrap acf7ic-errors-above" style="margin-bottom:8px"></div>' : ''}
      <div class="acf7ic-drop-area" style="${areaCSS}" tabindex="0" role="button">
        <div class="acf7ic-inner-content">
          <div style="margin-bottom:10px">${iconHtml}</div>
          <p style="margin:0 0 5px;color:${styles.colorTitle||'#fff'};${typoStyle(styles,'Title',17,700)}">${esc(strings.title||'Arrastra tus archivos aquí')}</p>
          <p style="margin:0 0 10px;color:${styles.colorSubtitle||'#00BCFF'};${typoStyle(styles,'Subtitle',13,400)}">${esc(strings.subtitle||'o haz clic para seleccionar')}</p>
          ${infoHtml}
          <button type="button" class="acf7ic-btn-select" style="${btnCSS}">${esc(strings.btn||'Selecciona tus archivos')}</button>
        </div>
        ${config.errPosition==='inside' ? '<div class="acf7ic-errors-wrap acf7ic-errors-inside" style="position:absolute;bottom:10px;left:10px;right:10px;z-index:10"></div>' : ''}
        <div class="acf7ic-drag-text" style="display:none;position:absolute;inset:0;background:rgba(0,188,255,0.1);align-items:center;justify-content:center;font-size:22px;font-weight:700;color:${styles.colorTitle||'#fff'};pointer-events:none">
          ${esc(strings.dragOver||'¡Suelta aquí!')}
        </div>
      </div>
      <div class="acf7ic-files-section" style="display:none;margin-top:12px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:${styles.listItemColor||styles.colorInfo||'#020B31'};opacity:0.5;margin-bottom:7px">${esc(strings.headerList||'Archivos adjuntos')}</div>
        <ul class="acf7ic-file-list" style="list-style:none;margin:0;padding:0"></ul>
      </div>
      ${(config.errPosition==='below'||!config.errPosition) ? '<div class="acf7ic-errors-wrap acf7ic-errors-below" style="margin-top:6px"></div>' : ''}
      ${config.errPosition==='float' ? '<div class="acf7ic-errors-wrap acf7ic-errors-float" style="position:fixed;bottom:20px;right:20px;z-index:9999;max-width:320px"></div>' : ''}
    `);

    const $input   = $el.find('.acf7ic-file-input');
    const $drop    = $el.find('.acf7ic-drop-area');
    // Inject keyframe para striped — siempre activo cuando está habilitado
    if (styles.progressStriped) {
      let ss = document.getElementById('acf7ic-stripe');
      if (!ss) { ss = document.createElement('style'); ss.id = 'acf7ic-stripe'; document.head.appendChild(ss); }
      ss.textContent = '@keyframes acf7ic-stripe{from{background-position:0 0}to{background-position:40px 0}}';
    }
    const $dragTxt = $el.find('.acf7ic-drag-text');
    const $list    = $el.find('.acf7ic-file-list');
    const $section = $el.find('.acf7ic-files-section');
    const $errors  = $el.find('.acf7ic-errors-wrap');
    const $hidden  = $el.closest('.wpcf7-form-control-wrap, [class*="wrap"]').find('.acf7ic-hidden-input');

    // CRÍTICO: el div de errores "inside" vive dentro del drop-area.
    // Sin esto, cualquier click en el área de errores (incluyendo la X) burbujea
    // hasta el drop-area y abre el explorador de archivos.
    $errors.on('click', function(e) { e.stopPropagation(); });

    /* ── FIX CRÍTICO: abrir explorador de archivos ── */
    // El botón: clic directo al input
    $el.find('.acf7ic-btn-select').on('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      $input[0].click();
    });

    // El área (sin el botón): clic abre explorador
    $drop.on('click', function(e) {
      if ($(e.target).closest('.acf7ic-btn-select').length) return;
      $input[0].click();
    });

    // Teclado
    $drop.on('keydown', function(e) {
      if (e.key==='Enter'||e.key===' ') { e.preventDefault(); $input[0].click(); }
    });

    // Cambio en el input
    $input.on('change', function() {
      if (this.files && this.files.length) handleFiles(Array.from(this.files));
      this.value = '';
    });

    /* ── Hover del botón ── */
    var $btn = $el.find('.acf7ic-btn-select');
    var btnEffect = (styles.btnHoverEffect||'none');
    var btnSpeed  = (styles.btnHoverSpeed||200);
    $btn.on('mouseenter', function() {
      $(this).css({transition:'all '+btnSpeed+'ms',background:styles.btnHoverBg||'#FF3600',color:styles.btnHoverColor||'#fff'});
      if (btnEffect==='lift')  $(this).css('transform','translateY(-2px)');
      if (btnEffect==='scale') $(this).css('transform','scale(1.05)');
      if (btnEffect==='glow')  $(this).css('box-shadow','0 0 12px '+(styles.btnHoverBg||'#FF3600'));
    }).on('mouseleave', function() {
      $(this).css({background:styles.btnBg||'#00BCFF',color:styles.btnColor||'#050018',transform:'',boxShadow:''});
    });

    /* ── Hover del área ── */
    var areaEffect = (styles.areaHoverEffect||'none');
    var areaSpeed  = (styles.areaHoverSpeed||250);
    $drop
      .on('mouseenter', function() {
        $(this).css({transition:'all '+areaSpeed+'ms',background:styles.areaHoverBg||'#07325A',borderColor:styles.areaHoverBorder||'#00BCFF'});
        if (areaEffect==='lift')        $(this).css('transform','translateY(-3px)');
        if (areaEffect==='scale')       $(this).css('transform','scale(1.01)');
        if (areaEffect==='glow')        $(this).css('box-shadow','0 0 20px '+(styles.areaHoverBorder||'#00BCFF')+'55');
        if (areaEffect==='border-glow') $(this).css('box-shadow','0 0 0 3px '+(styles.areaHoverBorder||'#00BCFF')+'88');
      })
      .on('mouseleave', function() {
        $(this).css({background:styles.areaBg||'#020B31',borderColor:styles.areaBorderColor||'#07325A',transform:'',boxShadow:''});
      });

    /* ── Drag & Drop ── */
    $drop
      .on('dragover dragenter', function(e) {
        e.preventDefault(); e.stopPropagation();
        $(this).css({background:styles.areaHoverBg||'#07325A',borderColor:styles.areaHoverBorder||'#00BCFF'});
        $dragTxt.css('display','flex');
      })
      .on('dragleave dragexit', function(e) {
        if (!$(e.relatedTarget).closest('.acf7ic-drop-area').length) {
          $(this).css({background:styles.areaBg||'#020B31',borderColor:styles.areaBorderColor||'#07325A'});
          $dragTxt.hide();
        }
      })
      .on('drop', function(e) {
        e.preventDefault(); e.stopPropagation();
        $(this).css({background:styles.areaBg||'#020B31',borderColor:styles.areaBorderColor||'#07325A'});
        $dragTxt.hide();
        const dt = e.originalEvent.dataTransfer;
        if (dt && dt.files.length) handleFiles(Array.from(dt.files));
      });

    /* ── Procesar archivos ── */
    function handleFiles(newFiles) {
      const allowed  = config.allowedTypes || [];
      const maxMb    = parseFloat(config.maxSizeMb) || 10;
      const maxFiles = parseInt(config.maxFiles) || 5;

      newFiles.forEach(function(file) {
        const ext = file.name.split('.').pop().toLowerCase();
        if (files.some(f => f.file.name===file.name && f.file.size===file.size)) {
          showErr(tpl(errors.duplicate||'"{archivo}" ya fue agregado', {archivo:file.name})); return;
        }
        if (allowed.length && !allowed.includes(ext)) {
          showErr(tpl(errors.type||'Tipo no permitido', {archivo:file.name,tipos:allowed.map(t=>'.'+t).join(', ')})); return;
        }
        if (file.size > maxMb*1024*1024) {
          showErr(tpl(errors.size||'Archivo muy grande', {archivo:file.name,peso:size(file.size),maximo:maxMb+'MB'})); return;
        }
        if (files.length >= maxFiles) {
          showErr(tpl(errors.max||'Máximo {maximo} archivos', {maximo:maxFiles})); return;
        }
        addFile(file);
      });
    }

    function addFile(file) {
      const id = 'f-' + Date.now() + '-' + Math.random().toString(36).substr(2,5);
      files.push({ file, id, token: null, status: 'pending' });

      const listBg  = styles.listItemBg     || '#F5F8FF';
      const listBd  = styles.listItemBorder || '#D0DCE8';
      const listClr = styles.listItemColor  || '#020B31';
      const listR   = styles.listItemRadius || '7';
      const $item = $(`
        <li data-id="${id}" style="display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:${listR}px;margin-bottom:5px;border:1px solid ${listBd};background:${listBg}">
          <span style="font-size:17px;flex-shrink:0">${icon(file.name)}</span>
          <div style="flex:1;min-width:0">
            <div style="font-size:12px;font-weight:600;color:${listClr};white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="${esc(file.name)}">${esc(file.name)}</div>
            <div style="font-size:10px;color:${listClr};opacity:0.5;margin-top:1px">${size(file.size)}</div>
            <div style="height:${styles.progressHeight||3}px;border-radius:${styles.progressRadius||4}px;background:${styles.progressBg||'#07325A'};overflow:hidden;margin-top:4px;position:relative">
              <div class="prog-bar" style="width:0%;height:100%;${(()=>{const f=styles.progressFill||'#00BCFF';const sc=styles.progressStripeColor||'rgba(255,255,255,0.25)';return styles.progressStriped?`background:repeating-linear-gradient(45deg,${f},${f} 10px,${sc} 10px,${sc} 20px);background-size:40px 40px;animation:acf7ic-stripe 0.8s linear infinite;`:`background:${f};`;})()}transition:width .3s;position:relative;overflow:hidden"></div>
            </div>
            <div class="prog-label" style="font-size:9px;color:${listClr};opacity:0.4;margin-top:1px">${esc(strings.waiting||'En espera...')}</div>
          </div>
          <span class="file-status" style="font-size:14px;flex-shrink:0">⏳</span>
          <button type="button" class="file-remove" style="background:none;border:none;cursor:pointer;color:rgba(0,0,0,0.3);font-size:13px;padding:3px;transition:color .2s">✕</button>
        </li>`);

      $item.find('.file-remove').on('click', function() {
        const idx = files.findIndex(f => f.id===id);
        if (idx > -1) {
          if (files[idx].token) $.post(cfg.ajax_url, {action:'acf7ic_remove_file',nonce:cfg.nonce,field:fieldName,token:files[idx].token});
          files.splice(idx, 1);
        }
        $item.remove();
        updateHidden();
        if (!files.length) $section.hide();
      });

      $list.append($item);
      $section.show();
      updateHidden();
    }

    /* ── Subida al envío del form CF7 ── */
    const $form = $el.closest('form');
    $form.on('submit.acf7ic', function(e) {
      const pending  = files.filter(f => f.status==='pending');
      const minFiles = parseInt(config.minFiles) || 1;

      // Validar ANTES de permitir el submit
      if (isReq && files.length === 0) {
        e.preventDefault(); e.stopImmediatePropagation();
        $errors.empty();
        showErr(errors.required || 'Este campo es obligatorio');
        return;
      }
      if (files.length > 0 && minFiles > 1 && files.length < minFiles) {
        e.preventDefault(); e.stopImmediatePropagation();
        $errors.empty();
        showErr(tpl(errors.min || 'Mínimo {minimo} archivo(s)', {minimo: minFiles}));
        return;
      }

      // Si no hay pendientes, dejar continuar el submit normalmente
      if (!pending.length) return;

      e.preventDefault(); e.stopImmediatePropagation();

      // Poner valor temporal en el hidden input para que CF7's client-side
      // validation no lo rechace por estar vacío mientras subimos los archivos
      if ($hidden.val() === '') $hidden.val('uploading');

      Promise.all(pending.map(f => uploadOne(f))).then(function() {
        // Si algún archivo falló, no enviar
        const failed = files.filter(f => f.status === 'error');
        if (failed.length) {
          // Restaurar hidden si no hay tokens reales
          if (!files.some(f => f.token)) $hidden.val('');
          return;
        }
        $form.off('submit.acf7ic');
        // Usar el método nativo CF7: disparar submit en el form element.
        // Esto evita el doble-click que causaba el flash de "campos con error".
        if ($form[0]) {
          $form[0].dispatchEvent(new Event('submit', {bubbles: true, cancelable: true}));
        }
      });
    });

    function uploadOne(fileObj) {
      return new Promise(function(resolve) {
        const $item  = $list.find('[data-id="'+fileObj.id+'"]');
        const $bar   = $item.find('.prog-bar');
        const $label = $item.find('.prog-label');
        const $stat  = $item.find('.file-status');
        const fd     = new FormData();
        fd.append('action',  'acf7ic_upload_file');
        fd.append('nonce',   cfg.nonce);
        fd.append('field',   fieldName);
        fd.append('form_id', formId);
        fd.append('file',    fileObj.file, fileObj.file.name);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', cfg.ajax_url, true);
        xhr.upload.onprogress = function(e) {
          if (e.lengthComputable) {
            const p = Math.round(e.loaded/e.total*100);
            $bar.css('width', p+'%');
            if (p > 0 && p < 100 && styles.progressAnimation !== '0') $bar.addClass('animating');
            $label.text((strings.uploading||'Subiendo')+' '+p+'%');
          }
        };
        xhr.onload = function() {
          try {
            const res = JSON.parse(xhr.responseText);
            if (res.success) {
              fileObj.status='done'; fileObj.token=res.data.file.token;
              $bar.css('width','100%').removeClass('animating');
              $label.css('color',styles.successColor||'#00BCFF').text(strings.done||'Listo ✓');
              $stat.text('✅'); $item.css('border-color','rgba(0,188,255,0.4)');
              updateHidden();
            } else {
              fileObj.status='error'; $stat.text('❌'); $label.css('color','#FF3600').text(strings.errUpload||'Error');
              showErr(tpl(errors.upload||'Error con "{archivo}"',{archivo:fileObj.file.name}));
            }
          } catch(e2) { fileObj.status='error'; }
          resolve();
        };
        xhr.onerror = function() { fileObj.status='error'; $stat.text('❌'); showErr(tpl(errors.upload||'Error con "{archivo}"',{archivo:fileObj.file.name})); resolve(); };
        xhr.send(fd);
      });
    }

    function updateHidden() {
      const tokens = files.filter(f=>f.token).map(f=>f.token).join(',');
      $hidden.val(tokens);
    }

    function showErr(msg) {
      const errBg     = styles.errBg        || '#FFECE6';
      const errColor  = styles.errColor     || '#7A1A00';
      const errBorder = styles.errBorder    || '#FF3600';
      const errRadius = styles.errRadius    || '8';
      const txtSize   = styles.errTextSize  || '12';
      const iconSize  = styles.errIconSize  || '16';
      const closeClr  = styles.errCloseColor|| errColor;
      const $err = $(`
        <div style="background:${errBg};color:${errColor};border:1px solid ${errBorder};border-radius:${errRadius}px;display:flex;align-items:center;gap:9px;padding:9px 12px;margin-bottom:5px;animation:acf7ic-errin .3s ease">
          <span style="font-size:${iconSize}px;flex-shrink:0">⚠️</span>
          <span style="flex:1;font-size:${txtSize}px">${msg.replace(/\\"/g,'"').replace(/\\'/g,"'")}</span>
          <button type="button" style="background:none;border:none;cursor:pointer;color:${closeClr};opacity:.7;font-size:${styles.errCloseSize||parseInt(txtSize)+2}px;padding:0;line-height:1" aria-label="Cerrar">✕</button>
        </div>`);
      $err.find('button').on('click', function() { $err.remove(); });
      $errors.append($err);
      if (config.errAutoClose) setTimeout(() => $err.remove(), (parseInt(config.errAutoCloseSecs)||5)*1000);
    }

    document.addEventListener('wpcf7mailsent', function() {
      files.length=0; $list.empty(); $section.hide(); $errors.empty(); $hidden.val('');
    });

    // Mostrar errores de validación CF7 server-side en nuestro div de errores.
    // CF7 renderiza el .wpcf7-not-valid-tip DESPUÉS de disparar el evento,
    // así que usamos un pequeño delay para leer el mensaje ya insertado en el DOM.
    document.addEventListener('wpcf7invalid', function() {
      setTimeout(function() {
        const $wrap = $el.closest('.acf7ic-wrap');
        const $tip  = $wrap.find('.wpcf7-not-valid-tip');
        if ($tip.length && $tip.text().trim()) {
          $errors.empty();
          showErr($tip.text().trim());
        }
      }, 50);
    });
  }

  /* ── Helpers ── */
  function buildAccept(types) {
    if (!types || !types.length) return '*/*';
    return types.map(t => '.' + t).join(',');
  }
  function buildAreaStyle(s) { return ''; }
  function buildIcon(c, s) {
    const sz  = parseInt((s||{}).iconSize) || 50;
    const clr = (s||{}).iconColor || (s||{}).colorSubtitle || '#00BCFF';
    const brd = (s||{}).areaBorderColor || '#07325A';
    if ((c.iconType==='custom' || c.iconType==='gallery') && c.iconUrl) {
      return `<img src="${esc(c.iconUrl)}" style="width:${sz}px;height:${sz}px;object-fit:contain;pointer-events:none" />`;
    }
    return `<svg width="${sz}" height="${sz}" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg" style="pointer-events:none">
      <circle cx="26" cy="26" r="25" stroke="${brd}" stroke-width="2"/>
      <path d="M26 34V18M26 18L20 24M26 18L32 24" stroke="${clr}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M16 36h20" stroke="${clr}" stroke-width="2.5" stroke-linecap="round"/>
    </svg>`;
  }
  function buildInfo(c, strings, styles) {
    let h = '';
    const ci  = (styles||{}).colorInfo || 'rgba(255,255,255,0.6)';
    const sep = (strings||{}).separator || (c.separator) || '|';
    const infoTypo = typoStyle(styles||{},'Info',11,400);
    const sepTypo  = typoStyle(styles||{},'Sep',11,400);
    if (c.showLimits) h += `<p style="margin:0 0 3px;color:${ci};${infoTypo}pointer-events:none">Máx. ${c.maxFiles||5} archivos <span style="${sepTypo}">${sep}</span> Hasta ${c.maxSizeMb||10}MB</p>`;
    if (c.showTypes && c.allowedTypes && c.allowedTypes.length) h += `<p style="margin:0 0 3px;color:${ci};${infoTypo}pointer-events:none">${c.allowedTypes.map(t=>'.'+t).join(' <span style="'+sepTypo+'">' + sep + '</span> ')}</p>`;
    return h;
  }

  // Animación CSS
  if (!document.getElementById('acf7ic-anim')) {
    const st = document.createElement('style');
    st.id = 'acf7ic-anim';
    st.textContent = [
      '.acf7ic-file-input{position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;opacity:0}',
      '@keyframes acf7ic-errin{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:translateY(0)}}',
      '@keyframes acf7ic-shimmer{0%{transform:translateX(-100%)}100%{transform:translateX(200%)}}',
      '.prog-bar.animating::after{content:"";position:absolute;top:0;left:0;width:50%;height:100%;',
      'background:linear-gradient(90deg,transparent,rgba(255,255,255,0.35),transparent);',
      'animation:acf7ic-shimmer 1.2s ease infinite;}',
    ].join('');
    document.head.appendChild(st);
  }

  $(document).ready(function() {
    $('.acf7ic-uploader').each(function() { initUploader($(this)); });
  });
})(jQuery);
