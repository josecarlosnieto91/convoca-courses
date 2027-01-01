<?php
/**
 * Columnas de las listas del panel.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Columnas legibles en las listas de matrículas y lecciones.
 */
class Admin_Columns {

	/**
	 * Registra los enganches.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'manage_' . CPT_Matricula::TYPE . '_posts_columns', array( $this, 'matricula_columns' ) );
		add_action( 'manage_' . CPT_Matricula::TYPE . '_posts_custom_column', array( $this, 'matricula_cell' ), 10, 2 );

		add_filter( 'manage_' . CPT_Leccion::TYPE . '_posts_columns', array( $this, 'leccion_columns' ) );
		add_action( 'manage_' . CPT_Leccion::TYPE . '_posts_custom_column', array( $this, 'leccion_cell' ), 10, 2 );

		add_filter( 'manage_' . CPT_Curso::TYPE . '_posts_columns', array( $this, 'curso_columns' ) );
		add_action( 'manage_' . CPT_Curso::TYPE . '_posts_custom_column', array( $this, 'curso_cell' ), 10, 2 );

		add_action( 'restrict_manage_posts', array( $this, 'filtro_curso' ), 10, 2 );
		add_filter( 'parse_query', array( $this, 'filtrar_por_curso' ) );
	}

	/**
	 * Desplegable «Filtrar por curso» en las listas de lecciones y matrículas (courses#125).
	 *
	 * @param string $post_type Tipo de la lista actual.
	 * @return void
	 */
	public function filtro_curso( string $post_type = '' ): void {
		if ( ! in_array( $post_type, array( CPT_Leccion::TYPE, CPT_Matricula::TYPE ), true ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtro de listado del panel.
		$elegido = isset( $_GET['convoca_curso_filter'] ) ? absint( wp_unslash( (string) $_GET['convoca_curso_filter'] ) ) : 0;
		$cursos  = CPT_Curso::opciones();

		echo '<label for="convoca-curso-filter" class="screen-reader-text">' . esc_html__( 'Filtrar por curso', 'convoca-courses' ) . '</label>';
		echo '<select name="convoca_curso_filter" id="convoca-curso-filter">';
		foreach ( $cursos as $convoca_curso_id => $convoca_curso_titulo ) {
			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				(int) $convoca_curso_id,
				selected( $elegido, (int) $convoca_curso_id, false ),
				esc_html( (string) $convoca_curso_titulo )
			);
		}
		echo '</select>';
	}

	/**
	 * Aplica el filtro de curso a la consulta de la lista.
	 *
	 * @param mixed $query Consulta de WordPress.
	 * @return void
	 */
	public function filtrar_por_curso( $query ): void {
		if ( ! is_object( $query ) || ! method_exists( $query, 'get' ) || ! method_exists( $query, 'set' ) ) {
			return;
		}

		$post_type = $query->get( 'post_type' );

		if ( is_array( $post_type ) ) {
			// `WP_Query` admite varios tipos a la vez (`['post', 'page']`): el array no se convierte a
			// texto (disparaba «Array to string conversion» en cada consulta, courses#125).
			$tipos     = array_filter( $post_type, 'is_string' );
			$post_type = in_array( CPT_Matricula::TYPE, $tipos, true )
				? CPT_Matricula::TYPE
				: ( in_array( CPT_Leccion::TYPE, $tipos, true ) ? CPT_Leccion::TYPE : '' );
		}

		$post_type = is_string( $post_type ) ? $post_type : '';

		if ( ! in_array( $post_type, array( CPT_Leccion::TYPE, CPT_Matricula::TYPE ), true ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtro de listado del panel.
		$curso = isset( $_GET['convoca_curso_filter'] ) ? absint( wp_unslash( (string) $_GET['convoca_curso_filter'] ) ) : 0;

		if ( $curso <= 0 ) {
			return;
		}

		$meta = $query->get( 'meta_query' );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}

		if ( CPT_Matricula::TYPE === $post_type ) {
			$meta[] = array(
				'key'   => CPT_Base::META_PREFIX . 'curso_id',
				'value' => $curso,
			);
		} else {
			$modulos = array_map(
				'intval',
				get_posts(
					array(
						'post_type'      => CPT_Modulo::TYPE,
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => 300,
						'fields'         => 'ids',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtro de la lista, catálogo pequeño.
						'meta_query'     => array(
							array(
								'key'   => CPT_Base::META_PREFIX . 'curso_id',
								'value' => $curso,
							),
						),
					)
				)
			);

			$meta[] = array(
				'key'     => CPT_Base::META_PREFIX . 'modulo_id',
				'value'   => ! empty( $modulos ) ? $modulos : array( 0 ),
				'compare' => 'IN',
			);
		}

		$query->set( 'meta_query', $meta );
	}

	/**
	 * Columnas de matrícula.
	 *
	 * @param array<string, string> $columns Columnas.
	 * @return array<string, string>
	 */
	public function matricula_columns( array $columns ): array {
		$date = isset( $columns['date'] ) ? $columns['date'] : '';

		unset( $columns['date'] );

		$columns['convoca_persona'] = __( 'Persona', 'convoca-courses' );
		$columns['convoca_curso']   = __( 'Curso', 'convoca-courses' );
		$columns['convoca_estado']  = __( 'Estado', 'convoca-courses' );
		$columns['convoca_cert']    = __( 'Certificado', 'convoca-courses' );

		if ( '' !== $date ) {
			$columns['date'] = $date;
		}

		return $columns;
	}

	/**
	 * Contenido de las celdas de matrícula.
	 *
	 * @param string $column  Columna.
	 * @param int    $post_id Matrícula.
	 * @return void
	 */
	public function matricula_cell( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'convoca_persona':
				$user = get_userdata( CPT_Matricula::user_id( $post_id ) );
				if ( $user ) {
					echo esc_html( (string) $user->display_name );
					if ( ! empty( $user->user_email ) ) {
						echo '<br /><small>' . esc_html( (string) $user->user_email ) . '</small>';
					}
				} else {
					$identidad_id = (int) get_post_meta( $post_id, Identidad::META_MATRICULA, true );
					$identidad    = $identidad_id > 0 ? Identidad::por_id( $identidad_id ) : null;
					$nombre       = null !== $identidad ? trim( (string) ( $identidad['nombre'] ?? '' ) . ' ' . (string) ( $identidad['email'] ?? '' ) ) : '';
					echo esc_html( '' !== $nombre ? $nombre : '—' );
				}
				break;
			case 'convoca_curso':
				$course_id = CPT_Matricula::course_id( $post_id );
				echo esc_html( $course_id > 0 ? (string) get_the_title( $course_id ) : '—' );
				break;
			case 'convoca_estado':
				$label = CPT_Matricula::status_label( CPT_Matricula::status( $post_id ) );

				if ( 'gateway' === CPT_Matricula::get_string( $post_id, 'pago' ) ) {
					$pago_id = CPT_Matricula::get_int( $post_id, 'pago_id', 0 );
					$enlace  = self::pago_admin_url( $pago_id );
					$pay     = '' !== $enlace
						? '<a href="' . esc_url( $enlace ) . '">' . esc_html( Course_Payment::label( $post_id ) ) . '</a>'
						: esc_html( Course_Payment::label( $post_id ) );
					echo esc_html( $label ) . ' · ' . $pay; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- el enlace va escapado y el texto también.
				} else {
					echo esc_html( $label );
				}
				break;
			case 'convoca_cert':
				$code = CPT_Matricula::get_string( $post_id, 'cert_codigo', '' );
				if ( '' !== $code ) {
					echo '<a href="' . esc_url( Certificate::verify_url( $code ) ) . '">' . esc_html( $code ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URL y texto escapados.
				} else {
					echo '—';
				}
				break;
		}
	}

	/**
	 * URL del detalle de un pago en Gateway, si la pantalla existe y la persona puede verla.
	 *
	 * El tipo `pago` de Gateway se registra con `show_ui=false` y `_edit_link=''`: su
	 * `get_edit_post_link()` devuelve siempre vacío y el enlace de la celda nunca se pintaba
	 * (courses#125). Gateway sí tiene una pantalla real de detalle
	 * (`admin.php?page=conv-gateway-payments-detail&id=<id>`, capacidad `convoca_view_payments`): se
	 * enlaza ahí cuando su tipo está registrado y la persona puede ver pagos; si no, la celda deja el
	 * texto plano, coherente con que el pago no tiene pantalla de edición propia.
	 *
	 * @param int $pago_id Pago.
	 * @return string URL, o cadena vacía si no hay pantalla accesible.
	 */
	private static function pago_admin_url( int $pago_id ): string {
		if ( $pago_id <= 0 || ! post_type_exists( 'pago' ) || ! current_user_can( 'convoca_view_payments' ) ) {
			return '';
		}

		return admin_url( 'admin.php?page=conv-gateway-payments-detail&id=' . $pago_id );
	}

	/**
	 * Columnas de lección.
	 *
	 * @param array<string, string> $columns Columnas.
	 * @return array<string, string>
	 */
	public function leccion_columns( array $columns ): array {
		$columns['convoca_tipo']   = __( 'Tipo', 'convoca-courses' );
		$columns['convoca_modulo'] = __( 'Módulo', 'convoca-courses' );

		return $columns;
	}

	/**
	 * Contenido de las celdas de lección.
	 *
	 * @param string $column  Columna.
	 * @param int    $post_id Lección.
	 * @return void
	 */
	public function leccion_cell( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'convoca_tipo':
				echo esc_html( CPT_Leccion::type_label( CPT_Leccion::type( $post_id ) ) );
				break;
			case 'convoca_modulo':
				$module_id = CPT_Leccion::module_id( $post_id );
				if ( $module_id > 0 ) {
					$modulo    = (string) get_the_title( $module_id );
					$course_id = CPT_Modulo::course_id( $module_id );
					$curso     = $course_id > 0 ? (string) get_the_title( $course_id ) : '';
					echo esc_html( '' !== $curso ? $curso . ' · ' . $modulo : $modulo );
				} else {
					echo '—';
				}
				break;
		}
	}

	/**
	 * Columnas de curso.
	 *
	 * @param array<string, string> $columns Columnas.
	 * @return array<string, string>
	 */
	public function curso_columns( array $columns ): array {
		$columns['convoca_precio']     = __( 'Precio', 'convoca-courses' );
		$columns['convoca_matriculas'] = __( 'Matrículas', 'convoca-courses' );

		return $columns;
	}

	/**
	 * Contenido de las celdas de curso.
	 *
	 * @param string $column  Columna.
	 * @param int    $post_id Curso.
	 * @return void
	 */
	public function curso_cell( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'convoca_precio':
				$price = CPT_Curso::price( $post_id );
				echo esc_html( $price > 0 ? CPT_Curso::formatted_price( $post_id ) : __( 'Gratis', 'convoca-courses' ) );
				break;
			case 'convoca_matriculas':
				echo esc_html( (string) Enrollment::occupied_seats( $post_id ) );
				break;
		}
	}
}
