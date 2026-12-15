<?php
declare(strict_types=1);

use Kennel\Util\Dates;
use Kennel\Util\Slug;

function test_slug_dutch_chars() { assert_same('zoe-van-de-hoeve', Slug::make('Zoë van de Hoeve!')); }
function test_slug_unique() { $taken = ['nest-a', 'nest-a-2']; assert_same('nest-a-3', Slug::unique('Nest A', fn($s) => in_array($s, $taken, true))); }
function test_slug_unique_free() { assert_same('nest-a', Slug::unique('Nest A', fn($s) => false)); }
function test_slug_empty_falls_back() { assert_same('item', Slug::make('!!!')); }
function test_day_label_birth_is_day_1() { assert_same('Dag 1', Dates::dayLabel('2027-01-01', '2027-01-01')); assert_same('Dag 12', Dates::dayLabel('2027-01-01', '2027-01-12')); }
function test_day_label_before_birth() { assert_same('Voor de geboorte', Dates::dayLabel('2027-01-10', '2027-01-08')); }
function test_dutch_date() { assert_same('1 januari 2027', Dates::dutch('2027-01-01')); assert_same('31 december 2026', Dates::dutch('2026-12-31')); }
function test_age_weeks() { assert_same(2, Dates::ageInWeeks('2027-01-01', '2027-01-15')); }
function test_valid_date() { assert_true(Dates::isValid('2027-02-28')); assert_same(false, Dates::isValid('2027-02-30')); assert_same(false, Dates::isValid('abc')); }
