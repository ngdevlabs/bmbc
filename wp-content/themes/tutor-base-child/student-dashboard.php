<?php
/** Student learning home. All progress belongs to the authenticated current user. */
defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();
$modules = bmb_student_curriculum();
$classes = array();
$states = array();
$next_id = 0;
foreach ( $modules as $module ) {
    foreach ( $module['classes'] as $id => $class ) {
        $classes[ $id ] = $class;
        $states[ $id ] = bmb_student_class_status( $class, $user->ID );
        if ( $states[ $id ]['complete'] ) {
            bmb_student_sync_completion( $id, $user->ID );
        } elseif ( ! $next_id ) {
            $next_id = $id;
        }
    }
}
$requested_id = absint( $_GET['class'] ?? 0 );
$selected_id = isset( $classes[ $requested_id ] ) ? $requested_id : ( $next_id ?: (int) array_key_first( $classes ) );
$checkout = class_exists( 'TLP_Access_Control' ) ? TLP_Access_Control::get_course_checkout_url( bmb_student_course_id() ) : get_permalink( bmb_student_course_id() );
get_header();
?>
<main id="bmb-student-dashboard" class="bmb-student-dashboard">
    <div class="bmb-dashboard-container">
        <?php bmb_student_navigation(); ?>

        <div class="bmb-dashboard-banner">
            <h1 class="screen-reader-text">Bible Mastery Boot Camp student dashboard</h1>
            <img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/course-banner.png' ); ?>" alt="Bible Mastery Boot Camp" width="1024" height="223">
        </div>

        <section id="bmb-syllabus" class="bmb-syllabus" aria-labelledby="bmb-syllabus-title">
            <div class="bmb-syllabus-heading"><div><p class="bmb-eyebrow">YOUR LEARNING PATH</p><h2 id="bmb-syllabus-title">Course syllabus</h2></div><div class="bmb-class-filters" role="group" aria-label="Filter classes"><button type="button" data-bmb-filter="all" aria-pressed="true">All classes</button><button type="button" data-bmb-filter="completed" aria-pressed="false">Completed</button></div></div>
            <p data-bmb-no-completed class="bmb-filter-empty" hidden>No completed classes yet. Download the notebook, watch the full class video, and pass its quiz to get started.</p>
            <?php foreach ( $modules as $index => $module ) : ?>
                <?php $module_completed = count( array_filter( $module['classes'], static fn( $class ) => $states[ $class['lesson']->ID ]['complete'] ) ); ?>
                <details class="bmb-module" <?php echo isset( $module['classes'][ $selected_id ] ) ? 'open' : ''; ?> data-bmb-module>
                    <summary><span class="bmb-module-number"><?php echo esc_html( str_pad( $index + 1, 2, '0', STR_PAD_LEFT ) ); ?></span><span class="bmb-module-name"><?php echo esc_html( $module['topic']->post_title ); ?><small><span data-bmb-module-count><?php echo esc_html( $module_completed ); ?></span> of <?php echo esc_html( count( $module['classes'] ) ); ?> classes complete</small></span><span class="bmb-module-chevron" aria-hidden="true">⌄</span></summary>
                    <ol class="bmb-class-list">
                        <?php foreach ( $module['classes'] as $id => $class ) : ?>
                            <?php $s = $states[ $id ]; $label = $s['complete'] ? 'Completed' : ( ! $s['accessible'] ? 'Access required' : ( $s['notebook_downloaded'] || $s['video']['percent'] > 0 || $s['quiz_passed'] ? 'In progress' : 'Not started' ) ); ?>
                            <li data-bmb-class="<?php echo esc_attr( $id ); ?>" data-complete="<?php echo $s['complete'] ? 'true' : 'false'; ?>" class="<?php echo $selected_id === $id ? 'bmb-class-current' : ''; ?>">
                                <span class="bmb-class-indicator <?php echo $s['complete'] ? 'is-complete' : ''; ?>" aria-hidden="true"><?php echo $s['complete'] ? '✓' : '○'; ?></span>
                                <div class="bmb-class-links">
                                    <a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><strong><?php echo esc_html( $class['lesson']->post_title ); ?></strong><span data-bmb-class-detail><?php if ( $s['grandfathered'] ) : ?>Previous completion preserved<?php else : ?><?php echo esc_html( $s['video']['percent'] ); ?>% watched · <?php echo $s['quiz_passed'] ? 'Quiz passed' : 'Quiz to pass'; ?><?php endif; ?></span></a>
                                    <a class="bmb-class-instructions" href="<?php echo esc_url( $s['accessible'] ? get_permalink( $id ) : $checkout ); ?>"><?php echo $s['accessible'] ? 'Read Class Instructions →' : 'View course access →'; ?></a>
                                </div>
                                <span class="bmb-class-status" data-bmb-class-status><?php echo esc_html( $label ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </details>
            <?php endforeach; ?>
        </section>
    </div>
</main>
<?php get_footer(); ?>
