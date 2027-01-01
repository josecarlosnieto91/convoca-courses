# Convoca Courses

Módulo de cursos online para WordPress: cursos con módulos y lecciones, matrícula, progreso,
certificado verificable y venta opcional.

* **Dependencia obligatoria:** [`convoca-core`](https://github.com/josecarlosnieto91/convoca-core) — y nada más. Aporta Dompdf, que el módulo usa para los certificados e informes en PDF; si falta, el panel lo avisa y el resto del curso sigue funcionando.
* **Opcional:** `convoca-gateway`, solo para cobrar la matrícula.
* Licencia: GPL-2.0-or-later.

## Qué hay dentro

| Pieza | Tipo | Dónde |
|---|---|---|
| Curso | CPT `convoca_curso` | `includes/CPT_Curso.php` |
| Módulo | CPT `convoca_modulo` | `includes/CPT_Modulo.php` |
| Lección | CPT `convoca_leccion` | `includes/CPT_Leccion.php` |
| Matrícula | CPT `convoca_matricula` | `includes/CPT_Matricula.php` |
| Progreso | tabla `{prefijo}convoca_course_progress` | `includes/Progress.php`, `includes/Installer.php` |

La API pública del módulo son **shortcodes**, no plantillas del tema:

```
[convoca_curso id="123"]            Portada del curso: datos, progreso y matrícula.
[convoca_curso_lecciones id="123"]  Índice de lecciones con progreso y bloqueos.
[convoca_curso_leccion id="456"]    Render de una lección concreta.
[convoca_curso_examen id="789"]     Examen del curso.
[convoca_curso_tareas id="123"]     Tareas y entregas.
[convoca_curso_notas id="123"]      Notas de quien está mirando.
[convoca_curso_acta id="123"]       Acta del alumnado (solo profesorado).
[convoca_matricula course="123"]    Matrícula sin cuenta: correo y nombre.
[convoca_acceso]                    Entrada con enlace al correo o código de 6 cifras.
[convoca_condiciones]              Condiciones de venta con los datos de la entidad.
```

### Alumnado sin cuenta de WordPress

Desde la 0.11.0 el alumnado **no necesita usuario de WordPress**. El correo es la identidad, se entra con un
enlace de un solo uso o con un código de 6 cifras, y todo (matrícula, progreso, examen y certificado) cuelga de
esa identidad. No se crea ningún `WP_User`.

Las matrículas anteriores siguen con su usuario de WordPress: **no se migran**.

Ver `docs/alumnado-sin-cuenta.md` para el recorrido completo y qué hay que rellenar en Ajustes.

## Matrículas en el panel

El alta y los cambios de estado de una matrícula van por la ficha del curso o por WP-CLI; «Añadir
Matrícula» está oculto para no saltarse plazas, pagos y avisos. En *Cursos → Matrículas* la caja de
edición enseña en solo lectura curso, persona, estado, importe, pago y certificado.

## Desinstalación

Al desinstalar el plugin se borran los cursos, módulos, lecciones, matrículas, exámenes, tareas y
convocatorias, las diez tablas propias, sus opciones y las cuatro capacidades del módulo. **Se
conservan a propósito dos cosas:**

* La tabla `{prefijo}convoca_course_access_log`: es la prueba de accesos —quién entró, cuándo y a qué
  lección—, y una desinstalación que la tira destruye evidencia que una entidad puede necesitar para
  justificar una formación ante un tercero.
* La opción `convoca_courses_access_log_anchor`: sin el ancla, la cadena del registro que queda tras
  una purga no se puede verificar.

Para borrar también el registro de accesos hay que hacerlo a mano: `DROP TABLE {prefijo}convoca_course_access_log`
y borrar la opción `convoca_courses_access_log_anchor`. Si el sitio marcó «Conservar los datos al
desinstalar» (`convoca_courses_keep_data`), no se borra nada más.

## Desarrollo

```bash
composer install
composer test          # phpcs + phpstan + phpunit
vendor/bin/phpcs --standard=.phpcs.xml.dist
vendor/bin/phpstan analyse --configuration=phpstan.neon
vendor/bin/phpunit -c phpunit.xml.dist
```

## Pruebas

* `tests/Unit/ProgressTest.php` — el porcentaje que decide el certificado.
* `tests/Unit/HierarchyTest.php` — validación curso → módulo → lección.
* `tests/Unit/VideoSignatureTest.php` — firma AWS V4 contra el vector publicado por AWS.
* `tests/Unit/LicenseTest.php` — PRO y periodo de gracia.
* `tests/Unit/ManifestTest.php` — regla 0 (ningún nombre de entidad), versiones coherentes y
  secciones del readme.

## Paquete

```bash
python3 ~/repos/convoca-release/pack-plugin.py ~/repos/convoca-courses
```

Genera el zip sin ficheros de desarrollo y con `vendor/` de producción.
