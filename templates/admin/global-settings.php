<?php if (!defined('ABSPATH')) exit;
$o = $options;
$allowed_types = $o['allowed_types'] ?? ['jpg','jpeg','png','gif','webp','pdf','doc','docx','zip'];
$type_categories = [
  ['icon'=>'🖼️','label'=>'Imágenes',    'types'=>['jpg','jpeg','png','gif','webp','svg','heic']],
  ['icon'=>'📄','label'=>'Documentos',   'types'=>['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','odt']],
  ['icon'=>'🗜️','label'=>'Comprimidos', 'types'=>['zip','rar','7z']],
  ['icon'=>'🎵','label'=>'Audio',        'types'=>['mp3','wav','ogg','m4a']],
  ['icon'=>'🎬','label'=>'Video',        'types'=>['mp4','mov','avi','webm','mkv']],
  ['icon'=>'💻','label'=>'Datos',        'types'=>['json','xml','csv','sql']],
];
$err_msgs = [
  'err_type'     => ['Tipo no permitido',       'El archivo "{archivo}" no está permitido. Tipos: {tipos}'],
  'err_size'     => ['Archivo muy grande',       'El archivo "{archivo}" supera {maximo}'],
  'err_min'      => ['Mínimo no alcanzado',      'Adjunta al menos {minimo} archivo(s)'],
  'err_max'      => ['Máximo superado',           'Máximo {maximo} archivos permitidos'],
  'err_upload'   => ['Error al subir',            'Error al subir "{archivo}". Intenta nuevamente'],
  'err_required' => ['Campo obligatorio',          'Este campo es obligatorio'],
  'err_duplicate'=> ['Archivo duplicado',          '"{archivo}" ya fue agregado'],
  'err_timeout'  => ['Tiempo de espera agotado',  'Tiempo agotado para "{archivo}"'],
];
?>
<div class="acf7ic-page">
  <!-- ══ HEADER ══ -->
  <div class="acf7ic-header">
    <div class="acf7ic-header-logo">⚙️</div>
    <div class="acf7ic-header-info">
      <h1>Configuración Global</h1>
      <small>Aplica a todos los formularios salvo que tengan configuración propia</small>
    </div>
    <div class="acf7ic-header-actions">
      <button id="acf7ic-export-btn" class="acf7ic-btn acf7ic-btn-ghost acf7ic-btn-sm">⬇️ Exportar</button>
      <button id="acf7ic-import-btn" class="acf7ic-btn acf7ic-btn-ghost acf7ic-btn-sm">⬆️ Importar</button>
      <input type="file" id="acf7ic-import-file" accept=".json" style="display:none" />
      <span class="acf7ic-ver-badge">v<?php echo ACF7IC_VERSION; ?></span>
    </div>
  </div>

  <!-- ══ SUBNAV ══ -->
  <div class="acf7ic-subnav">
    <a class="acf7ic-subnav-item active" href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>">
      <span class="nav-icon">⚙️</span> Config Global
    </a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-forms'); ?>">
      <span class="nav-icon">📝</span> Por Formulario
    </a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic'); ?>">
      <span class="nav-icon">📊</span> Dashboard
    </a>
  </div>

  <!-- ══ LAYOUT 50/50 ══ -->
  <div class="acf7ic-layout">

    <!-- ════ PANEL IZQUIERDO: OPCIONES ════ -->
    <div class="acf7ic-options-panel acf7ic-has-top-save">
      <div class="acf7ic-tabs">
        <div class="acf7ic-tab active" data-tab="storage"><span class="tab-icon">💾</span> Almacenamiento</div>
        <div class="acf7ic-tab" data-tab="files"><span class="tab-icon">📁</span> Archivos</div>
        <div class="acf7ic-tab" data-tab="texts"><span class="tab-icon">📝</span> Textos</div>
        <div class="acf7ic-tab" data-tab="styles"><span class="tab-icon">🎨</span> Estilos</div>
        <div class="acf7ic-tab" data-tab="errors"><span class="tab-icon">⚠️</span> Errores</div>
        <div class="acf7ic-tabs-save">
          <button type="button" class="acf7ic-btn acf7ic-btn-save acf7ic-save-btn" data-action="acf7ic_save_global">💾 Guardar cambios</button>
          <span class="acf7ic-save-status"></span>
        </div>
      </div>

      <div class="acf7ic-options-body">
      <div class="acf7ic-settings-form">
        <input type="hidden" name="form_id" value="0" />

        <!-- ─── TAB ALMACENAMIENTO ─── -->
        <div class="acf7ic-tab-pane" data-pane="storage">

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📂</span> Destino de los archivos</div>
            <div class="acf7ic-toggle-wrap">
              <div class="acf7ic-toggle-info">
                <strong>Servidor local</strong>
                <small>Guarda en wp-content/uploads/[carpeta]</small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="storage_local" value="1" <?php checked($o['storage_local']??true); ?>><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div class="acf7ic-field" style="margin-top:10px">
              <label>Nombre de la carpeta</label>
              <input type="text" name="local_folder" value="<?php echo esc_attr($o['local_folder']??'adjuntos-cf7'); ?>" />
              <div class="acf7ic-path-box" style="margin-top:7px">
                <span class="path-label">📂 Ruta:</span>
                <span class="acf7ic-folder-path-val"><?php echo esc_html(ACF7IC_Storage_Local::get_folder_path()); ?></span>
              </div>
            </div>

            <div class="acf7ic-toggle-wrap" style="margin-top:10px">
              <div class="acf7ic-toggle-info">
                <strong>Google Drive</strong>
                <small><a href="<?php echo admin_url('admin.php?page=acf7ic-drive'); ?>" style="color:#0099d4">Configurar cuenta →</a></small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="storage_drive" value="1" <?php checked($o['storage_drive']??false); ?>><span class="acf7ic-toggle-slider"></span></label>
            </div>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📧</span> Envío por email</div>
            <div class="acf7ic-field">
              <label>Modo de envío al destinatario</label>
              <select name="email_mode">
                <option value="link"       <?php selected($o['email_mode']??'link','link'); ?>>🔗 Enviar link seguro (recomendado)</option>
                <option value="attachment" <?php selected($o['email_mode']??'','attachment'); ?>>📎 Adjuntar archivo directo</option>
                <option value="both"       <?php selected($o['email_mode']??'','both'); ?>>🔗📎 Ambos (link + adjunto)</option>
              </select>
            </div>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🗑️</span> Auto-eliminación de archivos locales</div>
            <div class="acf7ic-notice acf7ic-notice-info">Google Drive nunca se elimina automáticamente.</div>
            <div class="acf7ic-toggle-wrap">
              <div class="acf7ic-toggle-info">
                <strong>Activar eliminación automática</strong>
                <small>Se ejecuta diariamente vía WP-Cron</small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="auto_delete_enabled" value="1" <?php checked($o['auto_delete_enabled']??false); ?> data-toggle-show="#auto-delete-opts"><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div id="auto-delete-opts" style="<?php echo empty($o['auto_delete_enabled'])?'display:none':''; ?>margin-top:10px">
              <div class="acf7ic-field-group">
                <div class="acf7ic-field">
                  <label>Eliminar después de</label>
                  <input type="number" name="auto_delete_value" value="<?php echo intval($o['auto_delete_value']??30); ?>" min="1" max="999" />
                </div>
                <div class="acf7ic-field">
                  <label>Unidad</label>
                  <select name="auto_delete_unit">
                    <option value="days"   <?php selected($o['auto_delete_unit']??'days','days'); ?>>Días</option>
                    <option value="weeks"  <?php selected($o['auto_delete_unit']??'','weeks'); ?>>Semanas</option>
                    <option value="months" <?php selected($o['auto_delete_unit']??'','months'); ?>>Meses</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ─── TAB ARCHIVOS ─── -->
        <div class="acf7ic-tab-pane" data-pane="files" style="display:none">

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📊</span> Límites de carga</div>
            <div class="acf7ic-field">
              <label>Mínimo de archivos requeridos</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="min_files" min="1" max="20" value="<?php echo intval($o['min_files']??1); ?>" data-unit=" archivos" />
                <span class="acf7ic-slider-val"><?php echo intval($o['min_files']??1); ?> archivos</span>
              </div>
            </div>
            <div class="acf7ic-field">
              <label>Máximo de archivos permitidos</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="max_files" min="1" max="50" value="<?php echo intval($o['max_files']??5); ?>" data-unit=" archivos" />
                <span class="acf7ic-slider-val"><?php echo intval($o['max_files']??5); ?> archivos</span>
              </div>
            </div>
            <div class="acf7ic-field">
              <label>Tamaño máximo por archivo (MB)</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="max_size_mb" min="1" max="100" value="<?php echo floatval($o['max_size_mb']??10); ?>" data-unit=" MB" />
                <span class="acf7ic-slider-val"><?php echo floatval($o['max_size_mb']??10); ?> MB</span>
              </div>
              <div class="acf7ic-field-hint">Límite del servidor: <?php echo ini_get('upload_max_filesize'); ?> | PHP post_max: <?php echo ini_get('post_max_size'); ?></div>
            </div>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">✅</span> Tipos de archivos permitidos</div>
            <?php foreach ($type_categories as $cat): ?>
            <div class="acf7ic-types-group">
              <div class="acf7ic-types-group-label">
                <span><?php echo $cat['icon']; ?> <?php echo $cat['label']; ?></span>
                <button type="button" class="acf7ic-select-all-btn">Seleccionar todos</button>
              </div>
              <div class="acf7ic-types-grid">
                <?php foreach ($cat['types'] as $ext): ?>
                <label class="acf7ic-type-chip <?php echo in_array($ext,$allowed_types)?'checked':''; ?>">
                  <input type="checkbox" name="allowed_types[]" value="<?php echo $ext; ?>" <?php checked(in_array($ext,$allowed_types)); ?>>
                  <span class="chip-dot"></span>.<?php echo $ext; ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- ─── TAB TEXTOS ─── -->
        <div class="acf7ic-tab-pane" data-pane="texts" style="display:none">

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🖼️</span> Textos del área de carga</div>
            <?php $texts = [
              'txt_title'    => ['Título principal',       'Arrastra tus archivos aquí'],
              'txt_subtitle' => ['Subtítulo / instrucción','o haz clic para seleccionar'],
              'txt_btn'      => ['Texto del botón',        'Selecciona tus archivos'],
              'txt_drag_over'=> ['Texto al arrastrar',     '¡Suelta aquí!'],
              'txt_separator'=> ['Separador de datos',     '|'],
            ];
            foreach ($texts as $name => [$label,$default]): ?>
            <div class="acf7ic-field">
              <label><?php echo $label; ?></label>
              <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr($o[$name]??$default); ?>" placeholder="<?php echo esc_attr($default); ?>" />
            </div>
            <?php endforeach; ?>
            <div class="acf7ic-toggle-wrap">
              <div class="acf7ic-toggle-info"><strong>Mostrar info de límites</strong><small>Max archivos y tamaño</small></div>
              <label class="acf7ic-toggle"><input type="checkbox" name="show_limits_info" value="1" <?php checked($o['show_limits_info']??true); ?>><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div class="acf7ic-toggle-wrap">
              <div class="acf7ic-toggle-info"><strong>Mostrar tipos permitidos</strong><small>Lista de extensiones</small></div>
              <label class="acf7ic-toggle"><input type="checkbox" name="show_types_info" value="1" <?php checked($o['show_types_info']??true); ?>><span class="acf7ic-toggle-slider"></span></label>
            </div>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📋</span> Textos de la lista de archivos</div>
            <?php $list_texts = [
              'txt_waiting'      => ['Estado: en espera',    'En espera...'],
              'txt_uploading'    => ['Estado: subiendo',    'Subiendo...'],
              'txt_done'         => ['Estado: completado',  'Listo ✓'],
              'txt_error_upload' => ['Estado: error',       'Error al subir'],
              'txt_header_list'  => ['Encabezado de lista', 'Archivos adjuntos'],
            ];
            foreach ($list_texts as $name => [$label,$default]): ?>
            <div class="acf7ic-field">
              <label><?php echo $label; ?></label>
              <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr($o[$name]??$default); ?>" />
            </div>
            <?php endforeach; ?>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📧</span> Textos en el email</div>
            <?php $email_texts = [
              'txt_email_header' => ['Encabezado de la sección', 'Archivos adjuntos:'],
              'txt_email_link'   => ['Texto del link de descarga', 'Ver archivo'],
            ];
            foreach ($email_texts as $name => [$label,$default]): ?>
            <div class="acf7ic-field">
              <label><?php echo $label; ?></label>
              <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr($o[$name]??$default); ?>" />
            </div>
            <?php endforeach; ?>
            <div class="acf7ic-toggle-wrap" style="margin-top:10px">
              <div class="acf7ic-toggle-info">
                <strong>Suprimir texto automático en el email</strong>
                <small>No añade links/nombres de archivo al final del correo. Ideal cuando usas el shortcode [acf7ic_links] en la plantilla.</small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="email_suppress_body" value="1" <?php checked($o['email_suppress_body']??false); ?>><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div class="acf7ic-notice acf7ic-notice-info" style="margin-top:10px">
              <span>📌</span>
              <div>
                <strong>Tag CF7</strong> — en la plantilla de correo de CF7:<br>
                <div class="acf7ic-copy-box" style="margin-top:4px">
                  <code>[acf7ic_links]</code>
                  <button type="button" class="acf7ic-copy-btn" data-copy="[acf7ic_links]">Copiar</button>
                </div>
                <strong style="margin-top:8px;display:block">Shortcode externo</strong> — para FluentCRM, MailPoet, etc.:<br>
                <div class="acf7ic-copy-box" style="margin-top:4px">
                  <code>[acf7ic_links form_id="ID" format="text"]</code>
                  <button type="button" class="acf7ic-copy-btn" data-copy="[acf7ic_links form_id=&quot;ID&quot; format=&quot;text&quot;]">Copiar</button>
                </div>
                <small style="color:var(--txt3);margin-top:4px;display:block">Atributos: <em>form_id</em>, <em>format</em> (text|html), <em>limit</em>, <em>sep</em></small>
              </div>
            </div>
          </div>
        </div>

        <!-- ─── TAB ESTILOS ─── -->
        <div class="acf7ic-tab-pane" data-pane="styles" style="display:none">

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🖼️</span> Ícono del área</div>
            <div class="acf7ic-field">
              <label>Tipo de ícono</label>
              <select name="icon_type" id="g-icon-type">
                <option value="default" <?php selected($o['icon_type']??'default','default'); ?>>⬆️ SVG por defecto</option>
                <option value="gallery" <?php selected($o['icon_type']??'','gallery'); ?>>🖼️ Galería de WordPress</option>
                <option value="custom"  <?php selected($o['icon_type']??'','custom'); ?>>🔗 URL personalizada</option>
              </select>
            </div>
            <?php $icon_color_val = $o['icon_color']??'#00BCFF'; ?>
            <div class="acf7ic-color-row" style="margin-top:8px">
              <label>Color del ícono <small style="color:var(--txt3)">(solo SVG por defecto)</small></label>
              <input type="color" class="acf7ic-color-input" name="icon_color" value="<?php echo esc_attr($icon_color_val); ?>" style="display:none" />
              <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($icon_color_val); ?>"></div>
            </div>
            <!-- Galería WP -->
            <div id="g-icon-gallery-row" style="<?php echo ($o['icon_type']??'default')!=='gallery' ? 'display:none' : ''; ?>;margin-top:8px">
              <div class="acf7ic-field">
                <label>Imagen seleccionada</label>
                <div style="display:flex;gap:8px;align-items:center">
                  <?php $gurl = $o['icon_custom_url']??''; ?>
                  <div id="g-icon-gallery-preview" style="width:48px;height:48px;border-radius:6px;border:1.5px solid var(--bd);display:flex;align-items:center;justify-content:center;background:var(--bg);overflow:hidden">
                    <?php if($gurl): ?><img src="<?php echo esc_url($gurl); ?>" style="max-width:100%;max-height:100%;object-fit:contain" /><?php else: ?>🖼️<?php endif; ?>
                  </div>
                  <button type="button" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm acf7ic-gallery-btn" data-target-input="icon_custom_url" data-target-preview="#g-icon-gallery-preview">Seleccionar de galería</button>
                </div>
                <input type="hidden" name="icon_custom_url" value="<?php echo esc_attr($gurl); ?>" />
              </div>
            </div>
            <!-- URL personalizada -->
            <div id="g-icon-url-row" style="<?php echo ($o['icon_type']??'default')!=='custom' ? 'display:none' : ''; ?>;margin-top:8px">
              <div class="acf7ic-field">
                <label>URL del ícono</label>
                <input type="url" name="icon_custom_url" value="<?php echo esc_attr($o['icon_custom_url']??''); ?>" placeholder="https://..." />
              </div>
            </div>
            <div class="acf7ic-field" style="margin-top:8px">
              <label>Tamaño del ícono</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="icon_size" min="20" max="120" value="<?php echo intval($o['icon_size']??50); ?>" data-unit="px" />
                <span class="acf7ic-slider-val"><?php echo intval($o['icon_size']??50); ?>px</span>
              </div>
            </div>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📦</span> Área de carga — Colores</div>
            <?php $colors = [
              'area_bg'           => ['Fondo del área',         $o['area_bg']??'#020B31'],
              'area_border_color' => ['Color del borde',        $o['area_border_color']??'#07325A'],
              'area_hover_bg'     => ['Fondo al pasar el mouse',$o['area_hover_bg']??'#07325A'],
              'area_hover_border' => ['Borde hover',            $o['area_hover_border']??'#00BCFF'],
              'color_title'       => ['Color del título',       $o['color_title']??'#FFFFFF'],
              'color_subtitle'    => ['Color del subtítulo',    $o['color_subtitle']??'#00BCFF'],
              'color_info'        => ['Color texto info',       $o['color_info']??'#B0BEC5'],
            ];
            foreach ($colors as $name => [$label,$val]): ?>
            <div class="acf7ic-color-row">
              <label><?php echo $label; ?></label>
              <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
              <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📐</span> Área de carga — Forma</div>
            <div class="acf7ic-field">
              <label>Estilo del borde</label>
              <select name="area_border_style">
                <option value="dashed" <?php selected($o['area_border_style']??'dashed','dashed'); ?>>- - - Discontinuo</option>
                <option value="solid"  <?php selected($o['area_border_style']??'','solid'); ?>>─── Sólido</option>
                <option value="dotted" <?php selected($o['area_border_style']??'','dotted'); ?>>··· Punteado</option>
              </select>
            </div>
            <div class="acf7ic-field">
              <label>Efecto al pasar el mouse (hover)</label>
              <select name="area_hover_effect">
                <option value="none"       <?php selected($o['area_hover_effect']??'none','none'); ?>>Sin efecto</option>
                <option value="lift"       <?php selected($o['area_hover_effect']??'','lift'); ?>>⬆️ Elevar (lift)</option>
                <option value="scale"      <?php selected($o['area_hover_effect']??'','scale'); ?>>🔍 Escalar (scale)</option>
                <option value="glow"       <?php selected($o['area_hover_effect']??'','glow'); ?>>✨ Resplandor (glow)</option>
                <option value="border-glow"<?php selected($o['area_hover_effect']??'','border-glow'); ?>>💡 Borde luminoso</option>
              </select>
            </div>
            <div class="acf7ic-field">
              <label>Velocidad del efecto hover — Área (ms)</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="area_hover_speed" min="0" max="2000" value="<?php echo intval($o['area_hover_speed']??250); ?>" data-unit="ms" />
                <span class="acf7ic-slider-val"><?php echo intval($o['area_hover_speed']??250); ?>ms</span>
              </div>
            </div>
            <?php $nums = [
              'area_border_width'  => ['Grosor del borde',        $o['area_border_width']??2,    0, 10,  'px'],
              'area_border_radius' => ['Radio de las esquinas',   $o['area_border_radius']??12,  0, 50,  'px'],
              'area_padding'       => ['Espacio interior',        $o['area_padding']??40,        10, 100, 'px'],
              'area_min_height'    => ['Altura mínima',           $o['area_min_height']??200,    80, 600, 'px'],
              'area_margin_top'    => ['Margen superior',         $o['area_margin_top']??0,       0, 100, 'px'],
              'area_margin_bottom' => ['Margen inferior',         $o['area_margin_bottom']??0,    0, 100, 'px'],
            ];
            foreach ($nums as $name => [$label,$val,$min,$max,$unit]): ?>
            <div class="acf7ic-field">
              <label><?php echo $label; ?></label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo $val; ?>" data-unit="<?php echo $unit; ?>" />
                <span class="acf7ic-slider-val"><?php echo $val.$unit; ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🔘</span> Botón</div>
            <?php $btn_colors = [
              'btn_bg'          => ['Color de fondo',        $o['btn_bg']??'#00BCFF'],
              'btn_color'       => ['Color del texto',       $o['btn_color']??'#050018'],
              'btn_hover_bg'    => ['Fondo al pasar el mouse',$o['btn_hover_bg']??'#FF3600'],
              'btn_hover_color' => ['Texto al pasar el mouse',$o['btn_hover_color']??'#FFFFFF'],
            ];
            foreach ($btn_colors as $name => [$label,$val]): ?>
            <div class="acf7ic-color-row">
              <label><?php echo $label; ?></label>
              <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
              <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
            </div>
            <?php endforeach; ?>
            <div class="acf7ic-field" style="margin-top:10px">
              <label>Efecto al pasar el mouse (hover)</label>
              <select name="btn_hover_effect">
                <option value="none"  <?php selected($o['btn_hover_effect']??'none','none'); ?>>Sin efecto</option>
                <option value="lift"  <?php selected($o['btn_hover_effect']??'','lift'); ?>>⬆️ Elevar (lift)</option>
                <option value="scale" <?php selected($o['btn_hover_effect']??'','scale'); ?>>🔍 Escalar (scale)</option>
                <option value="glow"  <?php selected($o['btn_hover_effect']??'','glow'); ?>>✨ Resplandor (glow)</option>
              </select>
            </div>
            <div class="acf7ic-field" style="margin-top:8px">
              <label>Velocidad del efecto hover — Botón (ms)</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="btn_hover_speed" min="0" max="2000" value="<?php echo intval($o['btn_hover_speed']??200); ?>" data-unit="ms" />
                <span class="acf7ic-slider-val"><?php echo intval($o['btn_hover_speed']??200); ?>ms</span>
              </div>
            </div>
            <div class="acf7ic-field" style="margin-top:10px">
              <label>Ancho del botón</label>
              <select name="btn_width" id="g-btn-width">
                <option value="auto"  <?php selected($o['btn_width']??'auto','auto'); ?>>Automático (se adapta al texto)</option>
                <option value="full"  <?php selected($o['btn_width']??'','full'); ?>>100% del ancho</option>
                <option value="fixed" <?php selected($o['btn_width']??'','fixed'); ?>>Fijo (px personalizado)</option>
              </select>
            </div>
            <div id="g-btn-fixed-opts" style="<?php echo ($o['btn_width']??'auto')!=='fixed'?'display:none':''; ?>;margin-top:6px">
              <div class="acf7ic-field">
                <label>Ancho fijo en px</label>
                <input type="number" name="btn_fixed_width" value="<?php echo intval($o['btn_fixed_width']??200); ?>" min="50" max="800" />
              </div>
            </div>
            <?php $btn_nums = [
              'btn_radius'    => ['Radio de esquinas',     $o['btn_radius']??8,    0,30,'px'],
              'btn_padding_v' => ['Espacio arriba/abajo',  $o['btn_padding_v']??12, 4,30,'px'],
              'btn_padding_h' => ['Espacio izquierda/derecha',$o['btn_padding_h']??24,8,60,'px'],
            ];
            foreach ($btn_nums as $name => [$label,$val,$min,$max,$unit]): ?>
            <div class="acf7ic-field">
              <label><?php echo $label; ?></label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo $val; ?>" data-unit="<?php echo $unit; ?>" />
                <span class="acf7ic-slider-val"><?php echo $val.$unit; ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📊</span> Barra de progreso</div>
            <?php $prog = [
              'progress_bg'   => ['Fondo de la barra',       $o['progress_bg']??'#07325A'],
              'progress_fill' => ['Relleno (color progreso)', $o['progress_fill']??'#00BCFF'],
              'success_color' => ['Color al completar (100%)',$o['success_color']??'#00BCFF'],
            ];
            foreach ($prog as $name => [$label,$val]): ?>
            <div class="acf7ic-color-row">
              <label><?php echo $label; ?></label>
              <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
              <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
            </div>
            <?php endforeach; ?>
            <div class="acf7ic-field" style="margin-top:10px">
              <label>Radio de las esquinas</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="progress_radius" min="0" max="20" value="<?php echo intval($o['progress_radius']??4); ?>" data-unit="px" />
                <span class="acf7ic-slider-val"><?php echo intval($o['progress_radius']??4); ?>px</span>
              </div>
            </div>
            <div class="acf7ic-field" style="margin-top:8px">
              <label>Alto de la barra</label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="progress_height" min="1" max="20" value="<?php echo intval($o['progress_height']??3); ?>" data-unit="px" />
                <span class="acf7ic-slider-val"><?php echo intval($o['progress_height']??3); ?>px</span>
              </div>
            </div>
            <div class="acf7ic-toggle-wrap" style="margin-top:10px">
              <div class="acf7ic-toggle-info">
                <strong>Animación shimmer</strong>
                <small>Efecto de brillo mientras carga</small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="progress_animation" value="1" <?php checked($o['progress_animation']??'1','1'); ?>><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div class="acf7ic-toggle-wrap" style="margin-top:4px">
              <div class="acf7ic-toggle-info">
                <strong>Efecto rayado animado (striped)</strong>
                <small>Rayas diagonales sobre el color de relleno</small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="progress_striped" value="1" <?php checked($o['progress_striped']??false); ?> data-toggle-show="#g-stripe-color"><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div id="g-stripe-color" style="<?php echo empty($o['progress_striped'])?'display:none':''; ?>;margin-top:6px">
              <div class="acf7ic-color-row">
                <label>Color de las rayas</label>
                <?php $scv = $o['progress_stripe_color']??'rgba(255,255,255,0.25)'; ?>
                <input type="color" class="acf7ic-color-input" name="progress_stripe_color" value="<?php echo esc_attr($scv); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($scv); ?>"></div>
              </div>
            </div>
          </div>

          <!-- ─── LISTA DE ARCHIVOS ─── -->
          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📋</span> Lista de archivos adjuntados</div>
            <?php $list_colors = [
              'list_item_bg'     => ['Fondo de cada ítem',      $o['list_item_bg']??'#F5F8FF'],
              'list_item_border' => ['Color del borde del ítem', $o['list_item_border']??'#D0DCE8'],
              'list_item_color'  => ['Color del nombre del archivo',$o['list_item_color']??'#020B31'],
            ];
            foreach ($list_colors as $name => [$label,$val]): ?>
            <div class="acf7ic-color-row">
              <label><?php echo $label; ?></label>
              <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
              <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
            </div>
            <?php endforeach; ?>
            <?php $list_nums = [
              'list_item_radius' => ['Radio de esquinas del ítem', $o['list_item_radius']??7, 0, 20, 'px'],
            ];
            foreach ($list_nums as $name => [$label,$val,$min,$max,$unit]): ?>
            <div class="acf7ic-field" style="margin-top:8px">
              <label><?php echo $label; ?></label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo $val; ?>" data-unit="<?php echo $unit; ?>" />
                <span class="acf7ic-slider-val"><?php echo $val.$unit; ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>


          <!-- ─── TIPOGRAFÍA DE TEXTOS ─── -->
          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🔤</span> Tipografía de textos</div>
            <div class="acf7ic-field-hint" style="margin-bottom:10px">Escribe el nombre de la fuente de <a href="https://fonts.google.com" target="_blank">Google Fonts</a> (ej: Roboto, Open Sans, Lato). Deja vacío para usar la fuente del tema.</div>
            <?php
            $typo_els = [
              'title'    => 'Título principal',
              'subtitle' => 'Subtítulo / Instrucción',
              'info'     => 'Info instrucciones',
              'sep'      => 'Separador de datos',
              'drag'     => 'Texto al arrastrar',
              'btn'      => 'Texto del botón',
              'list'     => 'Textos de la lista',
              'error'    => 'Textos de error',
            ];
            foreach ($typo_els as $el => $lbl): ?>
            <div class="acf7ic-typo-group">
              <div class="acf7ic-typo-group-label"><?php echo $lbl; ?></div>
              <div class="acf7ic-typo-fields">
                <div class="acf7ic-field">
                  <label>Fuente (Google Fonts)</label>
                  <input type="text" name="font_<?php echo $el; ?>" value="<?php echo esc_attr($o['font_'.$el]??''); ?>" placeholder="Ej: Roboto" />
                </div>
                <div class="acf7ic-field">
                  <label>Tamaño (px)</label>
                  <div class="acf7ic-slider-wrap">
                    <input type="range" class="acf7ic-slider" name="size_<?php echo $el; ?>" min="4" max="500" value="<?php echo intval($o['size_'.$el]??0); ?>" data-unit="px" />
                    <span class="acf7ic-slider-val"><?php echo intval($o['size_'.$el]??0) ?: 'auto'; ?></span>
                  </div>
                </div>
                <div class="acf7ic-field">
                  <label>Grosor</label>
                  <select name="weight_<?php echo $el; ?>">
                    <?php foreach([100=>'100 · Thin',200=>'200 · ExtraLight',300=>'300 · Light',400=>'400 · Normal',500=>'500 · Medium',600=>'600 · SemiBold',700=>'700 · Bold',800=>'800 · ExtraBold',900=>'900 · Black'] as $w=>$wl): ?>
                    <option value="<?php echo $w; ?>" <?php selected(intval($o['weight_'.$el]??400),$w); ?>><?php echo $wl; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="acf7ic-field">
                  <label>Estilo</label>
                  <select name="style_<?php echo $el; ?>">
                    <option value="normal"  <?php selected($o['style_'.$el]??'normal','normal'); ?>>Normal</option>
                    <option value="italic"  <?php selected($o['style_'.$el]??'','italic'); ?>>Italic</option>
                    <option value="oblique" <?php selected($o['style_'.$el]??'','oblique'); ?>>Oblique</option>
                  </select>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

        </div>

        <!-- ─── TAB ERRORES ─── -->
        <div class="acf7ic-tab-pane" data-pane="errors" style="display:none">

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">⚙️</span> Comportamiento de errores</div>
            <div class="acf7ic-field">
              <label>Posición donde aparecen los errores</label>
              <select name="err_position">
                <option value="below"  <?php selected($o['err_position']??'below','below'); ?>>↓ Debajo del campo</option>
                <option value="above"  <?php selected($o['err_position']??'','above'); ?>>↑ Encima del campo</option>
                <option value="inside" <?php selected($o['err_position']??'','inside'); ?>>⊙ Dentro del área de carga</option>
                <option value="float"  <?php selected($o['err_position']??'','float'); ?>>◱ Flotante (esquina inferior)</option>
              </select>
            </div>
            <div class="acf7ic-toggle-wrap">
              <div class="acf7ic-toggle-info">
                <strong>Auto-cerrar errores</strong>
                <small>Los errores desaparecen automáticamente</small>
              </div>
              <label class="acf7ic-toggle"><input type="checkbox" name="err_auto_close" value="1" <?php checked($o['err_auto_close']??false); ?> data-toggle-show="#auto-close-opts"><span class="acf7ic-toggle-slider"></span></label>
            </div>
            <div id="auto-close-opts" style="<?php echo empty($o['err_auto_close'])?'display:none':''; ?>margin-top:10px">
              <div class="acf7ic-field">
                <label>Segundos hasta cerrar</label>
                <input type="number" name="err_auto_close_secs" value="<?php echo intval($o['err_auto_close_secs']??5); ?>" min="1" max="30" />
              </div>
            </div>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🎨</span> Estilo del mensaje de error</div>
            <?php $err_colors = [
              'err_bg'          => ['Fondo del mensaje',     $o['err_bg']??'#FFECE6'],
              'err_color'       => ['Color del texto',       $o['err_color']??'#7A1A00'],
              'err_border'      => ['Color del borde',       $o['err_border']??'#FF3600'],
              'err_close_color' => ['Color del botón X',     $o['err_close_color']??'#7A1A00'],
            ];
            foreach ($err_colors as $name => [$label,$val]): ?>
            <div class="acf7ic-color-row">
              <label><?php echo $label; ?></label>
              <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
              <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
            </div>
            <?php endforeach; ?>
            <?php $err_nums = [
              'err_radius'    => ['Radio de las esquinas',  $o['err_radius']??8,    0, 20, 'px'],
              'err_text_size' => ['Tamaño del texto',        $o['err_text_size']??12, 9, 20, 'px'],
              'err_icon_size' => ['Tamaño del ícono ⚠️',    $o['err_icon_size']??16, 10, 32,'px'],
              'err_close_size' => ['Tamaño del botón ✕',       $o['err_close_size']??14, 8,  30,'px'],
            ];
            foreach ($err_nums as $name => [$label,$val,$min,$max,$unit]): ?>
            <div class="acf7ic-field" style="margin-top:8px">
              <label><?php echo $label; ?></label>
              <div class="acf7ic-slider-wrap">
                <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo intval($val); ?>" data-unit="<?php echo $unit; ?>" />
                <span class="acf7ic-slider-val"><?php echo intval($val).$unit; ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">📝</span> Mensajes de error personalizables</div>
            <div class="acf7ic-notice acf7ic-notice-info">
              <span>ℹ️</span>
              <span>Variables: <code class="acf7ic-code">{archivo}</code> <code class="acf7ic-code">{tipos}</code> <code class="acf7ic-code">{peso}</code> <code class="acf7ic-code">{maximo}</code> <code class="acf7ic-code">{minimo}</code></span>
            </div>
            <?php foreach ($err_msgs as $name => [$label,$default]): ?>
            <div class="acf7ic-field">
              <label><?php echo $label; ?></label>
              <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr($o[$name]??$default); ?>" />
            </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div><!-- /settings-form -->
      </div><!-- /options-body -->

      <!-- ─── BARRA GUARDAR (siempre visible, fuera del scroll) ─── -->
      <div class="acf7ic-save-bar">
        <button type="button" class="acf7ic-btn acf7ic-btn-save acf7ic-save-btn" data-action="acf7ic_save_global">
          💾 Guardar cambios
        </button>
        <span class="acf7ic-save-status"></span>
      </div>
    </div><!-- /options-panel -->


    <!-- ════ PANEL DERECHO: VISTA PREVIA ════ -->
    <div class="acf7ic-preview-panel">
      <div class="acf7ic-preview-header">
        <span>👁️</span>
        <h3>Vista Previa en Tiempo Real</h3>
        <span class="acf7ic-preview-badge">🔴 EN VIVO</span>
      </div>

      <!-- Widget en vivo -->
      <div id="acf7ic-live-preview"></div>

      <!-- Simulador de errores -->
      <div class="acf7ic-error-sim">
        <h4><span>⚠️</span> Simulador de Errores</h4>
        <p style="color:var(--txt2);font-size:12px;margin:0 0 8px">Selecciona un error para visualizar cómo se verá:</p>
        <select id="acf7ic-preview-error-sel">
          <option value="">— Seleccionar tipo de error —</option>
          <?php foreach ($err_msgs as $key => [$label,$_]): ?>
          <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
          <?php endforeach; ?>
        </select>
        <div class="acf7ic-error-preview-box"></div>
      </div>

      <div class="acf7ic-notice acf7ic-notice-info" style="margin-top:13px">
        💡 Los tags de CF7 y shortcodes están disponibles en el <a href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"><strong>Dashboard</strong></a>.
      </div>
    </div>

  </div><!-- /layout -->
</div><!-- /page -->
