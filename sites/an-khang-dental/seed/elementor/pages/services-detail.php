<?php
/**
 * T12 – the three Service posts (CPT akd_service, shared template akd-child/single-akd_service.php):
 * Braces & Aligners, Dental Implants, Teeth Whitening. Body built with Elementor (why / how / who),
 * meta (catalog key, duration, price note, FAQ, meta description), excerpt and featured image.
 * The template adds the hero, price note, FAQ, the booking form (#book) and two related services.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/services-detail.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_services = array(
	'braces-aligners' => array(
		'title'    => 'Braces & Aligners',
		'author'   => 'marcus.tran',
		'image'    => 'braces-aligners',
		'excerpt'  => 'A straighter, healthier bite planned around your goals, with metal, ceramic or clear aligner options.',
		'duration' => '12 to 24 months',
		'note'     => 'Metal braces from [akd_price service="braces-aligners"], ceramic braces from [akd_price item="ceramic-braces"], clear aligners from [akd_price item="clear-aligners"]. Final price is confirmed after your exam.',
		'meta'     => 'Metal braces, ceramic braces and clear aligners in San Jose, planned by our orthodontist with a 3D scan. From [akd_price service="braces-aligners"]; most plans take 12 to 24 months.',
		'why_h'    => 'Why straighten your teeth',
		'why'      => 'Crowded or gapped teeth are harder to clean, and an uneven bite can wear teeth down or strain your jaw. Orthodontic treatment moves teeth gradually into a position that is easier to keep healthy, and most patients tell us they smile more freely once it is done. We also look at how your teeth meet when you chew, not only how they look.',
		'checks'   => array(
			'Metal braces: the most precise option for complex bites',
			'Ceramic braces: tooth-coloured brackets that are harder to spot',
			'Clear aligners: removable trays you change every one to two weeks',
			'Check-ins every 4 to 8 weeks, including early-morning and Saturday times',
		),
		'how_h'    => 'How treatment works',
		'steps'    => array(
			array( 'Consultation and scan.', 'We take photos, X-rays and a 3D scan, then talk through your goals and any worries you have.' ),
			array( 'Your plan.', 'Dr. Tran recommends braces or aligners, shows you a preview of the expected result, and gives you a written estimate and timeline.' ),
			array( 'Active treatment and retainers.', 'Regular adjustments keep things on track. At the end you receive retainers so your new smile stays in place. Most people keep wearing them at night for the long term.' ),
		),
		'who_h'    => 'Who it is for',
		'who'      => 'Teens and adults with crowding, gaps, an overbite, an underbite or a crossbite are usually good candidates. Most plans take 12 to 24 months, depending on how far teeth need to move and, with aligners, how many hours a day you wear them. Healthy gums matter, so we may suggest a cleaning before you start. Your orthodontist confirms the timeline after your exam. Adults are never too old for treatment, and clear aligners make it easy to keep orthodontics low-key at work.',
		'faq'      => array(
			array( 'Are aligners right for everyone?', 'Aligners suit many cases, but some bite problems are easier to correct with braces. Dr. Tran explains the best fit for you after your exam and 3D scan.' ),
			array( 'Can I whiten my teeth during treatment?', 'We usually recommend whitening after treatment so the colour is even. Ask us and we will plan the order of treatments with you.' ),
			array( 'Do you offer payment plans?', 'Yes. We can split the cost into monthly payments and go through the options with you before you start.' ),
		),
	),
	'dental-implants' => array(
		'title'    => 'Dental Implants',
		'author'   => 'linh.nguyen',
		'image'    => 'implant-crown',
		'excerpt'  => 'A permanent, natural-looking replacement for a missing tooth, planned with a 3D scan and finished with a custom crown.',
		'duration' => '3 to 6 months, usually 3 visits',
		'note'     => 'Dental implant from [akd_price service="dental-implants"] per implant, including the crown. Bone grafting, if needed, is quoted separately after your scan.',
		'meta'     => 'Dental implants in San Jose from [akd_price service="dental-implants"] per implant: consultation and 3D scan, gentle placement, and a custom porcelain crown.',
		'why_h'    => 'Why choose an implant',
		'why'      => 'An implant replaces the root of a missing tooth with a small titanium post that bonds with your jawbone. Topped with a custom crown, it looks, feels and works like a natural tooth. Unlike a bridge, it does not rely on the teeth next to it, and it helps keep the jawbone healthy. It is also easy to clean: you brush and floss it like any other tooth.',
		'checks'   => array(
			'Chew and smile with confidence, without a removable denture',
			'No need to reshape the healthy teeth next to the gap',
			'Crown shade matched to your own teeth',
			'Planned with low-dose 3D imaging for a precise, gentle placement',
		),
		'how_h'    => 'Three steps to a new tooth',
		'steps'    => array(
			array( 'Consultation and 3D scan.', 'Dr. Hoang checks your gums and bone with a 3D scan, explains your options and gives you a written estimate.' ),
			array( 'Implant placement.', 'Under local anaesthetic, the implant post is placed in a short visit. Most patients return to work the next day, then the implant heals for a few months. You go home with written aftercare instructions and a direct number to call.' ),
			array( 'Your crown.', 'Once the implant has bonded with the bone, we fit a custom porcelain crown and check your bite.' ),
		),
		'who_h'    => 'Who it is for',
		'who'      => 'Implants suit most adults who are missing one or more teeth and have healthy gums. If bone has shrunk after an old extraction, a small graft may be needed first; your scan shows us. Smoking and some health conditions slow healing, so we talk through your medical history at the consultation, not online. If an implant is not the right choice for you, we explain bridges and partial dentures as alternatives, with prices for each.',
		'faq'      => array(
			array( 'Does getting an implant hurt?', 'The area is fully numbed, so most people feel pressure rather than pain. Afterwards, mild soreness for a few days is common and usually eased with over-the-counter pain relief.' ),
			array( 'How long does the whole process take?', 'Usually three to six months from placement to crown, because the implant needs time to bond with the bone. You will not be left with a visible gap in the meantime.' ),
			array( 'Is the crown included in the price?', 'Yes. The starting price of [akd_price service="dental-implants"] per implant includes the post and the crown. Grafting or extra imaging, if needed, is quoted before treatment.' ),
		),
	),
	'teeth-whitening' => array(
		'title'    => 'Teeth Whitening',
		'author'   => 'linh.nguyen',
		'image'    => 'teeth-whitening',
		'excerpt'  => 'A brighter smile in one 60-minute visit, or a custom take-home kit you use at your own pace.',
		'duration' => '60 minutes in the chair',
		'note'     => 'In-office whitening [akd_price service="teeth-whitening"] per visit; custom take-home kit [akd_price item="take-home-whitening-kit"]. Final price is confirmed after your exam.',
		'meta'     => 'Professional teeth whitening in San Jose: one 60-minute in-office visit from [akd_price service="teeth-whitening"], or a custom take-home kit for [akd_price item="take-home-whitening-kit"]. Gentle on sensitive teeth.',
		'why_h'    => 'Why whiten with a dentist',
		'why'      => 'Coffee, tea and time leave stains that brushing cannot reach. Professional whitening uses stronger, carefully applied gels and trays made for your teeth, so results are faster and more even than with store-bought strips, and your gums stay protected. We also check for decay or worn fillings first, because whitening gel on an untreated cavity can be painful.',
		'checks'   => array(
			'In-office whitening: a visibly brighter smile in one 60-minute visit',
			'Take-home kit: custom trays and gel for 10 to 14 days at your own pace',
			'Shade checked before and after, so you can see the difference',
			'A gentler plan for sensitive teeth',
		),
		'how_h'    => 'How it works',
		'steps'    => array(
			array( 'Check-up first.', 'We make sure your teeth and gums are healthy and explain what whitening can and cannot change, such as crowns or fillings.' ),
			array( 'Whitening.', 'In the chair, we protect your gums and apply the gel in short rounds. For the kit, we scan your teeth and make trays that fit.' ),
			array( 'Keep it bright.', 'We share simple tips and offer a top-up gel, so your result lasts. Avoid coffee, tea and red wine for 48 hours after a session.' ),
		),
		'who_h'    => 'Who it is for',
		'who'      => 'Whitening works best on natural teeth with yellow or brown staining from food, drinks or age. It does not change the colour of crowns, veneers or fillings, and it is not recommended during pregnancy. If your teeth are sensitive, we start with a lower-strength gel and space out the sessions. Results vary from person to person, and we will tell you honestly what to expect before you start.',
		'faq'      => array(
			array( 'How long do results last?', 'Usually one to three years, depending on what you eat and drink. A short top-up with your trays keeps the shade bright.' ),
			array( 'Will whitening make my teeth sensitive?', 'Some people feel mild, temporary sensitivity. We check your teeth first and can use a gentler gel or desensitising treatment.' ),
			array( 'Which option should I choose?', 'In-office whitening is fastest. The take-home kit costs less and suits people who prefer to whiten gradually. Many patients start in the chair and use the kit for top-ups.' ),
		),
	),
);

$akd_count = 0;
foreach ( $akd_services as $akd_key => $akd_s ) {
	$akd_k = 'service/' . $akd_key;

	// Check list and Steps widgets (akd-core): every line edited in place, items in a Repeater.
	$akd_checks = array();
	foreach ( $akd_s['checks'] as $akd_n => $akd_line ) {
		$akd_checks[] = array(
			'_id'  => akd_c_item_id( $akd_k . '/checks/' . $akd_n ),
			'text' => esc_html( $akd_line ),
		);
	}
	$akd_steps = array();
	foreach ( $akd_s['steps'] as $akd_n => $akd_step ) {
		$akd_steps[] = array(
			'_id'   => akd_c_item_id( $akd_k . '/steps/' . $akd_n ),
			'title' => esc_html( $akd_step[0] ),
			'text'  => esc_html( $akd_step[1] ),
		);
	}

	$akd_elements = array(
		akd_seed_container(
			$akd_k . '/body',
			array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'flex_gap'       => akd_seed_gap( 20 ),
				'padding'        => akd_seed_dims( 0 ),
				'css_classes'    => 'akd-service-body',
			),
			array(
				akd_c_heading( $akd_k . '/why-h', esc_html( $akd_s['why_h'] ), 'h2', 'akd-h2', 'text' ),
				akd_c_text( $akd_k . '/why', '<p>' . esc_html( $akd_s['why'] ) . '</p>', 'akd-body', 'text' ),
				akd_seed_widget( $akd_k . '/checks', 'akd-check-list', array( 'items' => $akd_checks ) ),
				akd_c_heading( $akd_k . '/how-h', esc_html( $akd_s['how_h'] ), 'h2', 'akd-h2', 'text' ),
				akd_seed_widget( $akd_k . '/steps', 'akd-steps', array( 'steps' => $akd_steps ) ),
				akd_c_heading( $akd_k . '/who-h', esc_html( $akd_s['who_h'] ), 'h2', 'akd-h2', 'text' ),
				akd_c_text( $akd_k . '/who', '<p>' . esc_html( $akd_s['who'] ) . '</p>', 'akd-body', 'text' ),
			)
		),
	);

	$akd_problems = akd_seed_audit( $akd_elements );
	if ( $akd_problems ) {
		WP_CLI::error( implode( '; ', $akd_problems ) );
	}

	$akd_author = get_user_by( 'login', $akd_s['author'] );
	$akd_plain  = $akd_s['why'] . "\n\n" . implode( "\n", $akd_s['checks'] ) . "\n\n" . $akd_s['who'];

	$akd_id = akd_seed_upsert(
		array(
			'seed_key'      => $akd_k,
			'post_type'     => 'akd_service',
			'title'         => $akd_s['title'],
			'slug'          => $akd_key,
			'status'        => 'publish',
			'author'        => $akd_author ? $akd_author->ID : 0,
			'content'       => $akd_plain,
			'excerpt'       => $akd_s['excerpt'],
			'elements'      => $akd_elements,
			'template_type' => 'wp-post',
			'page_template' => 'default',
		)
	);
	if ( ! $akd_id ) {
		WP_CLI::error( 'Service could not be saved: ' . $akd_s['title'] );
	}

	$akd_faq = array();
	foreach ( $akd_s['faq'] as $akd_qa ) {
		$akd_faq[] = $akd_qa[0] . "\n" . $akd_qa[1];
	}
	update_post_meta( $akd_id, 'akd_service_key', $akd_key );
	update_post_meta( $akd_id, 'akd_duration', $akd_s['duration'] );
	update_post_meta( $akd_id, 'akd_price_note', $akd_s['note'] );
	update_post_meta( $akd_id, 'akd_service_faq', implode( "\n\n", $akd_faq ) );
	update_post_meta( $akd_id, 'akd_meta_description', $akd_s['meta'] );

	$akd_thumb = akd_c_image( $akd_s['image'] );
	if ( $akd_thumb && (int) get_post_thumbnail_id( $akd_id ) !== $akd_thumb ) {
		set_post_thumbnail( $akd_id, $akd_thumb );
	}

	// Word count of the Elementor body (target 250–350, PLAN section 7).
	$akd_words = str_word_count( wp_strip_all_tags( $akd_s['why_h'] . ' ' . $akd_s['why'] . ' ' . implode( ' ', $akd_s['checks'] ) . ' ' . $akd_s['how_h'] . ' ' . implode( ' ', array_merge( ...$akd_s['steps'] ) ) . ' ' . $akd_s['who_h'] . ' ' . $akd_s['who'] ) );
	WP_CLI::log( sprintf( '  %s: %d words in the Elementor body', $akd_s['title'], $akd_words ) );
	++$akd_count;
}

WP_CLI::success( sprintf( '%d services saved.', $akd_count ) );
