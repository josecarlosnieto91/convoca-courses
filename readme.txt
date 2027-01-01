=== Convoca Courses ===
Contributors: josecarlosnieto
Tags: courses, elearning, lessons, certificate, enrollment
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.26.23
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cursos online con módulos, lecciones, matrícula, progreso y certificado verificable.

== Description ==

Convoca Courses convierte cualquier WordPress en una plataforma de cursos sin atarse a un tema ni a
otro plugin: crea cursos con módulos y lecciones, matricula a las personas, guarda su progreso y emite
un certificado verificable por URL.

La única dependencia obligatoria es **Convoca Core**. Si además está activo Convoca Gateway, se puede
cobrar la matrícula; sin él, el curso es gratuito o se cobra fuera y se marca a mano.

**Incluido (gratis)**

* Cursos con módulos y lecciones ordenadas.
* Lecciones de texto, de adjunto y de PDF.
* Matrícula desde un formulario que funciona sin JavaScript (con o sin cobro).
* Progreso por persona y por curso, con porcentaje y desbloqueo secuencial opcional.
* Plazas opcionales con reserva atómica: dos personas no pueden coger la última a la vez.
* Certificado al completar el curso y verificación pública en `/verificar-curso/?codigo=...`.

**Cobro (opcional, con Convoca Gateway)**

* Si Convoca Gateway está activo, el curso con precio crea el pago y manda a la pasarela; la
  matrícula se activa al confirmarse el pago y se queda pendiente si el pago falla.
* Sin gateway, el curso es gratuito o se cobra fuera y se marca a mano.

**PRO**

* Registro inalterable de conexiones: accesos, entregas, exámenes y SCORM, con IP, navegador,
  cadena HMAC verificable y retención configurable (365 días por defecto).
* Paquetes SCORM 1.2 y SCORM 2004 4ª edición, alojados y servidos desde el propio sitio.
* Informes por alumno en PDF y CSV: progreso, notas, conexiones, SCORM y encuesta.
* Encuesta de calidad por curso, vinculada al alumno, con preguntas configurables y comentario.
* Lecciones de vídeo con URL firmada de corta duración contra un almacenamiento compatible con S3
  (Cloudflare R2, Backblaze B2, Wasabi, MinIO...) o con una URL externa.
* El vídeo no se aloja en el plugin: no hay transcodificación, ni DRM, ni bloqueo de descarga.

**Requisitos**

* WordPress 6.4 o superior.
* PHP 8.2 o superior.
* Convoca Core activo (aporta Dompdf, necesario para generar certificados e informes en PDF).

== Installation ==

1. Sube la carpeta `convoca-courses` a `/wp-content/plugins/` o instala el zip desde *Plugins → Añadir nuevo*.
2. Activa **Convoca Core** y después **Convoca Courses**.
3. Crea un curso en *Cursos → Añadir curso*, asígnale módulos y lecciones.
4. Publica una página con `[convoca_curso id="123"]` para la portada del curso y
   `[convoca_curso_leccion id="456"]` para cada lección.

== Frequently Asked Questions ==

= ¿Necesito Convoca Core? =

Sí. Es la única dependencia obligatoria: aporta utilidades, registro y el circuito de licencias. El
resto de plugins del ecosistema son opcionales.

= ¿Dónde se guarda el progreso? =

En una tabla propia (`{prefijo}convoca_course_progress`) con índice único por persona y lección. No se
usa `postmeta` porque el progreso se consulta constantemente y ahí sería un escaneo.

= ¿Qué pasa si se caduca la licencia PRO? =

No se borra nada. El texto, los adjuntos y los PDF siguen disponibles; el vídeo deja de ofrecerse
pasados 30 días de gracia.

= ¿Se puede usar sin JavaScript? =

Sí. La matrícula y el progreso se envían por `admin-post.php` con nonce y respuesta por redirección.
El JavaScript solo mejora la experiencia.

= ¿Los certificados se pueden falsificar? =

Cada certificado tiene un código único y una página pública de verificación. Un código inventado se
rechaza.

= ¿Se puede crear una matrícula desde el panel? =

No: «Añadir Matrícula» está oculto a propósito para no saltarse plazas, pagos y avisos. Las
matrículas se crean desde la ficha del curso (formulario público o matrícula sin cuenta) o por
WP-CLI, y se consultan en *Cursos → Matrículas* con una caja de solo lectura (curso, persona,
estado, importe, pago y certificado).

= ¿Qué queda en la base de datos al desinstalar? =

Se borran las entradas del módulo (cursos, módulos, lecciones, matrículas, exámenes, tareas y
convocatorias), sus diez tablas, sus opciones y sus capacidades. Se conservan a propósito:

* La tabla `{prefijo}convoca_course_access_log`, que es la prueba de accesos (quién entró, cuándo y a
  qué lección) y no debe destruirse al desinstalar.
* La opción `convoca_courses_access_log_anchor`, porque sin el ancla la cadena que queda tras una
  purga no se puede verificar.

Para borrar también el registro de accesos, elimina a mano la tabla
`{prefijo}convoca_course_access_log` y la opción `convoca_courses_access_log_anchor`. Si el sitio
marcó «Conservar los datos al desinstalar», no se borra nada.

== Screenshots ==

1. Portada del curso con progreso y contenido.
2. Índice de lecciones con lecciones bloqueadas.
3. Certificado en PDF.

== Changelog ==

= 0.3.2 =
* Corregido un defecto crítico: el tipo de contenido declaraba sus capacidades por entrada con capacidades globales (`read`, `convoca_manage_courses`), WordPress las metía en `$post_type_meta_caps` y el panel del sitio entero respondía 403 a todo el mundo, administrador incluido. Ahora van con nombre propio y un filtro `map_meta_cap` las traduce.
* Mismo arreglo en el tipo de contenido de convocatorias.
* Nueva prueba `MetaCapsTest`, que falla si esas tres capacidades vuelven a llamarse como una global.

= 0.3.1 =
* Las plantillas usaban las clases del módulo sin cualificar y la página moría con un error fatal.
* La entrega de una tarea se guardaba descuadrada (formatos de `$wpdb->insert()` fuera de orden).
* El detalle de la corrección no se veía al volver al examen.
* Los bloques de examen, tareas y notas salían sin estilos.
* Las capacidades se refrescan al actualizar; borrar un examen se lleva sus intentos y sus respuestas.

= 0.3.0 =
* Exámenes tipo test con banco de preguntas, intentos y corrección en servidor.
* Tareas con entrega de texto o fichero, plazo y estados.
* Libro de notas con pesos por examen y por tarea, y certificado que exige aprobado.
* Precio distinto para socios y capa PRO de organización (convocatorias, recordatorios, correo al grupo, banco compartido).

= 0.2.3 =
* Los oyentes del cobro usan los nombres de gancho nuevos de Convoca Gateway.

= 0.2.2 =
* Traducción completa al inglés (`en_US`).

= 0.2.0 =
* Cobro de la matrícula con Convoca Gateway (opcional).

= 0.1.0 =
* Primera versión: cursos, módulos, lecciones, matrícula, progreso, certificado y vídeo PRO.

El detalle línea a línea de cada versión está en `CHANGELOG.md`.
