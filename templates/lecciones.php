<?php
/**
 * Plantilla: índice de lecciones con progreso.
 *
 * @package Convoca\Courses
 *
 * @var array<string, mixed> $course_id, $title, $mostrar_titulo, $enrolled, $progress, $modules.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="convoca-courses convoca-courses--index">
	<?php if ( ! isset( $mostrar_titulo ) || $mostrar_titulo ) : ?>
		<?php $convoca_courses_subtitle_tag = 'h2'; ?>
		<<?php echo esc_html( $convoca_courses_subtitle_tag ); ?> class="convoca-courses__subtitle"><?php echo esc_html( (string) $title ); ?></<?php echo esc_html( $convoca_courses_subtitle_tag ); ?>>
	<?php endif; ?>

	<?php if ( $enrolled ) : ?>
		<div class="convoca-courses__progress" role="status">
			<div class="convoca-courses__bar">
				<span style="width:<?php echo esc_attr( (string) (float) $progress['percent'] ); ?>%"></span>
			</div>
			<p>
				<?php
				printf(
					/* translators: 1: completed lessons, 2: total lessons, 3: percentage. */
					esc_html__( '%1$d de %2$d lecciones completadas (%3$s %%).', 'convoca-courses' ),
					(int) $progress['done'],
					(int) $progress['total'],
					esc_html( (string) $progress['percent'] )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( empty( $modules ) ) : ?>
		<p><?php esc_html_e( 'Este curso todavía no tiene lecciones publicadas.', 'convoca-courses' ); ?></p>
	<?php else : ?>
		<ol class="convoca-courses__modules">
			<?php foreach ( $modules as $convoca_courses_module ) : ?>
				<li class="convoca-courses__module">
					<h3><?php echo esc_html( (string) $convoca_courses_module['title'] ); ?></h3>
					<ul class="convoca-courses__lessons">
						<?php foreach ( $convoca_courses_module['lessons'] as $convoca_courses_lesson ) : ?>
							<li id="leccion-<?php echo esc_attr( (string) $convoca_courses_lesson['id'] ); ?>" class="convoca-courses__lesson<?php echo $convoca_courses_lesson['completed'] ? ' is-completed' : ''; ?><?php echo $convoca_courses_lesson['locked'] ? ' is-locked' : ''; ?>">
								<?php
								$convoca_courses_url = (string) ( $convoca_courses_lesson['url'] ?? '' );
								if ( '' !== $convoca_courses_url && ! $convoca_courses_lesson['locked'] ) :
									?>
									<a class="convoca-courses__lesson-link" href="<?php echo esc_url( $convoca_courses_url ); ?>">
										<span class="convoca-courses__lesson-number"><?php echo esc_html( (string) $convoca_courses_lesson['number'] ); ?></span>
										<span class="convoca-courses__lesson-title"><?php echo esc_html( (string) $convoca_courses_lesson['title'] ); ?></span>
									</a>
								<?php else : ?>
									<span class="convoca-courses__lesson-number"><?php echo esc_html( (string) $convoca_courses_lesson['number'] ); ?></span>
									<span class="convoca-courses__lesson-title"><?php echo esc_html( (string) $convoca_courses_lesson['title'] ); ?></span>
									<?php if ( '' === $convoca_courses_url && current_user_can( 'edit_post', (int) $course_id ) ) : ?>
										<span class="convoca-courses__badge convoca-courses__badge--warning"><?php esc_html_e( 'sin página', 'convoca-courses' ); ?></span>
									<?php endif; ?>
								<?php endif; ?>
								<?php if ( $convoca_courses_lesson['completed'] ) : ?>
									<span class="convoca-courses__badge"><?php esc_html_e( 'completada', 'convoca-courses' ); ?></span>
								<?php elseif ( $convoca_courses_lesson['locked'] ) : ?>
									<span class="convoca-courses__badge convoca-courses__badge--locked"><?php esc_html_e( 'bloqueada', 'convoca-courses' ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
</div>
