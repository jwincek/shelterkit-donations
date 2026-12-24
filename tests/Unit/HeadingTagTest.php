<?php
/**
 * heading_tag(): a block's headingLevel as a heading tag, h2 to h6 (#173).
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

use function Starter_Shelter\Helpers\heading_tag;

final class HeadingTagTest extends TestCase {

    /**
     * @dataProvider levels
     *
     * @param array<string, mixed> $attributes The block's attributes.
     */
    public function test_a_heading_level_becomes_its_tag( array $attributes, string $expected ): void {
        $this->assertSame( $expected, heading_tag( $attributes ) );
    }

    public static function levels(): array {
        return [
            'no setting'             => [ [], 'h2' ],
            'null'                   => [ [ 'headingLevel' => null ], 'h2' ],
            'level 2'                => [ [ 'headingLevel' => 2 ], 'h2' ],
            'level 3'                => [ [ 'headingLevel' => 3 ], 'h3' ],
            'level 4'                => [ [ 'headingLevel' => 4 ], 'h4' ],
            'level 5'                => [ [ 'headingLevel' => 5 ], 'h5' ],
            'level 6'                => [ [ 'headingLevel' => 6 ], 'h6' ],
            'level 1, the page'      => [ [ 'headingLevel' => 1 ], 'h2' ],
            'level 7'                => [ [ 'headingLevel' => 7 ], 'h2' ],
            'zero'                   => [ [ 'headingLevel' => 0 ], 'h2' ],
            'negative'               => [ [ 'headingLevel' => -4 ], 'h2' ],
            'a decimal'              => [ [ 'headingLevel' => 4.0 ], 'h4' ],
            'a number as text'       => [ [ 'headingLevel' => '5' ], 'h5' ],
            'a tag as text'          => [ [ 'headingLevel' => 'h3' ], 'h2' ],
            'markup'                 => [ [ 'headingLevel' => '3 onclick=x' ], 'h3' ],
            'true'                   => [ [ 'headingLevel' => true ], 'h2' ],
            'other settings ignored' => [ [ 'columns' => 4, 'headingLevel' => 6 ], 'h6' ],
        ];
    }
}
