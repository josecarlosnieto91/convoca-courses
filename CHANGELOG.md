## [0.26.24] — 2027-01-02

### Corregido

- **Correcciones del banco Convoca 2027 (fase 06)**

## [0.26.23] — 2026-12-22

### Corregido

- **H-010** — El código de acceso de 6 cifras no caduca nunca
- **H-011** — IDOR de resultados de examen por convoca_intento en intentos sin cuenta
- **H-012** — Los adjuntos de pago ya existentes no se migran tras actualizar: la migración es manual y nadie la llama
- **H-013** — Informes PDF en uploads público con nombre predecible y privacidad de material dependiente de un nginx no documentado
- **H-052** — El correo de desistimiento no llega al alumno y el aviso a la entidad sale sin curso
- **H-053** — Enviar una matrícula a la papelera no libera la plaza en la primitiva de Core
- **H-055** — La desinstalación deja opciones con datos personales y tokens de acceso; y borra el ancla del registro que conserva
- **H-057** — Roster incluye matrículas en papelera y los recordatorios y el correo de grupo escriben a bajas
- **H-166** — Textos legales y documentación no coinciden con defectos del código
- **H-167** — El .distignore no excluye artefactos de taller que sí entran en el ZIP con pack-plugin.py
- **H-168** — El escapado de comillas del CSV está roto (la celda no duplica las comillas)
- **H-170** — La confirmación de pago acepta el webhook si falta amount_cents o currency
- **H-171** — Dompdf no está declarado en composer.json ni en el vendor del repo

## [0.26.22] — 2026-12-17

### Corregido

- **Un slug inexistente en `/convoca_leccion/<slug>/` ya no acaba en la portada** (courses#103). En la
  demo, WordPress (con WPML delante) resolvía la petición como la página de inicio y su canonical
  respondía 301 a `/`. Al marcar el 404 se corta ese canonical (`redirect_canonical` → false): la URL
  desconocida responde 404; la de una lección publicada sigue redirigiendo 301 a su URL canónica.

## [0.26.21] — 2026-12-17

### Corregido

- **Enlaces a lecciones: la URL canónica y la redirección de la vieja** (courses#103). El permalink de
  una lección devuelve su URL propia (`/cursos/<curso>/leccion/<slug>/`) cuando existe; sin permalinks
  bonitos cae a la página que la publica con `#leccion-<id>` y solo como último recurso al curso. Una
  petición a `/convoca_leccion/<slug>/` de una lección publicada redirige 301 a esa URL; si el slug no
  es de ninguna lección publicada responde 404, nunca la portada.
- Arnés: `get_posts` atiende `name` y `post_status` y `home_url` une la ruta con barra como WordPress.

## [0.26.20] — 2026-12-17

### Corregido

- **Abrir el permalink de una lección devolvía la portada** (courses#103). `get_permalink()` de una
  `convoca_leccion` devolvía `/convoca_leccion/<slug>/`, una URL que el CPT (no público, no
  consultable) no sirve: WordPress caía en la portada. Ahora `post_type_link` devuelve la URL del
  curso de la lección (o la página que la publica) y cualquier petición a `/convoca_leccion/...`
  responde 404 en vez de la home. La URL propia `/cursos/<curso>/leccion/<slug>/` sigue igual.

## [0.26.19] — 2026-12-12

### Cambiado

- **Desinstalacion completa: paginas, versiones y cron**
- Se quedaban seis opciones de paginas y versiones de reescritura y el cron de purga de pruebas. La tabla de accesos se conserva a proposito (#89).

## [0.26.19] — 2026-12-12

### Cambiado

- **Desinstalacion completa: accesos, paginas y cron**
- Se quedaban seis opciones, la tabla de accesos y el cron de purga de pruebas.

## [0.26.18] — 2026-12-12

### Cambiado

- **El embudo y los meta de curso piden la capacidad del modulo**
- core#148: comprobaban edit_posts, primitiva del blog que el monitor ya no tiene. Corrige de paso el numero, que habia quedado por detras del ultimo tag.

## [0.26.12] — 2026-12-12

### Cambiado

- **El embudo y los meta de curso piden la capacidad del modulo**
- core#148: comprobaban edit_posts, primitiva que el monitor ya no tiene.

## [0.26.11] — 2026-12-12

### Cambiado

- **Capacidades propias por modulo: el monitor deja de necesitar las del blog**
- core#148: actividad, centro_turno y los CPT de cursos ya no usan capability_type post; el rol monitor_actividad pierde las ocho primitivas *_posts y las pantallas del modulo pasan a su capacidad real.

## [0.26.17] — 2026-12-11

### Corregido

- **Las páginas del área de alumnado se crean también al actualizar** (courses#102). `asegurar_pagina()`
  solo se llamaba desde `activate()`, así que un sitio ya instalado que se actualizaba por el camino
  normal se quedaba sin `/mis-cursos/` y el enlace del estado con sesión volvía al archivo. Ahora se
  aseguran una vez por versión en `init` —no en el arranque: `wp_insert_post()` necesita WordPress
  cargado— con su propia opción.

## [0.26.16] — 2026-12-11

### Corregido

- **La ficha del curso respeta la retícula del tema** (courses#101): la plantilla propia abre el
  `<main class="convoca-curso convoca-curso--propia">` sin el contenedor de singular y no había
  ninguna regla para `.convoca-curso`, así que a 1920 se pintaba con `left: 0` y ancho 1905. Ahora el
  contenedor tiene ancho de contenido y centrado, el título acota su tamaño y la portada no se sale
  (ancho del contenedor, alto máximo y recorte controlado).

### Pruebas

- `FichaCursoAnchoTest`: la regla del contenedor con tope de ancho y centrado, y la portada sin
  desbordes.

## [0.26.15] — 2026-12-11

### Añadido

- **«Mis cursos»: la página con los cursos de quien tiene la sesión abierta** (courses#100). Nuevo
  shortcode `[convoca_mis_cursos]` y página `mis-cursos` —la crea la activación, como la de acceso—.
  Una tarjeta por matrícula con su progreso («12 de 18 lecciones · 67 %»), su barra y la acción:
  «Continuar», más «Ver certificado» cuando lo tiene. Sin matrículas explica y lleva al catálogo; sin
  sesión invita a entrar.

### Corregido

- **«Ir a mis cursos» lleva a los cursos del alumno, no al archivo general** (courses#100). Esa página
  es el destino; si el sitio aún no la tiene, se cae al catálogo en vez de dejar un enlace muerto.
- **El sello anti-bot se gasta al aceptar el envío, no al validarlo** (core#143), en la matrícula y en
  el acceso al alumnado: corregir un dato y reenviar ya no se rechaza como reenvío.

### Pruebas

- Tres pruebas de «mis cursos» (sin sesión, con matrícula —y que el curso de otro no aparece— y sin
  matrículas).

## [0.26.14] — 2026-12-11

### Corregido

- **La sesión de alumnado deja de ser un callejón sin salida** (courses#98): con la sesión abierta se
  ven enlaces a **mis cursos** y a **Mi Área** (cuando Convoca Members está instalado), y «Cerrar
  sesión» pasa a ser una acción secundaria con el estilo del producto en vez del botón gris del
  escritorio. Al entrar con el código se aterriza en esta página, no en la portada.
- **El aviso de «Curso terminado» lleva el nombre y el correo del alumno** también en matrículas por
  identidad (courses#97): esas matrículas no guardan `_convoca_nombre` ni `_convoca_email`, y los
  avisos salían vacíos. Nuevo `Notifications::datos_alumno()` que resuelve la identidad cuando falta
  la meta.
- **El alumnado por identidad recibe el correo del certificado** (courses#99): se emitía el
  certificado y no salía ningún aviso porque la rama exigía usuario de WordPress. Ahora
  `certificate_issued()` acepta la identidad y envía por `send_to_alumno()`.

### Pruebas

- Cuatro pruebas nuevas: datos del alumno por identidad, aviso de cierre con nombre y correo,
  certificado para una identidad sin usuario y el estado con sesión con sus enlaces y su botón.

## [0.26.13] — 2026-12-10

### Corregido

- **La paleta de tokens vive en `:root`, no dentro de `.convoca-courses`.** Los formularios que se pintan
  fuera de ese contenedor —el acceso del alumnado, la matrícula— resolvían `var(--cc-border)` y
  `var(--cc-surface)` a vacío: los campos quedaban transparentes y sin borde, con el hueco de su altura pero
  invisibles. Comprobado en la página de acceso: rótulos y botones con estilo, campos en blanco sobre blanco.

## [0.26.12] — 2026-12-10

### Corregido

- **La página de acceso del alumnado se servía sin la hoja de estilos.** `has_shortcode_on_screen()` tenía la
  lista de shortcodes escrita a mano con tres; `[convoca_acceso]`, `[convoca_matricula]`, `[convoca_condiciones]`
  y `[convoca_encuesta_curso]` no estaban, así que esas páginas no cargaban `courses.css` y los campos salían
  con el formato del navegador. La lista se deriva ahora de las constantes `SHORTCODE` de cada clase, y una
  prueba recorre los siete para que no vuelva a quedarse uno fuera.
- **Estilos del formulario de acceso**: rótulos, campos, foco visible y el código en monoespaciado, con el
  mismo lenguaje visual que el formulario de matrícula.
- **Accesibilidad**: las etiquetas van ligadas a su campo (`for`/`id`). Antes el correo y el código compartían
  una etiqueta suelta que no nombraba a ninguno.

## [0.26.11] — 2026-12-09

### Añadido

- **Puente con la primitiva única de plazas (core#140).** `Plazas_Courses` traduce la matrícula al modelo
  común: reserva al dar de alta, confirma al quedar activa y libera al cancelar. Con el curso dado de alta
  en la tabla, `free_seats()` pasa a leer de ahí y deja de contar matrículas por su cuenta — dos modelos de
  aforo era justo lo que había que quitar.
- **Sin Core no cambia nada**: el puente no hace nada y el plugin sigue con su recuento de siempre.

### Nota

- La tabla se puebla con `Plazas_Courses::fijar_aforo()`; mientras un curso no esté dado de alta, todo
  sigue exactamente como antes.

## [0.26.10] — 2026-12-07

### Traducciones

- **Catálogo gettext al día.** El `.pot` se regenera con `wp i18n make-pot` contra la versión
  actual: las cadenas nuevas existen para quien traduce y las referencias apuntan a ficheros que
  están en el repositorio.

## [0.26.9] — 2026-12-07

### Seguridad

- **El secreto de S3 deja de cifrarse con la sal del sitio (#92).** Se hacía XOR con la sal persistente, y
  esa sal **está en la misma base de datos** que el secreto: un volcado la trae junto a él y el XOR se
  deshace con una línea. Peor: es la misma sal que firma las cookies de identidad. Ahora se usa el cifrador
  del núcleo, con la clave en `wp-config.php` — fuera de la base de datos.
  El formato viejo (`enc:` + XOR) se sigue leyendo para no dejar sin S3 a un sitio que ya lo tenía guardado.
  Un detalle que costó: el cifrador del núcleo también empieza por `enc:` (`enc:v1:…`), así que el orden de
  las comprobaciones es parte del arreglo.
- **El script de desarrollo no se ejecuta por web (#93).** El `.distignore` lo excluía del paquete, pero un
  despliegue por copia del repositorio lo dejaba accesible: creaba cursos, un suscriptor con contraseña
  conocida y escribía un `resultado.json` público. Ahora corta con 403 si no es CLI, la contraseña se genera
  en cada pasada y el informe va al temporal.

### Datos

- **La desinstalación ya no deja datos personales (#89).** Faltaban tres tipos de contenido (exámenes,
  tareas, convocatorias), las tablas de intentos, respuestas, entregas, identidades y certificados, las
  semillas de sesión `convoca_identidad_sesion_*` y la capacidad `convoca_grade_courses`. Y hacía lo
  contrario de lo que debe: **borraba** el registro de accesos, que el producto presenta como prueba. Ahora
  se conserva.

### Correctitud

- **El progreso de un alumno ya no se confunde con el de la cookie (#87).** `lecciones_hechas()` miraba la
  identidad de la cookie antes que la persona pedida, así que en el panel devolvía el progreso de quien
  administra.
- **Los ganchos de activación se registran después de comprobar Core (#88).** Antes, activar sin Core dejaba
  tablas y capacidades a medias sobre un plugin que no arranca.
- **El embudo cuenta sin traer los identificadores (#94).** `found_posts` con una fila, en vez de todos los
  IDs de matrícula a memoria por cada estado.

### Paquete

- **La librería del QR pasa a `require` (#91).** Estaba en `require-dev`, así que no viajaba en el paquete y
  el QR del certificado PRO fallaba en producción.

### Limpieza

- **Se retira el token docente (#95).** `token()`, `verificar()`, `firma()` y `url()`: un enlace firmado por
  curso que **nadie emitía** — ninguna ruta lo leía, ningún correo lo generaba, solo lo llamaban sus
  pruebas. Se queda `secreto_publico()`, que sí se usa. Si algún día hace falta corrección humana, se
  escribe otra vez con su caso de uso delante.

### Pruebas

919 pruebas. Catorce casos nuevos; ocho comprobados al revés.

## [0.26.8] — 2026-12-06

### Corregido

- **Abrir examen con identidad ya no gasta un intento por recarga (#81).** `Attempts::open()` pasa
  el `identidad_id` a `current()`; antes devolvía `null` y cada «Empezar» creaba un intento abierto.
- **Doble envío del examen corregido una sola vez (#82).** El cierre es un `UPDATE` condicional
  (`WHERE id = %d AND estado = 'abierto'`); solo la petición que lo gana corrige, inserta respuestas
  y dispara `convoca_courses_exam_submitted`.
- **La matrícula por identidad se deduplica dentro del cerrojo (#83).** Dos envíos simultáneos del
  mismo correo ya no crean dos matrículas con dos plazas y dos cobros.
- **El pago confirmado solo activa desde `pendiente`, y cuadra importe y moneda (#84).** Un webhook
  tardío no reabre una matrícula desistida; un importe o una divisa distintos no activan; el pago no
  se crea si el curso no está en euros, que es la única moneda que cobra la pasarela.
- **El certificado no se emite a matrículas sin acceso y la emisión va bajo cerrojo (#85).**
  `maybe_issue()` exige `activa` o `completada` y relee el código ya emitido dentro del cerrojo: dos
  pestañas ya no generan dos códigos válidos.
- **`Identidad::alta` devuelve la identidad existente si pierde la carrera del índice único (#86).**
  Antes devolvía 0 y el alumno veía «Ese correo no vale» con un correo válido.

## [0.26.7] — 2026-11-28

### Corregido

- **matrícula por identidad idempotente (#59)**: duplicado, convocatoria y plazas se comprueban dentro del mismo cerrojo por curso; dos envíos simultáneos dejan una sola matrícula. Cancelar y volver a matricular reactiva la misma matrícula y devuelve el acceso.
- **aforo de la convocatoria bajo cerrojo (#61)**: `Cohorts::open_for()` se evalúa con el cerrojo tomado, así que dos peticiones no leen «queda una plaza» a la vez. Prueba de cancelación/reactivación en integración.

## [0.26.6] — 2026-11-28

### Corregido

- **un curso de pago no se regala si falla la pasarela (#56)**: `needs_payment()` depende del precio, no de que el gateway esté activo; sin pasarela la matrícula queda pendiente y el formulario avisa, sin crear pago ni dar acceso. Precio 0 sigue entrando directo.
- **matrícula por identidad de un curso de pago (#55)**: `enroll_por_identidad()` aplica el precio general, guarda importe y motivo y deja la matrícula pendiente; no se envía el acceso hasta que esté activa. Pruebas de precio 0 (activa) y precio 25 (pendiente, importe guardado).

## [0.26.5] — 2026-11-28

### Corregido

- **el acta usa la nota por identidad (#60)**: `Gradebook::rows()` pasa la identidad del alumno a `for_user()`; el acta y su CSV dejan de calcular con `user_id = 0`.

## [0.26.4] — 2026-11-28

### Corregido

- **dos cursos de la misma identidad (#57)**: `find_por_identidad()` filtra también por curso en la consulta; ya no se queda con la primera matrícula de la persona y descarta la del curso abierto.

## [0.26.3] — 2026-11-28

### Corregido

- **el resumen de progreso usa la identidad (#58)**: con matrícula por correo y sin usuario WordPress, `Access::summary()` toma el progreso de `Progress::for_course_identidad()`; la portada y el listado dejan de mostrar 0 %.

## [0.26.2] — 2026-11-28

### Seguridad

- **CSV sin fórmulas (#62)**: una única función `Csv::celda()` neutraliza `=`, `+`, `-`, `@`, tabulador y retorno de carro al inicio; acta, export de acta e informes pasan por ella. El texto visible no cambia.

## [0.26.1] — 2026-11-28

### Corregido

- **cerrar sesión de identidad (#63)**: la página de acceso muestra «Cerrar sesión»; al usarlo se borra la cookie en cliente y se invalida en servidor con una semilla por identidad, así que la cookie anterior deja de valer. Prueba de que la cookie vieja ya no autentica.

## [0.26.0] — 2026-11-23

### Corregido

- **El correo al grupo llega al alumnado matriculado por correo (#52).** `Group_Email` mandaba a
  `user_id = 0` y el aviso se quedaba en el registro sin salir. Ahora pasa también la identidad y usa
  el mismo camino que los recordatorios: identidad → su correo, usuario → su cuenta.
- **El alumnado por identidad puede entregar tareas (#53).** El formulario de entrega exigía sesión de
  WordPress y la tabla de entregas no tenía identidad. Ahora:
  - `convoca_course_submissions` gana `identidad_id` y la clave única pasa a
    `(task_id, user_id, identidad_id)`: dos identidades pueden entregar la misma tarea sin pisarse.
  - `Task::submission()`, `deliver()` y `grades_by_task()` aceptan identidad, y la entrega queda ligada
    a su matrícula.
  - El formulario de tareas se abre con la sesión de identidad; el panel de entregas enseña nombre y
    correo de quien entregó, aunque no tenga cuenta.
  - La corrección avisa por `send_to_alumno()`: la nota llega a su correo.
  - La página de notas cuenta las tareas corregidas de las identidades en la nota final.

### Notas

- La actualización de la tabla es automática (versión de esquema 2.5.0): añade la columna y sustituye
  el índice antiguo. No borra ninguna entrega.

## [0.25.1] — 2026-11-23

### Corregido

- **#50 — los recordatorios atienden al alumnado matriculado por identidad.** `Reminders` usaba el
  `user_id` de la matrícula, que es `0` en las matrículas por correo: el aviso no salía, `mark_sent()`
  no se ejecutaba y cada pasada apuntaba otra entrada «sin correo» en
  `convoca_courses_pending_notices` (71 en un sitio, una por aviso y día). Ahora el recordatorio de
  inactividad mide la actividad por `identidad_id`, el de examen consulta los intentos de la
  identidad y el envío sale por su correo; el registro de enviados usa una clave distinta para
  usuarios (`9:3:inactividad`) y para identidades (`i7:3:inactividad`), para que el aviso de una
  persona no apague el de las demás.
- **Un aviso sin destinatario ya no se encola.** `Notifications::send( 0, … )` no puede salir nunca;
  ahora deja un `WARNING` en el registro y no añade basura a la cola de pendientes.
- Una fila del alumnado sin usuario ni identidad se salta: no hay a quién avisar.

## [0.25.0] — 2026-11-12

### Cambiado

- **Functions PRO: registro de conexiones, SCORM, informes y encuesta**
- Registro encadenado por HMAC, paquetes SCORM 1.2/2004, informes PDF/CSV y encuesta por curso.

## [0.24.6] — 2026-11-11

### Corregido

- **#49 — la ficha del curso se sirve con el documento del tema FSE.** `templates/curso-completo.php`
  usa el andamiaje compartido `Documento_FSE` cuando el tema es de bloques: cabecera, pie, `wp_head()`
  y `wp_footer()`; en temas clásicos sigue con `get_header()` / `get_footer()`. Se acaban las dos
  deprecaciones por vista y la ficha recupera la cabecera y el pie del tema.
- La lección usa el mismo helper, sin duplicar el andamiaje.

## [0.24.5] — 2026-11-09

### Seguridad

- El acceso del alumnado incorpora **honeypot y trampa de tiempo** de Convoca Core: un bot que rellena
  el campo oculto o envía en menos de 3 segundos recibe 400 antes de crear identidad o enviar código.
  Sin sello no se bloquea (página cacheada); el límite por IP sigue detrás.

## [0.24.4] — 2026-11-09

### Seguridad

- El acceso público del alumnado limita a **20 intentos cada 10 minutos** por IP y acción antes de
  dar de alta la identidad o enviar un código. Sin límite se podía tantear el código o usar la web
  para inundar de correos una dirección.
- El stub del núcleo declara `check_rate_limit()` para que PHPStan analice la llamada real.

## [0.24.3] — 2026-11-08

### Añadido

- **catálogo en inglés completo**: las 229 cadenas que faltaban, traducidas (412/412). Incluye la
  información legal de desistimiento, las pantallas de examen, la corrección de tareas y los ajustes del
  curso. Los marcadores (`%s`, `%d`, `%1$s`, `{{nombre}}`) se conservan tal cual.

### Corregido

- **el catálogo no se podía cargar**: las 412 entradas llevaban `msgctxt "convoca-courses"`, y WordPress
  busca por `msgid` sin contexto: la traducción estaba escrita pero no se aplicaba. Se han quitado los
  `msgctxt` que solo repetían el dominio y recompilado el `.mo`.
- **184 entradas marcadas `fuzzy`** por una fusión anterior: se han revisado y desmarcado; `.mo`
  recompilado con 412 mensajes.

Compatible con WPML, Polylang y Loco Translate: `msgid` sin contexto, dominio `convoca-courses` en las
259 llamadas, `.pot` regenerado y `load_plugin_textdomain` activo.

## [0.24.2] — 2026-11-08

### Corregido

- **las fechas se leen en la zona del sitio** (#47): `current_time( 'timestamp' )` devolvía la hora local
  como si fuera UTC y `strtotime()` interpretaba en UTC, así que una ventana que cierra a las 23:59 se
  cerraba una o dos horas antes según la estación. Pasa a `Fechas::a_timestamp()` (con `wp_timezone()`) y
  `Fechas::ahora()` (`time()`, con filtro `convoca_courses_ahora` para las pruebas). Ocho pruebas nuevas,
  incluidas las dos estaciones en Madrid.

## [0.24.1] — 2026-11-04

### Corregido

- **La plantilla llamaba a `Curso_View` sin su espacio de nombres.** Las plantillas se incluyen en el
  ámbito global, así que en cuanto se encendió la ficha propia en producción las dos URLs de curso
  devolvieron **500** (`Class "Curso_View" not found`). Ahora va con el nombre completo y hay una
  prueba que lo vigila (el defecto no se ve en las pruebas de la vista, solo al pintar la plantilla).

## [0.24.0] — 2026-11-04

### Añadido

- **La ficha del curso se compone desde sus relaciones.** El curso ya no necesita llevar la estructura
  escrita en el contenido: `Curso_View` junta portada y matrícula, programa en acordeón, actividades y
  evaluación a partir de los módulos, lecciones, tareas y exámenes ya vinculados. La plantilla propia
  pinta lo editorial con `the_content()` y deja la estructura a la vista.
- **Acordeón nativo** (`<details>/<summary>`, sin JavaScript) por módulo, con estado por lección
  (completada, pendiente, bloqueada), número, duración y barra de progreso. Se abre el módulo de la
  primera lección pendiente.
- **El examen se coloca donde toca**: dentro de su módulo si tiene `modulo_id`, al final del curso si es
  del curso. Se resuelve por `curso_id`, no por un id pegado en el contenido.
- **`[convoca_curso_completo]`**: la misma composición como shortcode, para reutilizarla en una landing
  o un patrón sin duplicarla.

### Pruebas

- `CursoViewTest` (6 casos): curso inexistente, orden de las secciones, examen en su módulo, curso sin
  módulos, tareas presentes y ausentes.

## [0.23.14] — 2026-11-02

### Cambiado

- **la lista de cursos para los desplegables sale de un solo sitio**: estaba duplicada, con el
  mismo cuerpo y la misma consulta, en `class-admin-fields.php` y `class-admin-examen.php`.
  Ahora es `CPT_Curso::opciones()`. Tres pruebas nuevas: el marcador, los cursos y que ninguna
  pantalla recupere su copia.

## [0.23.13] — 2026-11-02

### Cambiado

- **`chillerlan/php-qrcode` deja de viajar en este plugin**: la sirve Core (2.3.55)
  desde su propio autoloader. El QR se sigue generando igual (la llamada no cambia);
  se evita llevar la misma librería de 548 KB tres veces en el mismo sitio.
  Queda en `require-dev` para que PHPStan y las pruebas la resuelvan, y el empaquetado
  (`composer install --no-dev`) no la incluye.

## [0.23.12] — 2026-11-01

### Corregido

- **requisito real de PHP**: la ficha declaraba 8.1 pero `chillerlan/php-qrcode 6.0.1` exige `^8.2`.
  Se declara el suelo real (8.2) en cabecera, readme y composer. Comprobado
  con `composer why-not php 8.1`.

## [0.23.11] — 2026-11-01

### Cambiado

- **restaurar una matricula antigua la deja publicada**

## [0.23.10] — 2026-11-01

### Cambiado

- **el certificado que ya se emite, el titulo sin duplicar y las matriculas por identidad en el listado**

## [0.23.9] — 2026-11-01

### Cambiado

- **la fecha del certificado, dentro de la hoja**

## [0.23.8] — 2026-11-01

### Cambiado

- **certificado con la banda uva (diseño B3c)**

## [0.23.7] — 2026-10-31

### Cambiado

- **matricula restaurada en publish**

## [0.23.6] — 2026-10-31

### Cambiado

- **restaurar la matricula de la papelera**

## [0.23.5] — 2026-10-31

### Cambiado

- **fin del bucle del enlace usado**

## [0.23.4] — 2026-10-31

### Cambiado

- **matricula sin pedir datos al socio**

## [0.23.3] — 2026-10-31

### Cambiado

- **titulo del documento en la leccion**

## [0.23.2] — 2026-10-31

### Cambiado

- **leccion con documento html propio y h1**

## [0.23.1] — 2026-10-31

### Cambiado

- **ficha sin duplicado en pagina singular**

## [0.23.0] — 2026-10-31

### Cambiado

- **ocho issues del circuito: examen, certificado, matricula y theme**

## [0.22.0] — 2026-10-31

### Cambiado

- **certificado con identidad del tema y una pagina**

## [0.21.3] — 2026-10-31

### Cambiado

- **respuestas privadas y nonce 403**

## [0.21.2] — 2026-10-31

### Cambiado

- **certificado centrado y QR en el PDF**

## [0.21.1] — 2026-10-31

### Cambiado

- **QR como fichero en el PDF**

## [0.21.0] — 2026-10-31

### Cambiado

- **examen sin cuenta, enlace de acceso y certificado**

## [0.20.2] — 2026-10-31

### Cambiado

- **volver a la pagina del formulario**

## [0.20.1] — 2026-10-31

### Cambiado

- **handlers del alumnado sin sesion**

## [0.20.0] — 2026-10-31

### Cambiado

- **acceso sin cuenta y estilos del formulario**

## [0.19.3] — 2026-10-30

### Cambiado

- **el informe lee la clave real del curso**

## [0.19.2] — 2026-10-30

### Cambiado

- **pantalla del embudo**

## [0.19.1] — 2026-10-29

### Cambiado

- **aviso de cierre al correo que decida la entidad**

## [0.19.0] — 2026-10-29

### Cambiado

- **embudo de matricula a pago**

## [0.18.3] — 2026-10-29

### Cambiado

- **etiquetas asociadas en el formulario**

## [0.18.2] — 2026-10-29

### Cambiado

- **oyente de la devolucion del gateway**

## [0.18.1] — 2026-10-29

### Corregido

- **el desistimiento no cortaba el acceso del alumnado sin cuenta**: `Enrollment::find_por_identidad()`
  devolvía la matrícula aunque estuviera `cancelada`, así que el curso y el examen seguían abiertos después
  de desistir. Ahora acepta `$solo_con_acceso` y la puerta del curso, el examen y el certificado lo exigen.
  Medido en la demo: sin el arreglo, `con_acceso_despues=3476`; con él, `0`.

## [0.18.0] — 2026-10-29

### Añadido

- **desistimiento sin cuenta**: enlace firmado en el correo de confirmación, con caducidad y de un solo uso
  efectivo (al cancelar la matrícula deja de estar disponible). Página `[convoca_desistir]`, creada al instalar.
- **el acceso se corta al pedir el desistimiento**, no al ejecutar la devolución: la matrícula pasa a
  `cancelada` en el mismo acto, que es lo que consulta la puerta de acceso.
- **prueba archivada**: fecha, IP, navegador y el texto declarado, en `_convoca_desistimiento_prueba`.
- **avisos**: a la entidad (para que devuelva) y al alumno (justificante de la solicitud).
- **no se ofrece a quien renunció al 103.m**: si consta la renuncia, la matrícula no admite desistimiento.

La devolución del dinero **no** se hace aquí: se ejecuta en el gateway (`convoca-gateway#13`).

## [0.17.0] — 2026-10-29

### Añadido

- **factura en la matrícula**: casilla opcional «Necesito factura» con NIF, razón social y dirección fiscal. Si
  se marca, el servidor exige NIF y razón social, y el pago los lleva (`payer_nif`, `payer_business`,
  `payer_address`) para que el recibo los imprima.
- **el pagador sale de la identidad** cuando no hay usuario de WordPress: sin esto el recibo se emitía sin
  destinatario en el recorrido sin cuenta.
- **el recibo va en el correo de confirmación**, así se descarga sin entrar en WordPress.
- **mayores de 14 años**: casilla obligatoria en la matrícula, con constancia en `_convoca_mayor_14`.
- **datos estructurados `Course`** (JSON-LD): nombre, descripción, entidad con su NIF, precio y moneda.
- **`Notifications::send_to_identidad()`**: los avisos al alumnado sin cuenta ya no necesitan `user_id`.

## [0.16.2] — 2026-10-29

### Corregido

- **la confirmación del art. 98.7 ya no sale por `wp_mail()` directo**: va por `Convoca\Core\Mailer`, con la
  identidad visual y el remitente del núcleo, la copia a la asociación y el registro. Si el núcleo no está o el
  envío falla, **el aviso no se pierde**: queda apuntado con su correo para reenviarlo, y `confirmacion_enviada`
  no se marca. El enlace de acceso del alumnado (`Identidad_Acceso::enviar()`) pasa por el mismo camino.
- Un aviso que no se ha podido enviar a alguien **sin cuenta** ya se puede apuntar: `record_pending_email()`
  guarda el correo, no un `user_id` que no existe.

### Añadido

- **texto de fábrica de la renuncia con versión** (`Condiciones::TEXTO_RENUNCIA_VERSION`, 2026-10-29), revisado
  contra el TRLGDCU. Ya no nombra a una entidad concreta: usa la de *Ajustes → Entidad* o «la entidad».
- La prueba registra la **versión del texto** que se mostró; si la entidad lo cambia, pasa a `propia-<fecha>`.
- **Aviso en Ajustes**: el texto de fábrica está revisado y, si se cambia, el redactado pasa a ser
  responsabilidad de la entidad, con la fecha del último cambio.

## [0.16.1] — 2026-10-29

### Cambiado

- La ficha del curso ofrece **matrícula sin cuenta**: en lugar de «Inicia sesión para matricularte», pinta el
  formulario de matrícula (correo y nombre, y el pago si es de pago) y deja el enlace de sesión como salida
  para quien ya tenga cuenta. Sin esto, la casilla de renuncia no llegaba a verse nunca en producción.

## [0.16.0] — 2026-10-29

### Añadido

- **la prueba del consentimiento se guarda aparte**, en su propia tabla (`convoca_consent_pruebas`): sobrevive
  al borrado de la matrícula y se conserva **cinco años** desde la aceptación (art. 1964.2 del Código Civil;
  art. 6.1.f y 17.3.e del RGPD). Una tarea diaria purga lo que vence.
- **confirmación en soporte duradero** (art. 98.7 TRLGDCU): al matricularse sale un correo con el curso, el
  importe, el texto literal aceptado y cómo desistir. Es la tercera condición del art. 103.m: sin esa
  confirmación, la renuncia no opera aunque la casilla esté marcada.
- **registro propio de certificados** (`convoca_certificados`): la validación por código ya no depende de la
  matrícula, así que un certificado sigue siendo válido aunque la persona se dé de baja. Los certificados no
  se revocan.
- texto de la casilla revisado: cita el art. 103.m, acota la pérdida al contenido digital, declara la casilla
  opcional, nombra la confirmación por correo y el registro de la aceptación.

### Cambiado

- `Condiciones::registrar_aceptacion()` recibe curso y correo y devuelve el identificador de la prueba archivada.
- `Certificate::data()` lee primero del registro propio y usa la matrícula solo como respaldo para los
  certificados emitidos antes de esta versión.

## [0.15.0] — 2026-10-29

### Añadido

- **prueba del consentimiento** (art. 103.m TRLGDCU): al matricularse se archiva el texto exacto del
  consentimiento (`_convoca_consentimiento_texto`) y, si se marcó la renuncia, el texto literal de la casilla
  con su huella `sha256`, la fecha en ISO-8601, la IP, el navegador (255 caracteres), el ámbito
  (`contenido_digital`) y la versión del plugin en `_convoca_renuncia_prueba`. Antes solo se guardaba la fecha
  y un `1`, así que no se podía demostrar qué se leyó.
- **texto de la casilla editable** en *Cursos → Ajustes* (`convoca_courses_renuncia_texto`), con redacción de
  fábrica revisada: pierde el derecho al consumir, solo contenido digital, casilla opcional y alternativa real.
- **ámbito por curso**: nueva casilla «Curso 100 % digital» en la ficha del curso, apagada por defecto. La
  renuncia solo se ofrece cuando la instalación la activa **y** el curso es digital; en cursos con directos,
  tutorías o material físico la casilla no aparece, y una renuncia enviada a mano se descarta. La excepción no
  cubre esa parte, que sigue siendo reembolsable.
- 17 pruebas nuevas entre `CondicionesPruebaTest` y `RenunciaAmbitoTest`.

## [0.14.0] — 2026-10-29

### Añadido

- **casilla de consentimiento en la matrícula**: obligatoria, con texto editable por instalación. Sin marcarla
  no hay matrícula, y se guarda la fecha en `_convoca_consentimiento`.
- **renuncia expresa al desistimiento**, apagada por defecto: si la entidad la activa, aparece como casilla
  **separada** y se guarda `_convoca_renuncia_desistimiento`. Es el consentimiento previo y expreso que exige
  el art. 103.m; sin él, los 14 días se respetan completos.
- Documentación del recorrido sin cuenta en `docs/alumnado-sin-cuenta.md` y los shortcodes nuevos en el README.

## [0.13.1] — 2026-10-29

### Corregido

- **`Attempts::decode()` no devolvía `identidad_id`**, así que al enviar un examen sin cuenta el intento
  parecía ajeno («Este intento no es tuyo»). Lo destapó la prueba de extremo a extremo.

## [0.13.0] — 2026-10-29

### Añadido

- **examen por identidad**: `Attempts::open()`, `submit()`, `current()`, `count_for()` y `best_by_exam()` aceptan
  `$identidad_id`. La puerta del examen para quien no tiene cuenta es tener matrícula en el curso.
- **certificado por identidad**: `Certificate::maybe_issue()` y `data()` resuelven el nombre y el progreso por
  identidad, y la emisión al aprobar sale del intento, no del usuario. `Progress::for_course_identidad()` y
  `Gradebook::for_user( ..., $identidad_id )`.

### Nota

- Todo es aditivo: sin `$identidad_id` el comportamiento es exactamente el de antes, así que las matrículas con
  usuario de WordPress no cambian.

## [0.12.2] — 2026-10-29

### Corregido

- **al matricularse se envía el acceso**. La prueba de extremo a extremo lo destapó: el alumno quedaba
  matriculado y sin recibir nada, y tenía que descubrir por su cuenta que había un formulario para pedir el
  enlace. Ahora `[convoca_matricula]` emite y envía el enlace y el código en el mismo paso.

## [0.12.1] — 2026-10-29

### Corregido

- **la migración de índices no borraba el índice viejo**. `dbDelta` crea el índice nuevo antes de que corra la
  migración, y la comprobación daba por buena la migración con los dos índices en pie. Con
  `user_lesson (user_id, lesson_id)` todavía activo, la segunda identidad que completara la misma lección habría
  chocado contra `user_id = 0`: justo el problema que la migración venía a resolver.
- Ahora el índice viejo se borra siempre que exista y el nuevo se añade solo si falta. Se fuerza la
  re-ejecución subiendo la versión de esquema a 2.2.1.

## [0.12.0] — 2026-10-29

### Añadido

- **progreso por identidad**: `Progress::complete_identidad()`, `is_completed_identidad()` y
  `completed_lesson_ids_identidad()`. El alumnado sin cuenta de WordPress ya no depende de `user_id`.

### Cambiado (esquema)

- `convoca_course_progress` y `convoca_course_attempts` ganan `identidad_id`.
- Los índices únicos pasan a `quien_lesson (user_id, identidad_id, lesson_id)` e
  `intento_identidad (exam_id, user_id, identidad_id, intento)`. Sin eso, todas las identidades comparten
  `user_id = 0` y la segunda no puede completar la misma lección ni repetir un examen.
- La migración es explícita (`Installer::migrar_indices_identidad()`): `dbDelta` añade columnas pero no cambia
  índices. Se ejecuta sola al actualizar y deja `identidad_id = 0` en todo lo existente.

## [0.11.0] — 2026-10-29

### Añadido

- **matrícula sin cuenta de WordPress**: `[convoca_matricula course="123"]` pide correo y nombre, crea la
  identidad y matricula. La matrícula guarda `_convoca_identidad_id`. No se crea ningún `WP_User`.
- Al **confirmar el pago**, la identidad queda marcada como verificada: pagar ya demuestra que el correo es
  bueno y no hay que pedir nada más.

### Nota

- Las matrículas anteriores siguen con su usuario de WordPress y no se migran. `Enrollment::enroll()` acepta
  `user_id = 0` solo cuando llega una identidad, así que ninguna llamada antigua cambia de comportamiento.

## [0.10.0] — 2026-10-29

### Añadido

- **identidad propia del alumnado, sin usuario de WordPress**: tabla `convoca_identidades` con el correo como
  clave, alta al confirmar el pago, enlace de un solo uso y **código de 6 cifras** como respaldo. El acceso se
  pide con `[convoca_acceso]`. No se crea ningún `WP_User` ni se toca `wp_users`.
- **texto de las condiciones editable por instalación**: en Ajustes se puede escribir el texto propio, que
  sustituye al de fábrica; los marcadores `{{nombre}}`, `{{nif}}`, `{{email_desistimiento}}`, `{{direccion}}` y
  `{{telefono}}` se siguen rellenando solos.

### Nota

- Las matrículas anteriores siguen con su usuario de WordPress: **no se migran** (decisión de JC del 29/10).
  La identidad propia atiende solo a las nuevas.

## [0.9.0] — 2026-10-29

### Añadido

- **plantilla propia de la ficha del curso**, apagada por defecto. Un tema puede seguir pintando el curso como
  hasta ahora; cuando lo pinta como una entrada cualquiera —sin matrícula, sin programa y sin botón de
  empezar—, se activa en **Cursos → Ajustes → Ficha del curso** y el plugin usa la suya. El cuerpo lo sigue
  pintando `[convoca_curso]`, así que no hay dos versiones de la misma lógica.
- El tema puede sustituirla con `convoca-curso.php` o `single-convoca_curso.php`.

## [0.8.0] — 2026-10-29

### Añadido

- **tareas tipo test con nota automática**. En el editor de la tarea hay un selector «Examen que la corrige»:
  si se elige uno, la nota de la tarea sale del examen —nadie corrige a mano— y entra en el acta y en la nota
  final con el peso que ya tuviera la tarea. Sin examen sigue funcionando la corrección manual, así que las
  tareas antiguas no cambian.

## [0.7.0] — 2026-10-29

### Añadido

- **datos de la entidad en Ajustes**: nombre o razón social, NIF/CIF, correo de desistimiento, dirección y
  teléfono. Los rellena **cada organización que instale el plugin**; no hay ni un dato escrito en el código.
- **`[convoca_condiciones]`**: publica las condiciones de venta con esos datos ya puestos. Mientras falte el
  nombre, el NIF o el correo de desistimiento, no se publica nada a los visitantes y el administrador ve el
  aviso con lo que falta.
- Plantilla en `templates/condiciones.md` con los marcadores `{{nombre}}`, `{{nif}}`,
  `{{email_desistimiento}}`, `{{direccion}}` y `{{telefono}}`.

## [0.6.2] — 2026-10-29

### Añadido

- **el recibo del pago lleva el nombre de quien paga**. Courses engancha
  `convoca_gateway_receipt_payer_name` y lo resuelve desde la matrícula: primero la ficha de socio y, si no
  la hay, el nombre del usuario. Sin datos nuevos y sin tocar Gateway.

## [0.6.1] — 2026-10-29

### Añadido

- **enlace firmado para el profesorado, sin cuenta de WordPress**: `Profesorado::token()` / `verificar()`
  con HMAC-SHA256, caducidad de 48 horas y comparación en tiempo constante. La corrección sigue siendo
  automática —el examen es tipo test y la nota se calcula sola—; esta pieza deja preparado el acceso por
  correo para cuando haga falta que una persona corrija, sin abrir cuentas.

## [0.6.0] — 2026-10-29

### Añadido

- **la matrícula se vincula a la ficha de socio por correo**. Si el correo de la persona coincide con el de
  una ficha de Members, la matrícula guarda `_convoca_member_id`. No crea fichas ni modifica datos de
  Members: solo deja el vínculo para que el área del socio pueda listar sus cursos
  (`Socio::cursos_de_socio()`).
- **borrador de condiciones de venta y desistimiento** en `docs/condiciones-venta-cursos.md`, **sin
  publicar**: recoge los 14 días, la excepción por consumo inmediato y los datos que faltan por decidir.

## [0.5.1] — 2026-10-29

### Añadido

- **el orden de las opciones cambia en cada intento**. Antes era fijo: con dos capturas de pantalla el
  examen quedaba resuelto. El orden es determinista por intento y pregunta, así que recargar no mueve las
  opciones, pero el intento siguiente las presenta de otra forma. El valor enviado sigue siendo el índice
  real de la opción: la corrección no cambia.

### Nota

- La aleatorización de **preguntas**, el **banco ampliado** (`Quiz::pick` sobre las candidatas), el
  **límite de tiempo** con su aviso y la **nota y fecha en el certificado** ya existían en el código. Lo que
  faltaba era el orden de las opciones.

## [0.5.0] — 2026-10-29

### Añadido

- **el material del curso deja de servirse por URL directa**. Los adjuntos se enlazan por un endpoint
  (`/convoca-material/<adjunto>/<lección>/`) que comprueba el acceso en cada petición, y el fichero se mueve
  a `uploads/convoca-privado/`, que el servidor web no sirve.
- **material público o privado por curso**: por defecto es privado si el curso se vende y público si es
  gratuito; el curso puede forzarlo con `_convoca_material_publico`.

### Seguridad

- Sin sesión, el endpoint responde **403**; sin matrícula también. Con matrícula activa, el fichero se
  descarga con `Content-Disposition: attachment` y `nosniff`.
- El fichero movido deja de estar en su ruta antigua: la URL que circulaba antes responde **404**.

## [0.4.2] — 2026-10-29

### Corregido

- **la página del examen escribía un aviso de PHP para cualquiera con sesión y sin matrícula**:
  `templates/examen.php` usa `$manage` y `Exam_View::data()` no la entregaba. Mismo descuido que #13, en otra
  plantilla.
- **el profesorado sin matrícula veía «necesitas matricularte»** en vez de poder previsualizar el examen,
  porque `$manage` siempre llegaba nulo.

### Añadido

- El test de contrato de plantillas deja de mirar solo la portada: recorre `curso`, `lecciones`, `leccion`,
  `notas`, `examen` y `tareas`, comparando lo que cada una documenta con lo que recibe su proveedor.

## [0.4.1] — 2026-10-28

### Corregido

- **la portada del curso escribía un aviso de PHP por cada visita de cada persona matriculada**:
  `$receipt_url` se calculaba en `render_course()` y no se pasaba a la plantilla, que la usa. El refactor
  que partió `course()` la dejó fuera del array.
- **el enlace «Ver el recibo del pago» no se pintaba nunca**: con la variable sin definir, la comparación
  contra cadena vacía siempre daba verdadero y el bloque nunca salía.

### Añadido

- Test de contrato entre la plantilla y el shortcode: las variables que `curso.php` documenta en su `@var`
  tienen que ser las que recibe, y la plantilla se renderiza comprobando que no hay ningún aviso.

## [0.4.0] — 2026-10-28

### Añadido

- **vínculo lección → página anotado al guardar**: al guardar una página se extraen sus
  `[convoca_curso_leccion id="N"]` y se anota `_convoca_pagina_id` en cada lección. Editar la página
  quitando un shortcode borra el vínculo de esa lección; despublicarla los limpia todos. El contenido
  anterior a este cambio sigue resolviéndose leyendo el contenido, como respaldo.
- **URL propia de lección**: `/cursos/<curso>/leccion/<slug>/`. Una lección bloqueada redirige al curso y
  un slug inexistente responde 404. Sin permalinks, todo sigue funcionando por la página.

## [0.3.6] — 2026-10-28

### Corregido

- **el resolvedor de enlaces de lección tenía tope de 20 páginas y fallaba en silencio**: contaba páginas
  del sitio, no del curso, y la búsqueda también se llevaba `[convoca_curso_lecciones]` (el índice), que
  gastaba plaza antes de descartarse. Un curso de 18 lecciones dejaba el presupuesto a una.
- **una sola consulta por petición**: el mapa lección → página se construye una vez y se reutiliza. Antes
  era una consulta por lección, y en frío una lectura `LIKE` sobre `wp_posts` cada vez.
- **aviso cuando falta la página**: quien puede editar el curso ve la marca «sin página» en la fila, en vez
  de un título sin enlace que nadie entiende.

## [0.3.5] — 2026-10-28

### Corregido

- **aprobar el examen no emitía el certificado**. Completar las lecciones pide el certificado cuando
  todavía no hay nota; después del examen nadie volvía a preguntar, así que el curso quedaba con el
  progreso al 100 %, la matrícula completada y el código del certificado vacío para siempre.
- El gancho `convoca_courses_exam_submitted` pasa a tener oyente: cuando el intento sale aprobado se
  vuelve a pedir la emisión por la matrícula. `maybe_issue()` ya comprueba progreso, nota mínima y
  devuelve el código existente, así que llamarlo de más no emite duplicados ni certifica a quien no
  ha aprobado.

## [0.3.4] — 2026-10-28

### Corregido

- **la portada del curso ya no puede desbordar la pila**: si `[convoca_curso]` aparecía dentro del propio
  curso, `the_content` volvía a ejecutar el shortcode sin tope y la petición moría por recursión. Ahora la
  guarda de reentrada corta la segunda llamada y ese shortcode se retira del contenido antes de expandirlo.
- **el temario sale en orden**: módulos y lecciones se ordenaban por su metadato de pertenencia, que vale
  el mismo id en todas las filas y no ordena nada. Pasan a ordenarse por `menu_order`.
- **el índice enlaza las lecciones**: cada lección accesible es un enlace a la página que la publica, con su
  ancla. Las bloqueadas siguen sin enlace, y si no hay página con el shortcode el título va sin enlace en
  vez de apuntar a ninguna parte.

## [0.3.3] — 2026-10-26

### Cambiado

- **campos de administracion y tipos de evaluacion**
- Los campos numericos no aceptan negativos.

# Changelog

Todas las versiones de Convoca Courses. El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el proyecto usa [Versionado Semántico](https://semver.org/lang/es/).

## [0.3.2] — 2026-10-22

**El módulo dejaba el panel del sitio sin acceso, administrador incluido.** Defecto crítico, encontrado
probando la demo con un navegador de verdad y medido con el módulo activo y desactivado.

### Corregido

- **Las tres capacidades por entrada del tipo de contenido se declaraban con capacidades globales**
  (`'read_post' => 'read'`, `'edit_post' => 'convoca_manage_courses'`, `'delete_post' => …`). WordPress
  copia esos valores a `$post_type_meta_caps`, y a partir de ahí cualquier `current_user_can( 'read' )`
  sin id de entrada se resuelve como `do_not_allow`: `/wp-admin` respondía 403 a todo el mundo y el
  registro se llenaba de «read_post debe comprobarse para una entrada específica». Ahora las tres van
  con nombre propio (`convoca_read_curso`, `convoca_edit_curso`, `convoca_delete_curso`) y un filtro
  `map_meta_cap` las traduce a lo que significan: leer es `read`, editar y borrar son la puerta del
  módulo. Medido en la demo: con la 0.3.1 `map_meta_cap( 'read' )` devolvía `["do_not_allow"]`; con la
  0.3.2 devuelve `["read"]` y el panel abre con 200.
- El mismo defecto en el tipo de contenido de convocatorias.

### Añadido

- `MetaCapsTest`: falla si alguna de las tres primitivas por entrada vuelve a llamarse como una
  capacidad global, y comprueba la traducción del puente.

## [0.3.1] — 2026-10-22

Cuatro defectos que solo aparecieron al probar la 0.3.0 en la demo con un navegador de verdad. Los tres
primeros dejaban la página a medias o guardaban mal los datos; ninguno se veía en las pruebas unitarias.

### Corregido

- **Las plantillas usaban las clases del módulo sin cualificar** (`Handlers::…` en vez de
  `\Convoca\Courses\Handlers::…`) y la página moría con «Class "Handlers" not found» a la altura del
  shortcode de tareas: detrás de él no se pintaba nada. Añadida la prueba `TemplatesNamespacedTest`, que
  revisa las plantillas una a una.
- **La entrega de una tarea se guardaba descuadrada**: los formatos de `$wpdb->insert()` no seguían el orden
  de las columnas, así que `contenido` se guardaba como `0` y `estado` como `0`. El armado de la fila vive
  ahora en `Task::row()`, puro y con prueba propia (`TaskRowTest`).
- **El detalle de la corrección no se veía al volver al examen**: la nota salía, pero no qué se había
  fallado. Se reconstruye de la tabla de respuestas (`Attempts::answers()`), que es donde estaba el dato.
- **Los bloques de examen, tareas y notas salían sin estilos**: sus contenedores no llevaban la clase
  `convoca-courses`, así que no heredaban la paleta ni las reglas base. Ahora la llevan, y el CSS cubre los
  componentes nuevos (preguntas, opciones, resultado, tarjetas de tarea, tablas, botón y aviso de aviso).
- La nota mínima se pinta como `50` y no como `50,0`, y quien gestiona el curso ya no ve el aviso de
  «necesitas estar matriculado».
- **Las capabilities se refrescan al actualizar.** Una instalación que venía de la 0.2.3 no tenía
  `convoca_grade_courses` y el módulo funcionaba solo por el respaldo de `manage_options`, así que no había
  forma de nombrar tutores. Medido en la demo: `current_user_can( 'convoca_manage_courses' )` respondía «no»
  al administrador.
- **Borrar un examen se lleva sus intentos y sus respuestas**: quedaban filas huérfanas (3 intentos y 8
  respuestas de un examen ya inexistente en la demo).

## [0.3.0] — 2026-10-22

La evaluación, que es lo que convierte el módulo en un curso de verdad. Todo lo que sigue es **gratis**;
lo PRO es la capa de organización.

### Añadido

- **Exámenes tipo test.** CPT `convoca_examen` con curso y módulo, preguntas por intento, aleatorio,
  intentos, nota mínima, tiempo máximo, corrección visible y peso. Banco de preguntas en tabla propia con
  tres tipos: única, múltiple (una de más anula) y verdadero/falso.
- **Intentos con corrección en servidor.** El tiempo y el número de intentos no se negocian en el
  navegador: enviar tarde deja el intento `expirado` sin corregir, y el índice único
  `(exam_id, user_id, intento)` impide que dos envíos simultáneos creen dos intentos.
- **Tareas con entrega.** Texto o fichero por la biblioteca de medios, plazo, estados `entregada`,
  `fuera_de_plazo` y `corregida`, reentrega que reabre y limpia la nota anterior, y pantalla **Entregas**
  en el panel para corregir con nota y comentario.
- **Libro de notas.** Nota final con pesos por examen y por tarea (avisa si no suman 100), vista del
  alumno, acta del profesorado y **exportación CSV**.
- **Certificado con nota y puerta de aprobado.** Si el curso evalúa, el certificado exige aprobado y la
  nota se congela en el PDF. Curso sin evaluación: igual que antes.
- **Precio distinto para socios** (PRO): gratis, precio especial o descuento %, por curso, con la
  prioridad gratis > precio socio > descuento > general. La matrícula guarda **importe y motivo**.
- **Capa PRO de organización**: convocatorias con plazas y fechas, recordatorios automáticos de
  inactividad y examen pendiente, varios correctores (capability `convoca_grade_courses`), certificado con
  QR generado en el sitio, banco de preguntas compartido con importación/exportación CSV y correo al grupo
  de alumnado.
- Contrato `convoca_es_socio_activo` contestado por **Convoca Members** 2.9.18.

### Corregido

- `License::has_pro()` no aplicaba el filtro `convoca_courses_has_pro` cuando el núcleo no está: el PRO no
  se podía forzar en un sitio mínimo ni probar en los dos sentidos. Ahora el filtro manda siempre.
- `Access::can_submit_task()`: las tareas no se bloquean por progreso, solo por matrícula y caducidad.

### Notas

- 155 pruebas unitarias y 10 de integración; medición en WordPress real: 52 comprobaciones, 0 fallos.

## [0.2.3] — 2026-10-21

### Arreglado

- **Los oyentes del cobro usaban los nombres de gancho antiguos** (`convoca_payment_completed` y
  `convoca_payment_failed`). El gateway los sigue disparando por compatibilidad, así que **cada pago
  soltaba un aviso de hook deprecado**. Ahora escucha `convoca_gateway_payment_completed` y
  `convoca_gateway_payment_failed`, que es lo que dispara el gateway.

## [0.2.2] — 2026-10-20

### Añadido

- **Traducción completa al inglés (`en_US`)**: 124 cadenas, con `.po` y `.mo` versionados y
  compilados con `msgfmt -c`. Sin esto el módulo se vende en un directorio internacional con la
  interfaz solo en castellano. Quedan los textos de la interfaz; el contenido de los cursos lo pone
  cada sitio.

## [0.2.1] — 2026-10-20

### Añadido

- Enlace **«Ver el recibo del pago»** en la portada del curso cuando la matrícula está pagada. El
  recibo se lee por la fachada del núcleo (`Convoca\Core\Payments::receipt_url()`), así que el módulo
  no depende del generador de recibos del gateway.
- Dos pruebas de integración más del recibo (sale de la fachada; sin pago no se consulta).

## [0.2.0] — 2026-10-20

### Añadido

- **Cobro de la matrícula con Convoca Gateway** (opcional): con precio > 0 y el gateway activo, la
  matrícula nace `pendiente`, se crea el pago con origen `courses` y el formulario redirige a la
  pasarela. El pago confirmado activa la matrícula (`convoca_payment_completed`); el fallido la deja
  pendiente y anotado en el registro.
- Aviso en la portada del curso con el estado del pago y enlace para completarlo si quedó a medias.
- Estado de cobro en la columna de la lista de matrículas (`pendiente · pago #123`).
- Cuatro pruebas unitarias nuevas de la decisión de cobro y del redondeo a céntimos.

### Cambiado

- Sin gateway activo, el comportamiento es el de siempre: matrícula gratuita o cobrada fuera y marcada
  a mano.

## [0.1.2] — 2026-10-20

### Corregido

- Modo oscuro: el componente declara su propia paleta y, cuando el sitio está en oscuro, cambia los
  valores. Antes mezclaba tarjetas blancas con textos claros sobre fondo oscuro (contraste medido de
  1,13:1 en las etiquetas).
- El título del módulo sube de especificidad para que el tema no lo deje en naranja sobre blanco
  (1,9:1).

## [0.1.1] — 2026-10-20

### Corregido

- El CSS del componente fija su propio color en cada elemento de texto: el tema del sitio pintaba los
  `<li>` y los enlaces por su cuenta y dejaba el título de la lección en gris claro sobre blanco y el
  texto del botón en naranja claro sobre naranja.
- El botón sube de especificidad (clase repetida, sin `!important`) para que el tema no le cambie el
  color, y se añade `:focus-visible` con contorno visible.
- Los stubs de PHPStan dejan de viajar en el paquete de distribución.

## [No publicado]

## [0.1.0] — 2026-10-20

### Añadido

- Tipos de contenido `convoca_curso`, `convoca_modulo`, `convoca_leccion` y `convoca_matricula`.
- Lecciones de texto, adjunto y PDF.
- Matrícula por formulario sin JavaScript (`admin-post.php` + nonce + redirección) con estados,
  cancelación y plazas opcionales con reserva atómica.
- Progreso por persona y curso en tabla propia (`{prefijo}convoca_course_progress`) con índice único.
- Desbloqueo secuencial opcional por curso.
- Certificado al 100 % con numeración propia, PDF con dompdf y verificación pública por URL.
- Lecciones de vídeo (PRO) con URL firmada AWS V4 contra almacenamiento compatible con S3, o URL externa.
- Ajustes de vídeo con el secreto guardado cifrado.
- Shortcodes `[convoca_curso]`, `[convoca_curso_lecciones]` y `[convoca_curso_leccion]`.
- `uninstall.php` que respeta la opción de conservar datos.

[No publicado]: https://github.com/josecarlosnieto91/convoca-courses/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/josecarlosnieto91/convoca-courses/releases/tag/v0.2.0
[0.1.1]: https://github.com/josecarlosnieto91/convoca-courses/releases/tag/v0.1.1
[0.1.0]: https://github.com/josecarlosnieto91/convoca-courses/releases/tag/v0.1.0
