/**
 * Adjuntos CF7 - InforCom | Live Preview v1.2
 * El widget frontend puede ser oscuro — el admin es claro.
 * El preview simula el widget exactamente como se verá en el sitio.
 */
(function($) {
  'use strict';

  window.acf7icPreview = {
    loadFont(name) {
      if (!name) return;
      const id = 'gf-' + name.replace(/\s+/g,'-').toLowerCase();
      if (document.getElementById(id)) return;
      const lk = document.createElement('link');
      lk.id = id; lk.rel = 'stylesheet';
      lk.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(name) + ':wght@100;300;400;600;700;900&display=swap';
      document.head.appendChild(lk);
    },
    typoStyle(s, el, defSize, defWeight) {
      const font   = s['font'+el]   || '';
      const size   = parseInt(s['size'+el])   || defSize;
      const weight = parseInt(s['weight'+el]) || defWeight;
      const style  = s['style'+el]  || 'normal';
      if (font) this.loadFont(font);
      return (font   ? 'font-family:"'+font+'",sans-serif;' : '')
           + (size   ? 'font-size:'+size+'px;'   : '')
           + (weight ? 'font-weight:'+weight+';' : '')
           + (style!=='normal' ? 'font-style:'+style+';' : '');
    },
    init() {
      if (!$('#acf7ic-live-preview').length) return;
      this.update();
    },

    update() {
      const $c = $('#acf7ic-live-preview');
      if (!$c.length) return;
      const $f = $('.acf7ic-settings-form');
      if (!$f.length) return;

      const s = this.styles($f);
      const t = this.texts($f);
      const c = this.config($f);

      $c.html(this.html(s, t, c));
      this.hover(s);
    },

    v($f, n, d) {
      const $el = $f.find('[name="'+n+'"]');
      return ($el.length && $el.val() !== '') ? $el.val() : d;
    },

    styles($f) {
      const v = (n,d) => this.v($f,n,d);
      return {
        areaBg:        v('area_bg','#020B31'),
        areaBorder:    v('area_border_color','#07325A'),
        areaBorderSt:  v('area_border_style','dashed'),
        areaBorderW:   v('area_border_width','2'),
        areaRadius:    v('area_border_radius','12'),
        areaPad:       v('area_padding','40'),
        areaMinH:      v('area_min_height','200'),
        areaHoverBg:   v('area_hover_bg','#07325A'),
        areaHoverBd:   v('area_hover_border','#00BCFF'),
        areaMarginTop: v('area_margin_top','0'),
        areaMarginBot: v('area_margin_bottom','0'),
        colorTitle:    v('color_title','#FFFFFF'),
        colorSub:      v('color_subtitle','#00BCFF'),
        colorInfo:     v('color_info','#B0BEC5'),
        btnBg:         v('btn_bg','#00BCFF'),
        btnColor:      v('btn_color','#050018'),
        btnHoverBg:    v('btn_hover_bg','#FF3600'),
        btnHoverColor: v('btn_hover_color','#FFFFFF'),
        btnRadius:     v('btn_radius','8'),
        btnPadV:       v('btn_padding_v','12'),
        btnPadH:       v('btn_padding_h','24'),
        btnWidth:      v('btn_width','auto'),
        progBg:        v('progress_bg','#07325A'),
        progFill:      v('progress_fill','#00BCFF'),
        progRadius:    v('progress_radius','4'),
        successColor:  v('success_color','#00BCFF'),
        errBg:         v('err_bg','#FFECE6'),
        errColor:      v('err_color','#8B1A00'),
        errBorder:     v('err_border','#FF3600'),
        errRadius:     v('err_radius','8'),
        errTextSize:   v('err_text_size','12'),
        errIconSize:   v('err_icon_size','16'),
        errCloseSize:  v('err_close_size','14'),
        errCloseColor: v('err_close_color','#8B1A00'),
        iconColor:     v('icon_color','#00BCFF'),
        iconSize:      v('icon_size','50'),
        progHeight:    v('progress_height','3'),
        progStriped:   $f.find('[name="progress_striped"]').is(':checked'),
        progStripeClr: v('progress_stripe_color','rgba(255,255,255,0.25)'),
        btnFixedWidth: v('btn_fixed_width','200'),
        areaHoverEffect: v('area_hover_effect','none'),
        btnHoverEffect:  v('btn_hover_effect','none'),
        areaHoverSpeed:  v('area_hover_speed','250'),
        btnHoverSpeed:   v('btn_hover_speed','200'),
        listBg:        v('list_item_bg','#F5F8FF'),
        listBd:        v('list_item_border','#D0DCE8'),
        listClr:       v('list_item_color','#020B31'),
        listR:         v('list_item_radius','7'),
        // Tipografía
        fontTitle:v('font_title',''), sizeTitle:v('size_title','0'), weightTitle:v('weight_title','700'), styleTitle:v('style_title','normal'),
        fontSubtitle:v('font_subtitle',''), sizeSubtitle:v('size_subtitle','0'), weightSubtitle:v('weight_subtitle','400'), styleSubtitle:v('style_subtitle','normal'),
        fontInfo:v('font_info',''), sizeInfo:v('size_info','0'), weightInfo:v('weight_info','400'), styleInfo:v('style_info','normal'),
        fontSep:v('font_sep',''), sizeSep:v('size_sep','0'), weightSep:v('weight_sep','400'), styleSep:v('style_sep','normal'),
        fontDrag:v('font_drag',''), sizeDrag:v('size_drag','0'), weightDrag:v('weight_drag','700'), styleDrag:v('style_drag','normal'),
        fontBtn:v('font_btn',''), sizeBtn:v('size_btn','0'), weightBtn:v('weight_btn','600'), styleBtn:v('style_btn','normal'),
        fontList:v('font_list',''), sizeList:v('size_list','0'), weightList:v('weight_list','400'), styleList:v('style_list','normal'),
        fontError:v('font_error',''), sizeError:v('size_error','0'), weightError:v('weight_error','400'), styleError:v('style_error','normal'),
      };
    },

    texts($f) {
      const v = (n,d) => this.v($f,n,d);
      return {
        title:      v('txt_title','Arrastra tus archivos aquí'),
        subtitle:   v('txt_subtitle','o haz clic para seleccionar'),
        btn:        v('txt_btn','Selecciona tus archivos'),
        headerList: v('txt_header_list','Archivos adjuntos'),
        sep:        v('txt_separator','|'),
        done:       v('txt_done','Listo ✓'),
      };
    },

    config($f) {
      const v = (n,d) => this.v($f,n,d);
      const types = [];
      $f.find('input[name="allowed_types[]"]:checked').each(function(){ types.push($(this).val()); });
      return {
        maxFiles:   v('max_files','5'),
        maxSizeMb:  v('max_size_mb','10'),
        showLimits: $f.find('[name="show_limits_info"]').is(':checked'),
        showTypes:  $f.find('[name="show_types_info"]').is(':checked'),
        types,
        iconType:   v('icon_type','default'),
        iconUrl:    v('icon_custom_url',''),
        btnWidth:   v('btn_width','auto'),
      };
    },

    html(s, t, c) {
      const icon    = this.icon(s, c);
      const info    = this.info(s, t, c);
      const btnFixedW = parseInt(s.btnFixedWidth)||200;
      const btnW    = c.btnWidth==='full'?'width:100%;display:block;':c.btnWidth==='fixed'?`width:${btnFixedW}px;`:'';
      const btnStyle= `background:${s.btnBg};color:${s.btnColor};border:none;border-radius:${s.btnRadius}px;padding:${s.btnPadV}px ${s.btnPadH}px;${this.typoStyle(s,'Btn',13,600)}cursor:pointer;${btnW}margin-top:12px;transition:all ${s.btnHoverSpeed||200}ms`;
      const areaStyle=`background:${s.areaBg};border:${s.areaBorderW}px ${s.areaBorderSt} ${s.areaBorder};border-radius:${s.areaRadius}px;padding:${s.areaPad}px 20px;min-height:${s.areaMinH}px;margin:${s.areaMarginTop}px 0 ${s.areaMarginBot}px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;box-sizing:border-box;cursor:pointer;position:relative;transition:all .25s`;

      const file = (name, pct, done) => `
        <li style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:${s.listR}px;margin-bottom:5px;border:1px solid ${done?s.listBd:s.listBd};background:${s.listBg}">
          <span style="font-size:17px">${name.endsWith('.pdf')?'📄':name.endsWith('.jpg')?'🖼️':'📎'}</span>
          <div style="flex:1;min-width:0">
            <div style="font-size:12px;font-weight:600;color:${s.listClr};white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${this.esc(name)}</div>
            <div style="height:${s.progHeight||3}px;border-radius:${s.progRadius}px;background:${s.progBg};overflow:hidden;margin-top:4px">
              <div style="width:${pct}%;height:100%;background:${s.progFill};border-radius:${s.progRadius}px;${s.progStriped?'background-image:repeating-linear-gradient(45deg,'+(s.progStripeClr||'rgba(255,255,255,0.25)')+' 0,'+(s.progStripeClr||'rgba(255,255,255,0.25)')+' 10px,transparent 10px,transparent 20px);background-size:40px 40px':''}"></div>
            </div>
            <div style="font-size:9px;color:${done?s.successColor:s.listClr};margin-top:1px;opacity:0.6">${done?t.done:pct+'%'}</div>
          </div>
          <button style="background:none;border:none;cursor:pointer;color:rgba(0,0,0,0.3);font-size:${parseInt(s.errCloseSize)||12}px">✕</button>
        </li>`;

      return `<div style="font-family:-apple-system,sans-serif">
        <div id="apv-drop" style="${areaStyle}">
          <div style="pointer-events:none">
            <div style="margin-bottom:10px">${icon}</div>
            <p style="margin:0 0 5px;color:${s.colorTitle};${this.typoStyle(s,'Title',17,700)}">${this.esc(t.title)}</p>
            <p style="margin:0 0 10px;color:${s.colorSub};${this.typoStyle(s,'Subtitle',13,400)}">${this.esc(t.subtitle)}</p>
            ${info}
          </div>
          <button id="apv-btn" style="${btnStyle};pointer-events:all">${this.esc(t.btn)}</button>
        </div>
        <div style="margin-top:12px">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:${s.listClr};opacity:0.5;margin-bottom:7px">${this.esc(t.headerList)}</div>
          <ul style="list-style:none;margin:0;padding:0">
            ${file('factura-2024.pdf',100,true)}
            ${file('foto-producto.jpg',65,false)}
          </ul>
        </div>
      </div>`;
    },

    icon(s, c) {
      const sz  = parseInt(s.iconSize) || 50;
      const clr = s.iconColor || s.colorSub || '#00BCFF';
      if (c.iconType==='custom' && c.iconUrl) return `<img src="${this.esc(c.iconUrl)}" style="width:${sz}px;height:${sz}px;object-fit:contain" />`;
      return `<svg width="${sz}" height="${sz}" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="26" cy="26" r="25" stroke="${s.areaBorder}" stroke-width="2"/>
        <path d="M26 34V18M26 18L20 24M26 18L32 24" stroke="${clr}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M16 36h20" stroke="${clr}" stroke-width="2.5" stroke-linecap="round"/>
      </svg>`;
    },

    info(s, t, c) {
      let html = '';
      if (c.showLimits) html += `<p style="margin:0 0 3px;font-size:11px;color:${s.colorInfo}">Máx. ${c.maxFiles} archivos ${t.sep} Hasta ${c.maxSizeMb}MB</p>`;
      if (c.showTypes && c.types.length) {
        const ts = c.types.slice(0,6).map(x=>'.'+x).join(' '+t.sep+' ');
        const more = c.types.length>6 ? ` ${t.sep} +${c.types.length-6} más` : '';
        html += `<p style="margin:0 0 3px;font-size:11px;color:${s.colorInfo}">${this.esc(ts+more)}</p>`;
      }
      return html;
    },

    hover(s) {
      const $drop = $('#apv-drop'), $btn = $('#apv-btn');
      if (!$drop.length) return;
      $drop.on('mouseenter', function() { $(this).css({transition:'all '+(s.areaHoverSpeed||250)+'ms',background:s.areaHoverBg, borderColor:s.areaHoverBd}); })
           .on('mouseleave', function() { $(this).css({background: s.areaBg, borderColor: s.areaBorder}); });
      $btn.on('mouseenter', function()  { $(this).css({transition:'all '+(s.btnHoverSpeed||200)+'ms',background:s.btnHoverBg, color:s.btnHoverColor}); })
          .on('mouseleave', function()  { $(this).css({background: s.btnBg, color: s.btnColor}); });
    },

    esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  };

  $(document).ready(() => window.acf7icPreview.init());
})(jQuery);
