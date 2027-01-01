<?php
/**
 * Plantilla: metabox de la tarea.
 *
 * @package Convoca\Courses
 *
 * @var array<string, mixed> $post_id, $curso_id, $modulo_id, $plazo, $peso, $adjunto, $examen_id, $examenes, $cursos, $modulos.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<table class="form-table convoca-courses-metabox">
	<tr>
		<th scope="row"><label for="convoca_curso_id"><?php esc_html_e( 'Curso', 'convoca-courses' ); ?></label></th>
		<td>
			<select id="convoca_curso_id" name="convoca_curso_id">
				<option value="0"><?php esc_html_e( '— Selecciona un curso —', 'convoca-courses' ); ?></option>
				<?php foreach ( $cursos as $convoca_courses_id => $convoca_courses_title ) : ?>
					<option value="<?php echo esc_attr( (string) (int) $convoca_courses_id ); ?>" <?php selected( (int) $curso_id, (int) $convoca_courses_id ); ?>>
						<?php echo esc_html( (string) $convoca_courses_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php esc_html_e( 'Una tarea sin curso no aparece en ninguna ficha ni se puede entregar.', 'convoca-courses' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="convoca_modulo_id"><?php esc_html_e( 'Módulo', 'convoca-courses' ); ?></label></th>
		<td>
			<select id="convoca_modulo_id" name="convoca_modulo_id">
				<option value="0"><?php esc_html_e( '— Todo el curso —', 'convoca-courses' ); ?></option>
				<?php foreach ( $modulos as $convoca_courses_group ) : ?>
					<optgroup label="<?php echo esc_attr( (string) $convoca_courses_group['curso'] ); ?>">
						<?php foreach ( $convoca_courses_group['modulos'] as $convoca_courses_mid => $convoca_courses_mtitle ) : ?>
							<option value="<?php echo esc_attr( (string) (int) $convoca_courses_mid ); ?>" <?php selected( (int) $modulo_id, (int) $convoca_courses_mid ); ?>>
								<?php echo esc_html( (string) $convoca_courses_mtitle ); ?>
							</option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="convoca_plazo"><?php esc_html_e( 'Plazo de entrega', 'convoca-courses' ); ?></label></th>
		<td>
			<input type="date" id="convoca_plazo" name="convoca_plazo"
				value="<?php echo esc_attr( (string) $plazo ); ?>" class="regular-text" />
			<p class="description"><?php esc_html_e( 'Vacío si la tarea no tiene fecha límite.', 'convoca-courses' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="convoca_peso"><?php esc_html_e( 'Peso en la nota final (%)', 'convoca-courses' ); ?></label></th>
		<td>
			<input type="number" min="0" max="100" step="0.01" id="convoca_peso" name="convoca_peso"
				value="<?php echo esc_attr( (string) $peso ); ?>" class="small-text" />
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Adjunto', 'convoca-courses' ); ?></th>
		<td>
			<label>
				<input type="checkbox" id="convoca_adjunto" name="convoca_adjunto" value="1" <?php checked( (bool) $adjunto ); ?> />
				<?php esc_html_e( 'Permitir que la entrega lleve un fichero adjunto.', 'convoca-courses' ); ?>
			</label>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="convoca-task-exam"><?php esc_html_e( 'Examen que la corrige', 'convoca-courses' ); ?></label></th>
		<td>
			<select name="convoca_task_exam" id="convoca-task-exam">
				<option value="0"><?php esc_html_e( '— Corrección manual —', 'convoca-courses' ); ?></option>
				<?php foreach ( $examenes as $convoca_courses_examen ) : ?>
					<option value="<?php echo esc_attr( (string) (int) $convoca_courses_examen->ID ); ?>" <?php selected( (int) $examen_id, (int) $convoca_courses_examen->ID ); ?>>
						<?php echo esc_html( (string) $convoca_courses_examen->post_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php esc_html_e( 'Si eliges un examen, la tarea es tipo test y la nota sale del examen: nadie tiene que corregirla a mano.', 'convoca-courses' ); ?></p>
			<?php if ( (int) $curso_id <= 0 ) : ?>
				<p class="description"><?php esc_html_e( 'Elige el curso y guarda la tarea para poder seleccionar un examen suyo.', 'convoca-courses' ); ?></p>
			<?php elseif ( empty( $examenes ) ) : ?>
				<p class="description"><?php esc_html_e( 'Este curso todavía no tiene exámenes: la tarea se corrige a mano.', 'convoca-courses' ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
</table>
