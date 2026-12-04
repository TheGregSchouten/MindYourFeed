<?php
/**
 * Mind Your Feed – nieuwsbriefformulier automatisch na de "lees verder"-plek (<!--more-->)
 *
 * In WPCode:
 *   - Nieuwe snippet → "Add Your Custom Code (New Snippet)" → Code Type: PHP Snippet
 *   - Titel: "Nieuwsbrief – formulier na more-tag"
 *   - Plak alles hieronder ZONDER de eerste regel "<?php" (WPCode voegt die zelf toe)
 *   - Insertion: Auto Insert → Location: Run Everywhere
 *   - Eerst opslaan als INACTIEF, instellingen hieronder controleren, dan activeren
 *
 * Werking:
 *   - Alleen op losse berichten (geen pagina's, overzichten, feed, beheer of API)
 *   - Plaatst het formulier direct NA de alinea waarin <!--more--> staat
 *     (WordPress maakt daar <span id="more-…"></span> van)
 *   - Berichten zonder more-tag (87 van 2.132): na alinea $terugval_na_alinea, of overslaan bij 0
 *   - Staat het formulier al in het bericht (handmatig geplaatst), dan wordt het niet nog eens toegevoegd
 *   - Werkt de shortcode niet (lege uitvoer), dan gebeurt er niets
 *
 * Uitzetten: snippet op inactief zetten in WPCode. Er wordt niets in de berichten zelf opgeslagen.
 * Let op: WP Rocket bewaart pagina's in de cache. Een wijziging is pas zichtbaar als de cache
 * van die pagina is geleegd (of na het verlopen van de cache, ±10 uur).
 */

add_filter( 'the_content', 'myf_nieuwsbrief_na_more', 20 );

function myf_nieuwsbrief_na_more( $content ) {

	/* ---------- instellingen ---------- */
	$shortcode          = '[wpcode id="34017"]'; // WPCode-snippet met het kerstrecepten-formulier
	$alleen_ids         = array( 33918 ); // TESTMODUS: alleen deze bericht-ID's (33918 = Aardappels uit de oven). array() = alle berichten
	$terugval_na_alinea = 2;              // berichten zonder more-tag: na deze alinea; 0 = overslaan
	/* ---------------------------------- */

	if ( is_admin() || is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $content;
	}
	if ( ! empty( $alleen_ids ) && ! in_array( (int) get_the_ID(), $alleen_ids, true ) ) {
		return $content;
	}
	if ( false !== strpos( $content, 'myf-nieuwsbrief' ) ) {
		return $content; // staat er al
	}

	$formulier = do_shortcode( $shortcode );
	if ( '' === trim( $formulier ) || $formulier === $shortcode ) {
		return $content; // shortcode levert niets op
	}
	$blok = "\n" . '<div class="myf-nieuwsbrief-plek" style="margin:28px 0;">' . $formulier . '</div>' . "\n";

	// 1) Na de alinea met het more-ankerpunt
	if ( preg_match( '/<span id="more-\d+"><\/span>/', $content, $m, PREG_OFFSET_CAPTURE ) ) {
		$na         = $m[0][1] + strlen( $m[0][0] );
		$p_einde    = stripos( $content, '</p>', $na );
		$volgende_p = stripos( $content, '<p', $na );
		// Sluit de alinea af als die eerst komt; anders direct na het ankerpunt
		$plek = ( false !== $p_einde && ( false === $volgende_p || $p_einde < $volgende_p ) ) ? $p_einde + 4 : $na;
		return substr( $content, 0, $plek ) . $blok . substr( $content, $plek );
	}

	// 2) Geen more-tag: na alinea X
	if ( $terugval_na_alinea > 0 ) {
		$offset = 0;
		for ( $i = 1; $i <= $terugval_na_alinea; $i++ ) {
			$pos = stripos( $content, '</p>', $offset );
			if ( false === $pos ) {
				return $content; // te weinig alinea's: overslaan
			}
			$offset = $pos + 4;
		}
		return substr( $content, 0, $offset ) . $blok . substr( $content, $offset );
	}

	return $content;
}
