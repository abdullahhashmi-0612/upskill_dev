<?php
// This file is part of Moodle - http://moodle.org/

namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for CEFR score and improvement mapping.
 *
 * @covers \local_cefrplacement\cefr_mapper
 */
class cefr_mapper_test extends \advanced_testcase {
    /**
     * Score boundaries map to the expected CEFR codes.
     */
    public function test_map_total_to_cefr_code_boundaries(): void {
        $this->assertNull(cefr_mapper::map_total_to_cefr_code(null));
        $this->assertSame('A1', cefr_mapper::map_total_to_cefr_code(10.0));
        $this->assertSame('A2', cefr_mapper::map_total_to_cefr_code(20.0));
        $this->assertSame('B1', cefr_mapper::map_total_to_cefr_code(30.0));
        $this->assertSame('B2', cefr_mapper::map_total_to_cefr_code(40.0));
        $this->assertSame('C1', cefr_mapper::map_total_to_cefr_code(45.0));
        $this->assertSame('C2', cefr_mapper::map_total_to_cefr_code(45.01));
    }

    /**
     * Any upward CEFR movement counts as level-up eligibility.
     */
    public function test_is_level_up_only_when_latest_rank_is_higher(): void {
        $this->assertTrue(cefr_mapper::is_level_up('B1', 'B2'));
        $this->assertTrue(cefr_mapper::is_level_up('A1', 'C1'));
        $this->assertFalse(cefr_mapper::is_level_up('B2', 'B2'));
        $this->assertFalse(cefr_mapper::is_level_up('C1', 'B2'));
        $this->assertFalse(cefr_mapper::is_level_up(null, null));
    }
}