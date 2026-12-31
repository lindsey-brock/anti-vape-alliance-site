<?php
/**
 * Seed the editable About and Donate pages; preserve any existing pages and custom menu links.
 *
 * @package AVA_Alliance
 */
defined( 'ABSPATH' ) || exit;

function ava_info_page_url( $slug ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : '';
}

add_action( 'after_switch_theme', 'ava_seed_info_pages', 30 );
add_action( 'admin_init', 'ava_seed_info_pages', 30 );
function ava_seed_info_pages() {
	if ( get_option( 'ava_info_pages_v1' ) || ( ! current_user_can( 'edit_theme_options' ) && ! doing_action( 'after_switch_theme' ) ) ) {
		return;
	}

	$about = <<<'HTML'
<p class="ava-info-intro">The Anti-Vaping Alliance is a student-founded, student-led nonprofit bringing honest, peer-led vaping education to students, schools and families which began as an after-school club at their high-school in northern Virginia.</p>
<section class="ava-founders" aria-labelledby="founders-title">
  <div class="eyebrow">A message from our founders</div>
  <h2 id="founders-title">Why we started AVA.</h2>
  <p>The Anti-Vaping Alliance was created by founder Hudson Soto-Napoli and co-founders Rocco Nuzzo and “KK” Kaylin Rhudy.</p>
  <p>We started the AVA because we saw how normal vaping had become for kids our age, and how many younger students were running into it before anyone had an honest conversation with them about it. Most of what they heard came from social media or friends, not from someone who understood what middle school and high school is really like.</p>
  <p>We believe students listen to other students. So instead of waiting for someone else to lead that conversation, we decided to lead it ourselves.</p>
  <p>Our hope is that every younger student hears the facts about vaping before they ever feel pressure to try it, from people they can relate to. We want to grow a network of student-led clubs and chapters in high schools and middle schools, give teachers and families the tools to keep the conversation going, and show that young people can lead real change on the issues that affect their health.</p>
  <p>Whether you are a student, parent, teacher or community member, there is a place for you in AVA. Thank you for standing with us.</p>
  <p class="ava-founders-signature"><strong>Hudson Soto-Napoli, Rocco Nuzzo, “KK” Kaylin Rhudy</strong><br>Founders, Anti-Vaping Alliance</p>
</section>
<section class="ava-about-involved" aria-labelledby="about-involved-title">
  <div class="eyebrow">Get involved</div>
  <h2 id="about-involved-title">Bring AVA to your school.</h2>
  <p>Join a high school club, start a middle school chapter, or invite our students to speak at your next parent or community event.</p>
  <div class="buttons"><a class="btn primary" href="#pledge">Take the Pledge</a><a class="btn" href="mailto:info@antivapealliance.org">Contact Us</a></div>
</section>
HTML;
	$donate = <<<'HTML'
<section class="ava-donate-layout" aria-labelledby="donate-title">
  <div>
    <div class="eyebrow">Donate now</div>
    <h2 id="donate-title">Help students lead the conversation about vaping.</h2>
    <p>The Anti-Vaping Alliance is run by students who want younger kids to hear the facts about vaping from people they can relate to. Your gift helps us reach more classrooms, start new school chapters and keep our resources free for students, teachers and families.</p>
    <p>Every donation, big or small, helps a student-led movement grow. Thank you for standing with us.</p>
  </div>
  <aside class="ava-qr-card" aria-labelledby="scan-title">
    <h3 id="scan-title">Scan to donate</h3>
    <p>Open your banking app’s Zelle scanner and point your phone’s camera at the code.</p>
    <img class="ava-donation-qr" src="{{QR_URL}}" width="128" height="128" alt="Zelle payment QR code for Anti Vaping Alliance Inc" decoding="async">
    <p class="ava-qr-recipient"><strong>Anti Vaping Alliance Inc</strong></p>
    <a class="ava-qr-download" href="{{QR_URL}}" download>Save QR code</a>
  </aside>
</section>
<section class="ava-gift-impact" aria-labelledby="gift-impact-title">
  <h2 id="gift-impact-title">Your gift helps us</h2>
  <div class="grid ava-impact-grid">
    <article class="card"><h3>Visit more classrooms.</h3><p>Peer-led talks for elementary and middle school students.</p></article>
    <article class="card"><h3>Start new chapters.</h3><p>Support for students launching AVA at their own schools.</p></article>
    <article class="card"><h3>Keep resources free.</h3><p>Curriculum, handouts and family guides at no cost.</p></article>
  </div>
</section>
<p class="ava-donate-note">The Anti-Vaping Alliance is a registered 501(c)(3) nonprofit organization. Donations are tax-deductible to the extent allowed by law.</p>
HTML;
	$donate = str_replace( '{{QR_URL}}', esc_url( AVA_URI . '/assets/images/zelle-ava-qr.png' ), $donate );
	$pages = array(
		'about'  => array( 'About Us', 'Meet the students behind AVA.', $about ),
		'donate' => array( 'Donate', '', $donate ),
	);
	foreach ( $pages as $slug => $details ) {
		if ( ! get_page_by_path( $slug, OBJECT, 'page' ) ) {
			$id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $details[0],
				'post_excerpt' => $details[1],
				'post_content' => '<!-- wp:html -->' . "\n" . $details[2] . "\n" . '<!-- /wp:html -->',
			), true );
			if ( is_wp_error( $id ) ) {
				return;
			}
		}
	}

	// The original Support AVA program button now points to the Donate page.
	$donate_url = ava_info_page_url( 'donate' );
	if ( $donate_url ) {
		foreach ( get_posts( array( 'post_type' => 'ava_program', 'post_status' => 'any', 'numberposts' => -1 ) ) as $program ) {
			$label = get_post_meta( $program->ID, '_ava_btn_label', true );
			$url   = get_post_meta( $program->ID, '_ava_btn_url', true );
			if ( 'Support AVA' === $label && ( ava_zelle_url() === $url || '#contact' === $url ) ) {
				update_post_meta( $program->ID, '_ava_btn_url', $donate_url );
			}
		}
	}

	update_option( 'ava_info_pages_v1', 1, false );
}

/**
 * Make the starter About menu a dropdown, including the original Mission link.
 * Works for new installs and upgrades from the previous single-link preview.
 * Only the named starter menu and its matching About/Mission items are touched.
 */
add_action( 'after_switch_theme', 'ava_upgrade_about_menu', 40 );
add_action( 'admin_init', 'ava_upgrade_about_menu', 40 );
function ava_upgrade_about_menu() {
	if ( get_option( 'ava_about_menu_v2' ) || ( ! current_user_can( 'edit_theme_options' ) && ! doing_action( 'after_switch_theme' ) ) ) {
		return;
	}
	$about_page = get_page_by_path( 'about', OBJECT, 'page' );
	$menu       = wp_get_nav_menu_object( 'AVA Main Menu' );
	if ( ! $menu || ! $about_page || 'publish' !== $about_page->post_status ) {
		return;
	}
	$about_url = get_permalink( $about_page );
	$items     = (array) wp_get_nav_menu_items( $menu->term_id );
	$parent    = null;
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent ) {
			continue;
		}
		$is_about = 'About' === $item->title &&
			( ( 'post_type' === $item->type && 'page' === $item->object && (int) $item->object_id === (int) $about_page->ID ) ||
				( 'custom' === $item->type && $about_url === $item->url ) );
		$is_old_mission = 'Mission' === $item->title && 'custom' === $item->type && '#mission' === $item->url;
		if ( $is_about || $is_old_mission ) {
			$parent = $item;
			break;
		}
	}
	// Leave independently customized navigation alone.
	if ( ! $parent ) {
		update_option( 'ava_about_menu_v2', 1, false );
		return;
	}
	if ( 'Mission' === $parent->title ) {
		$result = wp_update_nav_menu_item( $menu->term_id, $parent->ID, array(
			'menu-item-title'     => 'About',
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $about_page->ID,
			'menu-item-position'  => (int) $parent->menu_order,
			'menu-item-status'    => 'publish',
		) );
		if ( is_wp_error( $result ) ) {
			return;
		}
	}
	$has_about   = false;
	$has_mission = false;
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent !== (int) $parent->ID ) {
			continue;
		}
		if ( 'About Us' === $item->title &&
			( ( 'post_type' === $item->type && 'page' === $item->object && (int) $item->object_id === (int) $about_page->ID ) || $about_url === $item->url ) ) {
			$has_about = true;
		}
		if ( 'Mission' === $item->title && in_array( $item->url, array( '#mission', home_url( '/' ) . '#mission' ), true ) ) {
			$has_mission = true;
		}
	}
	if ( ! $has_about ) {
		$result = wp_update_nav_menu_item( $menu->term_id, 0, array(
			'menu-item-title'     => 'About Us',
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $about_page->ID,
			'menu-item-parent-id' => $parent->ID,
			'menu-item-status'    => 'publish',
		) );
		if ( is_wp_error( $result ) ) {
			return;
		}
	}
	if ( ! $has_mission ) {
		$result = wp_update_nav_menu_item( $menu->term_id, 0, array(
			'menu-item-title'     => 'Mission',
			'menu-item-type'      => 'custom',
			'menu-item-url'       => '#mission',
			'menu-item-parent-id' => $parent->ID,
			'menu-item-status'    => 'publish',
		) );
		if ( is_wp_error( $result ) ) {
			return;
		}
	}
	update_option( 'ava_about_menu_v2', 1, false );
}
