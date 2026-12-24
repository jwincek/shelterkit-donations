<?php
/**
 * Campaign Card Block - Server-side render.
 *
 * Shows the campaign chosen in the block's settings, or with none chosen,
 * the first active campaign.
 *
 * @package Starter_Shelter
 * @subpackage Blocks
 * @since 1.0.0
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content.
 * @var WP_Block $block      Block instance.
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Blocks\CampaignCard;

defined( 'ABSPATH' ) || exit;

use Starter_Shelter\Helpers;

// Cast: the editor's preview sends a number attribute as a float (#114).
// Campaigns are terms, not posts, so a Query Loop's post is never one: the
// block used to look for one there, and declared usesContext for it (#119).
$campaign_id = (int) ( $attributes['campaignId'] ?? 0 );

// If no campaign, get active campaigns and use the first one.
if ( ! $campaign_id ) {
    $campaigns = get_terms( [
        'taxonomy'   => 'skdon_campaign',
        'hide_empty' => false,
        'number'     => 1,
        'meta_query' => [
            [
                'key'     => '_skdon_end_date',
                'value'   => wp_date( 'Y-m-d' ),
                'compare' => '>=',
                'type'    => 'DATE',
            ],
        ],
    ] );

    if ( ! empty( $campaigns ) && ! is_wp_error( $campaigns ) ) {
        $campaign_id = $campaigns[0]->term_id;
    }
}

// If no campaign found, show placeholder.
if ( ! $campaign_id ) {
    $wrapper_attributes = get_block_wrapper_attributes( [
        'class' => 'sd-campaign-card sd-campaign-card--empty',
    ] );

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $wrapper_attributes is escaped markup from get_block_wrapper_attributes().
    echo '<div ' . $wrapper_attributes . '>';
    echo '<p>' . esc_html__( 'No active campaign found.', 'shelterkit-donations' ) . '</p>';
    echo '</div>';
    return;
}

// Pull type-aware progress through the single-source ability. Falls
// back to the older block-binding helper if the ability isn't
// registered for some reason (older WP without abilities API, etc.).
$progress = function_exists( 'wp_get_ability' )
    ? wp_get_ability( 'shelter-reports/campaign-progress' )
    : null;
$prog_data = $progress ? $progress->execute( [ 'campaign_id' => $campaign_id ] ) : null;

if ( ! $prog_data || is_wp_error( $prog_data ) ) {
    // Last-resort fallback: hydrate manually from term + term meta.
    $campaign = get_term( $campaign_id, 'skdon_campaign' );
    if ( ! $campaign || is_wp_error( $campaign ) ) {
        return;
    }
    $goal     = (float) get_term_meta( $campaign_id, '_skdon_goal', true );
    $end_date = (string) get_term_meta( $campaign_id, '_skdon_end_date', true );
    $prog_data = [
        'name'                => $campaign->name,
        'type'                => (string) ( get_term_meta( $campaign_id, '_skdon_campaign_type', true ) ?: 'donation_drive' ),
        'goal'                => $goal,
        'goal_unit'           => 'currency',
        'goal_formatted'      => Helpers\format_currency( $goal ),
        'raised'              => 0.0,
        'raised_formatted'    => Helpers\format_currency( 0 ),
        'member_count'        => 0,
        'progress'            => 0.0,
        'remaining'           => $goal,
        'remaining_formatted' => Helpers\format_currency( $goal ),
        'end_date'            => $end_date,
        'is_active'           => Helpers\is_campaign_active( (string) $end_date ),
    ];
}

$is_member_drive = 'members' === ( $prog_data['goal_unit'] ?? 'currency' );

// Compose the per-card display fields the existing template expects.
// The "value" line beside "Raised" / "Members joined" labels comes from
// raised_formatted (for $) or member_count (for member drives).
$campaign_data = [
    'id'                  => $campaign_id,
    'name'                => $prog_data['name'] ?? '',
    'description'         => get_term( $campaign_id, 'skdon_campaign' )?->description ?? '',
    'type'                => $prog_data['type'] ?? 'donation_drive',
    'goal_unit'           => $prog_data['goal_unit'] ?? 'currency',
    'goal'                => $prog_data['goal'] ?? 0,
    'goal_formatted'      => $prog_data['goal_formatted'] ?? '',
    'raised'              => $prog_data['raised'] ?? 0,
    'raised_formatted'    => $prog_data['raised_formatted'] ?? '',
    'member_count'        => (int) ( $prog_data['member_count'] ?? 0 ),
    'progress'            => round( (float) ( $prog_data['progress'] ?? 0 ), 1 ),
    'remaining'           => $prog_data['remaining'] ?? 0,
    'remaining_formatted' => $prog_data['remaining_formatted'] ?? '',
    'end_date'            => $prog_data['end_date'] ?? '',
    'end_date_formatted'  => ! empty( $prog_data['end_date'] ) ? Helpers\format_date( $prog_data['end_date'] ) : '',
    'is_active'           => $prog_data['is_active'] ?? true,
    // Distinct donors, from the same ability; 0 for a membership drive (#117).
    'donor_count'         => (int) ( $prog_data['donor_count'] ?? 0 ),
];

// Block settings.
$show_goal        = $attributes['showGoal'] ?? true;
$show_raised      = $attributes['showRaised'] ?? true;
$show_donors      = $attributes['showDonors'] ?? true;
$show_end_date    = $attributes['showEndDate'] ?? true;
$show_donate_btn  = $attributes['showDonateButton'] ?? true;
$heading_tag      = Helpers\heading_tag( $attributes ); // The campaign name's (#173).
$progress_color   = \ShelterKit_Profile::block_color( null, $attributes['progressBarColor'] ?? null ) ?: '#059669';
$progress_text_on = \Starter_Shelter\Helpers\text_on_color( $progress_color );

// Generate unique ID for animations.
$block_id = 'campaign-card-' . wp_unique_id();

// This card's figures, in its own context. They used to be one shared
// `state.campaign`, so with several cards on a page every card showed the
// last one's progress, total and donors once the page loaded (#64).
$progress_text = $campaign_data['progress'] . '%';
$context       = [
    'campaignId'    => $campaign_id,
    'campaign'      => [
        'id'               => $campaign_id,
        'name'             => $campaign_data['name'],
        'progress'         => $campaign_data['progress'],
        'raised_formatted' => $campaign_data['raised_formatted'],
        'donor_count'      => $campaign_data['donor_count'],
        'member_count'     => $campaign_data['member_count'],
    ],
    'progressWidth' => $progress_text,
    'progressText'  => $progress_text,
    'isAnimated'    => false,
];

// Build wrapper attributes.
$wrapper_classes = [
    'sd-campaign-card',
    $campaign_data['is_active'] ? 'is-active' : 'is-ended',
];

$wrapper_attributes = get_block_wrapper_attributes( [
    'class'               => implode( ' ', $wrapper_classes ),
    'id'                  => $block_id,
    'style'               => '--sd-progress-color: ' . esc_attr( $progress_color )
        . '; --sd-on-progress: ' . esc_attr( $progress_text_on['on'] )
        . '; --sd-progress-away: ' . esc_attr( $progress_text_on['away'] ),
    'data-wp-interactive' => 'shelter-donations/campaign-card',
    'data-wp-init'        => 'callbacks.init',
] );
?>

<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped markup from get_block_wrapper_attributes(). ?> <?php echo wp_interactivity_data_wp_context( $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_interactivity_data_wp_context() returns an escaped data-wp-context attribute. ?>>
    
    <div class="sd-campaign-header">
        <<?php echo tag_escape( $heading_tag ); ?> id="<?php echo esc_attr( $block_id . '-name' ); ?>" class="sd-campaign-name"><?php echo esc_html( $campaign_data['name'] ); ?></<?php echo tag_escape( $heading_tag ); ?>>
        <?php if ( ! $campaign_data['is_active'] ) : ?>
        <span class="sd-campaign-badge sd-campaign-ended">
            <?php esc_html_e( 'Ended', 'shelterkit-donations' ); ?>
        </span>
        <?php endif; ?>
    </div>

    <?php if ( $campaign_data['description'] ) : ?>
    <p class="sd-campaign-description">
        <?php echo esc_html( wp_trim_words( $campaign_data['description'], 20 ) ); ?>
    </p>
    <?php endif; ?>

    <!-- Progress Bar: named after the campaign, and on the track, as the
         fill's width animates (#187). -->
    <div class="sd-progress-wrapper">
        <div
            class="sd-progress-bar"
            role="progressbar"
            aria-labelledby="<?php echo esc_attr( $block_id . '-name' ); ?>"
            aria-valuenow="<?php echo esc_attr( $campaign_data['progress'] ); ?>"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <div 
                class="sd-progress-fill" 
                style="width: <?php echo esc_attr( $campaign_data['progress'] ); ?>%;"
                data-wp-style--width="context.progressWidth"
            >
            </div>
        </div>
        <span class="sd-progress-text" data-wp-text="context.progressText">
            <?php echo esc_html( $campaign_data['progress'] . '%' ); ?>
        </span>
    </div>

    <!-- Stats Grid -->
    <div class="sd-campaign-stats">
        <?php if ( $show_raised ) : ?>
        <div class="sd-campaign-stat sd-stat-raised">
            <?php if ( $is_member_drive ) : ?>
            <span class="sd-stat-value" data-wp-text="context.campaign.member_count">
                <?php echo esc_html( (string) $campaign_data['member_count'] ); ?>
            </span>
            <span class="sd-stat-label"><?php esc_html_e( 'Joined', 'shelterkit-donations' ); ?></span>
            <?php else : ?>
            <span class="sd-stat-value" data-wp-text="context.campaign.raised_formatted">
                <?php echo esc_html( $campaign_data['raised_formatted'] ); ?>
            </span>
            <span class="sd-stat-label"><?php esc_html_e( 'Raised', 'shelterkit-donations' ); ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ( $show_goal ) : ?>
        <div class="sd-campaign-stat sd-stat-goal">
            <span class="sd-stat-value">
                <?php echo esc_html( $campaign_data['goal_formatted'] ); ?>
            </span>
            <span class="sd-stat-label"><?php esc_html_e( 'Goal', 'shelterkit-donations' ); ?></span>
        </div>
        <?php endif; ?>

        <?php if ( $show_donors && ! $is_member_drive ) : ?>
        <div class="sd-campaign-stat sd-stat-donors">
            <span class="sd-stat-value" data-wp-text="context.campaign.donor_count">
                <?php echo esc_html( (string) $campaign_data['donor_count'] ); ?>
            </span>
            <span class="sd-stat-label"><?php esc_html_e( 'Donors', 'shelterkit-donations' ); ?></span>
        </div>
        <?php endif; ?>

        <?php if ( $show_end_date && $campaign_data['end_date'] ) : ?>
        <div class="sd-campaign-stat sd-stat-deadline">
            <span class="sd-stat-value">
                <?php echo esc_html( $campaign_data['end_date_formatted'] ); ?>
            </span>
            <span class="sd-stat-label"><?php esc_html_e( 'Deadline', 'shelterkit-donations' ); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <?php
    // Resolve the CTA target via the admin-selected page settings. When
    // no page is configured we deliberately omit the button rather than
    // emit a broken /donate/ link — admins notice the missing CTA and
    // configure Settings → General → Pages.
    $button_url = $is_member_drive
        ? Helpers\get_membership_page_url()
        : Helpers\get_donation_page_url();
    if ( $show_donate_btn && $campaign_data['is_active'] && $button_url ) :
        $button_label = $is_member_drive
            ? __( 'Join Now', 'shelterkit-donations' )
            : __( 'Donate Now', 'shelterkit-donations' );
        ?>
    <div class="sd-campaign-action">
        <a
            href="<?php echo esc_url( add_query_arg( 'campaign', $campaign_id, $button_url ) ); ?>"
            class="sd-donate-button"
            data-wp-on--click="actions.handleDonate"
        >
            <?php echo esc_html( $button_label ); ?>
        </a>
    </div>
    <?php endif; ?>

</div>
