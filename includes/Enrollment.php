<?php
/**
 * Matrículas: alta, baja y control de plazas.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Matrícula de una persona en un curso.
 *
 * La matrícula es del módulo: no se delega en otros plugins del ecosistema.
 */
class Enrollment {

	/**
	 * Estados que ocupan plaza.
	 */
	public const OCCUPYING = array( 'pendiente', 'activa', 'completada' );

	/**
	 * Busca la matrícula de una persona en un curso.
	 *
	 * @param int $user_id   Persona.
	 * @param int $course_id Curso.
	 * @return int Identificador de la matrícula, 0 si no existe.
	 */
	public static function find( int $user_id, int $course_id ): int {
		if ( $user_id <= 0 || $course_id <= 0 ) {
			return 0;
		}

		$found = get_posts(
			array(
				'post_type'        => CPT_Matricula::TYPE,
				// `any` incluye la papelera: una matrícula enviada a la basura seguía dando acceso
				// (courses#43).
				'post_status'      => array( 'publish', 'pending', 'private' ),
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => false,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- dos claves indexadas por matrícula, conjunto pequeño.
					'relation' => 'AND',
					array(
						'key'   => CPT_Base::META_PREFIX . 'curso_id',
						'value' => $course_id,
					),
					array(
						'key'   => CPT_Base::META_PREFIX . 'user_id',
						'value' => $user_id,
					),
				),
			)
		);

		return ! empty( $found ) ? (int) $found[0] : 0;
	}

	/**
	 * Matrículas que ocupan plaza en un curso.
	 *
	 * @param int $course_id Curso.
	 * @return int
	 */
	public static function occupied_seats( int $course_id ): int {
		$query = new \WP_Query(
			array(
				'post_type'      => CPT_Matricula::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- idem.
					'relation' => 'AND',
					array(
						'key'   => CPT_Base::META_PREFIX . 'curso_id',
						'value' => $course_id,
					),
					array(
						'key'     => CPT_Base::META_PREFIX . 'estado',
						'value'   => self::OCCUPYING,
						'compare' => 'IN',
					),
				),
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * Plazas libres. -1 significa sin límite.
	 *
	 * @param int $course_id Curso.
	 * @return int
	 */
	public static function free_seats( int $course_id ): int {
		// Con la primitiva de Core, la tabla es la dueña del aforo: contar matrículas por su cuenta sería
		// un segundo modelo que se desincroniza en cuanto entre una reserva.
		$en_tabla = Plazas_Courses::libres( $course_id );

		if ( null !== $en_tabla ) {
			return $en_tabla;
		}

		$total = CPT_Curso::seats( $course_id );
		if ( $total <= 0 ) {
			return -1;
		}
		return max( 0, $total - self::occupied_seats( $course_id ) );
	}

	/**
	 * Da de alta una matrícula.
	 *
	 * Con plazas limitadas se toma un lock del núcleo y se vuelve a contar dentro del lock: dos
	 * peticiones simultáneas no pueden quedarse con la última plaza.
	 *
	 * @param int                 $user_id   Persona.
	 * @param int                 $course_id Curso.
	 * @param array<string,mixed> $args      Opciones: estado, pago, importe, referencia_pago.
	 * @return int|\WP_Error Identificador de la matrícula o error.
	 */
	/**
	 * Matrícula de alguien sin cuenta de WordPress.
	 *
	 * Crea o recupera la identidad por correo y matricula con ella. Si el curso es de pago, la matrícula queda
	 * como siempre a la espera del cobro; la identidad existe ya, pero no da acceso a nada por sí sola.
	 *
	 * @param string $email     Correo.
	 * @param string $nombre    Nombre.
	 * @param int    $course_id Curso.
	 * @return int|\WP_Error Matrícula.
	 */
	public static function enroll_por_identidad( string $email, string $nombre, int $course_id ) {
		$identidad_id = Identidad::alta( $email, $nombre );

		if ( $identidad_id <= 0 ) {
			return new \WP_Error( 'convoca_courses_no_email', __( 'Ese correo no vale.', 'convoca-courses' ) );
		}

		$previa = self::find_por_identidad( $identidad_id, $course_id );
		if ( $previa > 0 && 'cancelada' !== CPT_Matricula::status( $previa ) ) {
			return $previa;
		}

		$precio = Pricing::for_user( $course_id, 0 );
		$pago   = Course_Payment::needs_payment( (float) $precio['precio'] );

		return self::enroll(
			0,
			$course_id,
			array(
				'identidad_id'  => $identidad_id,
				'estado'        => $pago ? 'pendiente' : 'activa',
				'importe'       => $precio['precio'],
				'motivo_precio' => $precio['motivo'],
			)
		);
	}

	/**
	 * Matrícula de una identidad en un curso, o 0.
	 *
	 * @param int  $identidad_id     Identidad.
	 * @param int  $course_id        Curso.
	 * @param bool $solo_con_acceso  Si es true, una matrícula cancelada no cuenta: es lo que necesitan la
	 *                               puerta del curso, el examen y el certificado. En false se usa para no
	 *                               duplicar al matricular (una cancelada no impide volver a matricularse).
	 * @return int
	 */
	public static function find_por_identidad( int $identidad_id, int $course_id, bool $solo_con_acceso = false ): int {
		if ( $identidad_id <= 0 || $course_id <= 0 ) {
			return 0;
		}

		$filas = get_posts(
			array(
				'post_type'      => CPT_Matricula::TYPE,
				'post_status'    => array( 'publish', 'pending', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- una matrícula por persona y curso.
				'meta_query'     => array(
					array(
						'key'   => Identidad::META_MATRICULA,
						'value' => $identidad_id,
					),
					// El curso va en la consulta: pedir «la primera matrícula de la persona» y
					// descartarla después dejaba fuera el segundo curso.
					array(
						'key'   => CPT_Base::META_PREFIX . 'curso_id',
						'value' => $course_id,
					),
				),
			)
		);

		foreach ( $filas as $fila ) {
			if ( CPT_Matricula::course_id( (int) $fila ) !== $course_id ) {
				continue;
			}

			// Una matrícula cancelada (desistimiento, baja) no da acceso: sin esta comprobación el enlace
			// del curso seguía abierto después de desistir.
			if ( $solo_con_acceso && ! in_array( CPT_Matricula::status( (int) $fila ), array( 'activa', 'completada' ), true ) ) {
				continue;
			}

			return (int) $fila;
		}

		return 0;
	}

	/**
	 * Matricula a una persona en un curso.
	 *
	 * @param int                  $user_id   Persona de WordPress (0 si va con identidad propia).
	 * @param int                  $course_id Curso.
	 * @param array<string, mixed> $args      `identidad_id` para matricular sin cuenta.
	 * @return int|\WP_Error
	 */
	public static function enroll( int $user_id, int $course_id, array $args = array() ) {
		$identidad_id = isset( $args['identidad_id'] ) ? (int) $args['identidad_id'] : 0;

		if ( $user_id <= 0 && $identidad_id <= 0 ) {
			return new \WP_Error( 'convoca_courses_no_user', __( 'Hay que iniciar sesión para matricularse.', 'convoca-courses' ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || CPT_Curso::TYPE !== $course->post_type || 'publish' !== $course->post_status ) {
			return new \WP_Error( 'convoca_courses_no_course', __( 'El curso no existe o no está publicado.', 'convoca-courses' ) );
		}

		// Convocatorias (PRO): si el curso las tiene, la matrícula exige una abierta con plazas. La
		// comprobación va aquí, en el servidor: el formulario solo enseña lo que esta función permite.
		$con_cohortes = Cohorts::enabled() && ! empty( Cohorts::of_course( $course_id ) );
				// Un cerrojo por curso: serializa la comprobación de duplicado, la convocatoria y las plazas.
		// Antes se miraba el duplicado fuera del cerrojo y dos envíos simultáneos creaban dos matrículas.
		$lock_key = 'convoca_courses_seats_' . $course_id;
		$locked   = class_exists( '\\Convoca\\Core\\Utils' ) && \Convoca\Core\Utils::acquire_lock( $lock_key, 10 );

		if ( ! $locked ) {
			return new \WP_Error( 'convoca_courses_busy', __( 'No se ha podido reservar la plaza. Inténtalo de nuevo en unos segundos.', 'convoca-courses' ) );
		}

		// Ventana de matrícula: con convocatorias, manda la convocatoria abierta; sin ellas, las
		// fechas «Abre/Cierra» del curso. Antes solo las miraba el formulario, así que un POST
		// directo a admin-post.php matriculaba fuera de plazo (auditoría 2026-12, courses#75).
		// Quien gestiona cursos (secretaría) puede matricular igualmente.
		if ( ! $con_cohortes && ! Access::is_enrollment_open( $course_id ) && ! Access::can_manage() ) {
			\Convoca\Core\Utils::release_lock( $lock_key );
			return new \WP_Error( 'convoca_courses_closed', __( 'El plazo de matrícula de este curso no está abierto.', 'convoca-courses' ) );
		}

		$existing = self::find( $user_id, $course_id );
		if ( $existing > 0 ) {
			if ( 'cancelada' === CPT_Matricula::status( $existing ) ) {
				return self::reactivar_cancelada( $existing, $course_id, $con_cohortes, $args, $lock_key );
			}
			\Convoca\Core\Utils::release_lock( $lock_key );
			return new \WP_Error( 'convoca_courses_already', __( 'Ya estás matriculado en este curso.', 'convoca-courses' ) );
		}

		// La identidad se comprueba DENTRO del cerrojo: el chequeo de `enroll_por_identidad` va
		// antes de tomarlo y dos envíos simultáneos del mismo correo creaban dos matrículas, dos
		// plazas y dos cobros (courses#83).
		if ( $identidad_id > 0 ) {
			$previa = self::find_por_identidad( $identidad_id, $course_id );
			if ( $previa > 0 ) {
				// Mismo trato que a la matrícula de un usuario de WordPress: una cancelada se
				// reactiva en vez de devolverse tal cual (courses#105).
				if ( 'cancelada' === CPT_Matricula::status( $previa ) ) {
					return self::reactivar_cancelada( $previa, $course_id, $con_cohortes, $args, $lock_key );
				}
				\Convoca\Core\Utils::release_lock( $lock_key );
				return $previa;
			}
		}

		$cohort_id = 0;
		if ( $con_cohortes ) {
			// La plaza de la convocatoria se calcula con el cerrojo tomado: dos peticiones no pueden
			// leer «queda una» a la vez.
			$cohort_id = Cohorts::open_for( $course_id );
			if ( 0 === $cohort_id ) {
				\Convoca\Core\Utils::release_lock( $lock_key );
				return new \WP_Error( 'convoca_courses_no_cohort', __( 'No hay ninguna convocatoria abierta con plazas para este curso.', 'convoca-courses' ) );
			}
		}

		if ( CPT_Curso::seats( $course_id ) > 0 && self::free_seats( $course_id ) <= 0 ) {
			\Convoca\Core\Utils::release_lock( $lock_key );
			return new \WP_Error( 'convoca_courses_full', __( 'No quedan plazas en este curso.', 'convoca-courses' ) );
		}

		$user  = $user_id > 0 ? get_userdata( $user_id ) : null;
		$quien = '';
		if ( $user ) {
			$quien = (string) $user->display_name;
		} elseif ( $identidad_id > 0 ) {
			$fila = Identidad::por_id( $identidad_id );
			if ( null !== $fila ) {
				$quien = '' !== (string) $fila['nombre'] ? (string) $fila['nombre'] : (string) $fila['email'];
			}
		}

		$title = sprintf(
			/* translators: 1: course title, 2: user display name. */
			__( '%1$s — %2$s', 'convoca-courses' ),
			$course->post_title,
			'' !== $quien ? $quien : (string) $user_id
		);

		$enrollment_id = wp_insert_post(
			array(
				'post_type'   => CPT_Matricula::TYPE,
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $enrollment_id ) ) {
			\Convoca\Core\Utils::release_lock( $lock_key );
			return $enrollment_id;
		}

		$enrollment_id = (int) $enrollment_id;

		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'curso_id', $course_id );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'user_id', $user_id );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'estado', isset( $args['estado'] ) ? (string) $args['estado'] : 'activa' );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'pago', isset( $args['pago'] ) ? (string) $args['pago'] : 'ninguno' );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'importe', isset( $args['importe'] ) ? (float) $args['importe'] : CPT_Curso::price( $course_id ) );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'moneda', CPT_Curso::currency( $course_id ) );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'referencia_pago', isset( $args['referencia_pago'] ) ? (string) $args['referencia_pago'] : '' );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'motivo_precio', isset( $args['motivo_precio'] ) ? (string) $args['motivo_precio'] : 'general' );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'convocatoria_id', $cohort_id );

		if ( $identidad_id > 0 ) {
			update_post_meta( $enrollment_id, Identidad::META_MATRICULA, $identidad_id );
		}

		// Si el correo coincide con una ficha de socio, la matrícula queda vinculada a ella.
		if ( $user_id > 0 ) {
			Socio::vincular_matricula( (int) $enrollment_id, $user_id );
		}

		// La plaza se toma con la primitiva (core#140). Si no hay hueco, la matrícula no puede quedarse:
		// se borra y se devuelve el error, para no dejar una fila ocupando sitio que no tiene.
		$plaza = Plazas_Courses::reservar_para( $enrollment_id );

		if ( is_wp_error( $plaza ) ) {
			wp_delete_post( $enrollment_id, true );
			\Convoca\Core\Utils::release_lock( $lock_key );
			return $plaza;
		}

		if ( null !== $plaza ) {
			Plazas_Courses::confirmar_de( $enrollment_id );
		}

		\Convoca\Core\Utils::release_lock( $lock_key );

		/**
		 * Matrícula creada.
		 *
		 * @param int $enrollment_id Identificador de la matrícula.
		 * @param int $course_id     Curso.
		 * @param int $user_id       Persona.
		 */
		do_action( 'convoca_courses_enrolled', $enrollment_id, $course_id, $user_id );

		return $enrollment_id;
	}

	/**
	 * Reactiva una matrícula cancelada al volver a matricularse.
	 *
	 * Sirve igual para una matrícula de usuario de WordPress que para una de identidad. Si la baja fue
	 * por desistimiento no se reabre desde el formulario: la decide la entidad. Plazas y convocatoria se
	 * comprueban como en un alta, dentro del mismo cerrojo. Suelta el cerrojo por todos los caminos.
	 *
	 * @param int                  $existing     Matrícula cancelada.
	 * @param int                  $course_id    Curso.
	 * @param bool                 $con_cohortes Si el curso va por convocatorias (PRO).
	 * @param array<string, mixed> $args         Opciones del alta (estado, importe, motivo_precio).
	 * @param string               $lock_key     Cerrojo tomado por quien llama.
	 * @return int|\WP_Error
	 */
	private static function reactivar_cancelada( int $existing, int $course_id, bool $con_cohortes, array $args, string $lock_key ) {
		// Una baja por desistimiento no se reabre desde el formulario: la decide la entidad.
		if ( '' !== (string) get_post_meta( $existing, Desistimiento::META_ESTADO, true ) ) {
			\Convoca\Core\Utils::release_lock( $lock_key );
			return new \WP_Error( 'convoca_courses_withdrawn', __( 'Esta matrícula se canceló por desistimiento. Contacta con la entidad para volver a matricularte.', 'convoca-courses' ) );
		}

		// Volver a matricularse es matricularse otra vez: plazas y convocatoria se
		// comprueban igual que en un alta, dentro del mismo cerrojo.
		$nueva_convocatoria = 0;
		if ( $con_cohortes ) {
			$nueva_convocatoria = Cohorts::open_for( $course_id );
			if ( 0 === $nueva_convocatoria ) {
				\Convoca\Core\Utils::release_lock( $lock_key );
				return new \WP_Error( 'convoca_courses_no_cohort', __( 'No hay ninguna convocatoria abierta con plazas para este curso.', 'convoca-courses' ) );
			}
		}

		if ( CPT_Curso::seats( $course_id ) > 0 && self::free_seats( $course_id ) <= 0 ) {
			\Convoca\Core\Utils::release_lock( $lock_key );
			return new \WP_Error( 'convoca_courses_full', __( 'No quedan plazas en este curso.', 'convoca-courses' ) );
		}

		// El estado lo decide quien llama: `pendiente` cuando hay que pagar, no un
		// `activa` fijo que daba acceso antes de cobrar.
		$nuevo_estado = isset( $args['estado'] ) ? (string) $args['estado'] : 'activa';
		self::set_status( $existing, $nuevo_estado );
		update_post_meta( $existing, CPT_Base::META_PREFIX . 'convocatoria_id', $nueva_convocatoria );
		if ( isset( $args['importe'] ) ) {
			update_post_meta( $existing, CPT_Base::META_PREFIX . 'importe', (float) $args['importe'] );
		}
		if ( isset( $args['motivo_precio'] ) ) {
			update_post_meta( $existing, CPT_Base::META_PREFIX . 'motivo_precio', (string) $args['motivo_precio'] );
		}

		\Convoca\Core\Utils::release_lock( $lock_key );
		return $existing;
	}

	/**
	 * Cancela una matrícula.
	 *
	 * @param int $enrollment_id Identificador de la matrícula.
	 * @return bool
	 */
	public static function cancel( int $enrollment_id ): bool {
		if ( CPT_Matricula::TYPE !== get_post_type( $enrollment_id ) ) {
			return false;
		}
		$done = self::set_status( $enrollment_id, 'cancelada' );
		if ( $done ) {
			/**
			 * Matrícula cancelada.
			 *
			 * @param int $enrollment_id Identificador de la matrícula.
			 */
			do_action( 'convoca_courses_enrollment_cancelled', $enrollment_id );
		}
		return $done;
	}

	/**
	 * Cambia el estado de una matrícula.
	 *
	 * @param int    $enrollment_id Identificador de la matrícula.
	 * @param string $status        Nuevo estado.
	 * @return bool
	 */
	public static function set_status( int $enrollment_id, string $status ): bool {
		if ( ! in_array( $status, CPT_Matricula::STATUSES, true ) ) {
			return false;
		}
		$antes = (string) get_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'estado', true );

		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'estado', $status );

		self::ajustar_plaza( $enrollment_id, $antes, $status );

		if ( 'completada' === $status ) {
			Certificate::maybe_issue( $enrollment_id );
		}

		return true;
	}

	/**
	 * Mueve la plaza cuando la matrícula cambia de estado.
	 *
	 * Con Core y plaza enlazada manda la tabla; sin enlace (matrícula antigua o Core desactivado después)
	 * no se toca nada y sigue el recuento de siempre.
	 *
	 * @param int    $enrollment_id Matrícula.
	 * @param string $antes         Estado anterior.
	 * @param string $ahora         Estado nuevo.
	 * @return void
	 */
	private static function ajustar_plaza( int $enrollment_id, string $antes, string $ahora ): void {
		$ocupaba = in_array( $antes, self::OCCUPYING, true );
		$ocupa   = in_array( $ahora, self::OCCUPYING, true );

		if ( $ocupaba && ! $ocupa ) {
			Plazas_Courses::liberar_de( $enrollment_id );
			return;
		}

		if ( ! $ocupaba && $ocupa ) {
			Plazas_Courses::confirmar_de( $enrollment_id );
		}
	}

	/**
	 * Matrícula activa (o completada) de una persona en un curso.
	 *
	 * @param int $user_id   Persona.
	 * @param int $course_id Curso.
	 * @return int
	 */
	/**
	 * Una matrícula enviada a la papelera queda cancelada.
	 *
	 * @param int $post_id Entrada.
	 * @return void
	 */
	public static function al_papelera( int $post_id ): void {
		if ( CPT_Matricula::TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		// Se guarda el estado para poder devolverlo al restaurar: sin esto, una matrícula que va a
		// la papelera y vuelve se queda «cancelada» y el curso pide matricularse otra vez (courses#43).
		$estado = (string) CPT_Matricula::status( $post_id );

		if ( '' !== $estado && 'cancelada' !== $estado ) {
			update_post_meta( $post_id, CPT_Base::META_PREFIX . 'estado_antes_papelera', $estado );
		}

		update_post_meta( $post_id, CPT_Base::META_PREFIX . 'estado', 'cancelada' );
		self::ajustar_plaza( $post_id, $estado, 'cancelada' );
	}

	/**
	 * Devuelve el estado que tenía la matrícula antes de ir a la papelera.
	 *
	 * @param int $post_id Matrícula.
	 * @return void
	 */
	public static function al_restaurar( int $post_id ): void {
		if ( CPT_Matricula::TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$previo = (string) get_post_meta( $post_id, CPT_Base::META_PREFIX . 'estado_antes_papelera', true );

		// Las matrículas que se movieron a la papelera antes de que existiera este meta no lo tienen.
		// Sin esta caída, la restauración las dejaba en `draft` y el control de acceso —que solo mira
		// `publish`, `pending` y `private`— no las encontraba (courses#43).
		if ( '' === $previo ) {
			$previo = (string) get_post_meta( $post_id, CPT_Base::META_PREFIX . 'estado', true );
		}

		if ( '' !== $previo ) {
			$antes = (string) CPT_Matricula::status( $post_id );

			update_post_meta( $post_id, CPT_Base::META_PREFIX . 'estado', $previo );
			self::ajustar_plaza( $post_id, $antes, $previo );

			// WordPress devuelve la entrada al status que tenía guardado, que puede ser `draft`: una
			// matrícula activa en borrador no la encuentra el control de acceso y el curso vuelve a
			// pedir matrícula (courses#43).
			if ( in_array( $previo, array( 'activa', 'completada' ), true ) && 'publish' !== get_post_status( $post_id ) ) {
				wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'publish',
					)
				);
			}
		}

		delete_post_meta( $post_id, CPT_Base::META_PREFIX . 'estado_antes_papelera' );

		// La consulta de acceso pudo quedar cacheada con la matrícula fuera de juego.
		clean_post_cache( $post_id );
	}

	/**
	 * Matrícula activa (o completada) de una persona en un curso.
	 *
	 * @param int $user_id   Persona.
	 * @param int $course_id Curso.
	 * @return int
	 */
	public static function active_id( int $user_id, int $course_id ): int {
		$enrollment_id = self::find( $user_id, $course_id );
		if ( 0 === $enrollment_id ) {
			return 0;
		}
		$status = CPT_Matricula::status( $enrollment_id );
		return in_array( $status, array( 'activa', 'completada' ), true ) ? $enrollment_id : 0;
	}
}
