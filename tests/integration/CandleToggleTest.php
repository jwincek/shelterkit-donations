<?php
/**
 * Integration tests for the memorial candle toggle endpoint.
 *
 * An anonymous visitor's candles are a cookie, which anyone can clear or
 * forge, so the count follows a record kept for the visitor's address: one
 * candle per address and memorial. Otherwise clearing the cookie between
 * toggles would inflate `_skdon_candle_count` without bound (the rate limiter
 * only throttles to 1 request per 2s).
 *
 * The cookie says what the visitor sees, and so what a click means (#131).
 * When the record decided that too, a second visitor on the same address
 * clicked to light a candle and put out the first visitor's instead.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_UnitTestCase;
use WP_REST_Request;

use function Starter_Shelter\REST\toggle_candle;
use function Starter_Shelter\REST\get_rate_limit_key;

final class CandleToggleTest extends WP_UnitTestCase {

    public function set_up(): void {
        parent::set_up();
        require_once dirname( __DIR__, 2 ) . '/includes/rest/class-candles-controller.php';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        unset( $_COOKIE['skdon_candles'] );
    }

    public function tear_down(): void {
        unset( $_COOKIE['skdon_candles'], $_SERVER['HTTP_X_FORWARDED_FOR'] );
        parent::tear_down();
    }

    /** The visitor's cookie, as the browser sends it back. */
    private function cookie( array $memorials ): void {
        $_COOKIE['skdon_candles'] = wp_json_encode( $memorials );
    }

    /** The 2s rate limiter would 429 a rapid second toggle; clear it to model an attacker pacing requests. */
    private function bypass_rate_limit(): void {
        delete_transient( 'skdon_candle_rate_' . get_rate_limit_key() );
    }

    private function toggle( int $memorial_id ): array {
        $req = new WP_REST_Request( 'POST', '/shelter-donations/v1/candles/toggle' );
        $req->set_param( 'memorial_id', $memorial_id );
        return toggle_candle( $req )->get_data();
    }

    public function test_anonymous_cannot_inflate_count_by_clearing_cookie(): void {
        wp_set_current_user( 0 );
        $memorial = self::factory()->post->create( [ 'post_type' => 'skdon_memorial' ] );

        // First light: count 1, IP transient records it.
        $first = $this->toggle( $memorial );
        $this->assertTrue( $first['lit'] );
        $this->assertSame( 1, $first['count'] );

        // Attacker clears the cookie and paces past the rate limiter, then
        // toggles again, and again. The address already has its candle, so
        // each shows it lit without adding to the count.
        for ( $i = 0; $i < 3; $i++ ) {
            unset( $_COOKIE['skdon_candles'] );
            $this->bypass_rate_limit();

            $again = $this->toggle( $memorial );
            $this->assertTrue( $again['lit'] );
            $this->assertSame( 1, $again['count'], 'Count cannot be inflated past 1 by cookie clearing.' );
        }
    }

    public function test_someone_else_on_the_address_does_not_put_out_a_candle(): void {
        wp_set_current_user( 0 );
        $memorial = self::factory()->post->create( [ 'post_type' => 'skdon_memorial' ] );
        $this->assertSame( 1, $this->toggle( $memorial )['count'], 'Visitor A lights a candle.' );

        // Visitor B, on the same network, has no candle and clicks to light one.
        unset( $_COOKIE['skdon_candles'] );
        $this->bypass_rate_limit();
        $b = $this->toggle( $memorial );

        $this->assertTrue( $b['lit'], 'It put out A\'s candle, before.' );
        $this->assertSame( 1, $b['count'] );
        $this->assertContains( $memorial, $b['candles'], 'B sees the address\'s candle as lit.' );
    }

    public function test_a_visitor_puts_out_their_own_candle(): void {
        wp_set_current_user( 0 );
        $memorial = self::factory()->post->create( [ 'post_type' => 'skdon_memorial' ] );
        $this->toggle( $memorial );

        $this->cookie( [ $memorial ] );
        $this->bypass_rate_limit();
        $out = $this->toggle( $memorial );

        $this->assertFalse( $out['lit'] );
        $this->assertSame( 0, $out['count'] );
        $this->assertNotContains( $memorial, $out['candles'] );

        // And can light it again.
        $this->cookie( $out['candles'] );
        $this->bypass_rate_limit();
        $this->assertSame( 1, $this->toggle( $memorial )['count'] );
    }

    public function test_a_candle_already_out_for_the_address_goes_out_without_changing_the_count(): void {
        wp_set_current_user( 0 );
        $memorial = self::factory()->post->create( [ 'post_type' => 'skdon_memorial' ] );
        update_post_meta( $memorial, '_skdon_candle_count', 3 );

        // This visitor's cookie still has the candle, but someone else on the
        // address has put it out (or the visitor's address has changed).
        $this->cookie( [ $memorial ] );
        $out = $this->toggle( $memorial );

        $this->assertFalse( $out['lit'] );
        $this->assertSame( 3, $out['count'], 'The address had no candle to take away. Lighting it again would have added one.' );
    }

    public function test_behind_a_proxy_the_client_ip_filter_gives_each_visitor_their_address(): void {
        wp_set_current_user( 0 );
        $memorial = self::factory()->post->create( [ 'post_type' => 'skdon_memorial' ] );
        $_SERVER['REMOTE_ADDR'] = '10.0.0.1'; // The proxy, for every visitor.
        add_filter(
            'starter_shelter_client_ip',
            static fn ( ?string $ip ): ?string => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $ip
        );

        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
        $this->assertSame( 1, $this->toggle( $memorial )['count'] );

        unset( $_COOKIE['skdon_candles'] );
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.2';
        $second = $this->toggle( $memorial );

        $this->assertTrue( $second['lit'] );
        $this->assertSame( 2, $second['count'], 'Each has an address of their own, and a rate limit of their own.' );
    }

    public function test_logged_in_toggle_round_trips_via_user_meta(): void {
        $user = self::factory()->user->create();
        wp_set_current_user( $user );
        $memorial = self::factory()->post->create( [ 'post_type' => 'skdon_memorial' ] );

        $lit = $this->toggle( $memorial );
        $this->assertTrue( $lit['lit'] );
        $this->assertSame( 1, $lit['count'] );

        $this->bypass_rate_limit();

        $unlit = $this->toggle( $memorial );
        $this->assertFalse( $unlit['lit'] );
        $this->assertSame( 0, $unlit['count'] );
    }
}
