=== Adjuntos CF7 - InforCom ===
Contributors: InforCom Soluciones Web
Tags: contact-form-7, file-upload, adjuntos, drag-drop, google-drive
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Plugin profesional de carga de archivos múltiples para Contact Form 7, con panel de configuración completo y vista previa en tiempo real.

== Descripción ==

Adjuntos CF7 - InforCom es un plugin avanzado que extiende Contact Form 7 con un campo de carga de archivos múltiples 100% configurable.

**Características principales:**
* Panel de administración propio con vista previa en tiempo real
* Config global + config individual por formulario
* Drag & Drop con barra de progreso
* Almacenamiento local y/o Google Drive
* Sistema de errores propio (neutraliza los de CF7)
* Historial de archivos subidos
* Notificaciones internas en el admin
* Auto-eliminación programada de archivos
* Exportar/Importar configuración en JSON
* Shortcode independiente de CF7
* Seguridad: validación de contenido real, .htaccess, tokens únicos

== Instalación ==

1. Sube la carpeta `adjuntos-cf7-inforcom` a `/wp-content/plugins/`
2. Activa el plugin desde el menú "Plugins" en WordPress
3. El asistente de configuración inicial se abrirá automáticamente
4. En Contact Form 7, usa el tag: `[acf7ic_upload* nombre-campo]`

== Uso ==

**Tag CF7:**
`[acf7ic_upload nombre-campo]`
`[acf7ic_upload* nombre-campo]` (requerido)

**Shortcode independiente:**
`[acf7ic_uploader form="ID" field="nombre" required="false"]`

== Changelog ==

= 1.0.0 =
* Versión inicial
* Panel de configuración global con vista previa en tiempo real
* Config por formulario
* Almacenamiento local + Google Drive
* Sistema de errores personalizable
* Historial y notificaciones internas
* Asistente de configuración inicial
* Exportar/Importar configuración

== Autor ==

InforCom Soluciones Web
https://www.inforcom.pe/plugins
