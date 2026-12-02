<?php
/**
 * Render a single nav item for learning area sidebar.
 *
 * @package Tutor\Templates
 * @subpackage LearningArea
 * @author Themeum <support@themeum.com>
 * @link https://themeum.com
 * @since 4.0.2
 */

defined( 'ABSPATH' ) || exit;

use Tutor\Components\SvgIcon;

$item         = $item ?? null;
$active       = $active ?? false;
$can_access   = $can_access ?? false;
$is_completed = $is_completed ?? false;
$type_label   = $type_label ?? '';
$icon         = $icon ?? '';
$status_class = $status_class ?? '';

if ( ! $item || ! is_a( $item, 'WP_Post' ) ) {
	return;
}

// Use the same verified state as the dashboard; sidebar indicators are read-only.
$bmb_class = function_exists( 'bmb_student_class' ) ? bmb_student_class( $item->ID ) : null;
$bmb_state = $bmb_class ? bmb_student_requirement_state( $item->ID, get_current_user_id() ) : null;
$bmb_quiz = false;
if ( ! $bmb_class && 'tutor_quiz' === $item->post_type && function_exists( 'bmb_student_curriculum' ) ) {
    foreach ( bmb_student_curriculum() as $module ) {
        foreach ( $module['classes'] as $class ) {
            if ( in_array( (int) $item->ID, $class['quizzes'], true ) ) {
                $bmb_quiz = true;
                break 2;
            }
        }
    }
}
if ( $bmb_state || $bmb_quiz ) {
    $can_access = bmb_student_can_access( $item->ID, get_current_user_id() );
    $is_completed = $bmb_state ? $bmb_state['complete'] : bmb_student_quiz_passed( $item->ID, get_current_user_id() );
    $icon = ! $can_access ? \TUTOR\Icon::LOCK_STROKE_2 : ( $bmb_quiz ? \TUTOR\Icon::QUIZ_2 : \TUTOR\Icon::COURSES );
    $status_class = '';
    $type_label = $bmb_quiz ? ( $is_completed ? 'Quiz passed' : 'Quiz to pass' ) : ( $is_completed ? 'Class complete' : 'Class in progress' );
}

$active_class = $active ? 'active' : '';
$item_title   = $item->post_title;
$allowed_html = array(
	'span' => array(
		'class' => array(),
	),
);
?>

<a
	href="<?php echo esc_url( get_permalink( $item->ID ) ); ?>"
	title="<?php echo esc_attr( $item_title ); ?>"
	<?php if ( $bmb_state ) : ?>data-bmb-sidebar-lesson="<?php echo esc_attr( $item->ID ); ?>"<?php endif; ?>
    <?php if ( $bmb_quiz ) : ?>data-bmb-sidebar-quiz="<?php echo esc_attr( $item->ID ); ?>"<?php endif; ?>
    class="<?php echo esc_attr( sprintf( 'tutor-learning-nav-item %s %s', $active_class, $status_class ) ); ?>"
>
	<?php if ( $bmb_state || $bmb_quiz ) : ?>
        <span class="bmb-sidebar-check <?php echo $is_completed ? 'is-complete' : ''; ?>" data-bmb-sidebar-check aria-hidden="true"><?php echo $is_completed ? '✓' : '○'; ?></span>
    <?php endif; ?>
    <?php SvgIcon::make()->name( $icon )->size( 20 )->render(); ?>
	<div class="tutor-overflow-hidden">
		<div><?php echo esc_html( $item_title ); ?></div>
		<div class="tutor-tiny-2 tutor-text-subdued" <?php if ( $bmb_state || $bmb_quiz ) : ?>data-bmb-sidebar-status<?php endif; ?>><?php echo wp_kses( $type_label, $allowed_html ); ?></div>
	</div>
</a>

<?php if ( $bmb_state && $can_access ) : ?>
    <?php $book = bmb_student_notebook( $item->ID ); ?>
    <div class="bmb-sidebar-requirements" data-bmb-sidebar-requirements="<?php echo esc_attr( $item->ID ); ?>">
        <?php if ( $book ) : ?>
        <a class="bmb-notebook-download" data-bmb-notebook="<?php echo esc_attr( $item->ID ); ?>" data-downloaded="<?php echo $bmb_state['notebook_downloaded'] ? 'true' : 'false'; ?>" href="<?php echo esc_url( bmb_student_notebook_url( $item->ID ) ); ?>" download>
            <?php echo esc_html( 'Download your Class ' . bmb_student_class_number( $item->ID ) . ' Notebook' ); ?>
            <span class="screen-reader-text" data-bmb-sidebar-notebook-status><?php echo $bmb_state['notebook_downloaded'] ? ' — Download recorded' : ' — Download required'; ?></span>
        </a>
        <?php endif; ?>
        <p data-bmb-sidebar-video-status><?php echo esc_html( $bmb_state['video_complete'] ? '✓ Full class video watched' : $bmb_state['percent'] . '% of class video watched' ); ?></p>
    </div>
<?php endif; ?>
