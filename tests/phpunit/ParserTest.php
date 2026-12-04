<?php

namespace MediaWiki\Extension\DateTimeTools\Tests;

use MediaWiki\Extension\DateTimeTools\DateTimeParser;
use Monolog\Test\TestCase;

class ParserTest extends TestCase {

	/**
	 * @param string $text
	 *
	 * @covers \MediaWiki\Extension\DateTimeTools\DateTimeParser::parse
	 * @dataProvider provideData
	 * @return void
	 */
	public function testParse( $text ) {
		$parser = new DateTimeParser();
		$dates = $parser->parse( $text );
		$expected = \DateTime::createFromFormat( 'YmdHis', '20190202061245' );
		$this->assertEquals( $expected, $dates[0]['datetime'] );
	}

	public static function provideData() {
		return [
			[
				'<datetime>20190202061245</datetime>',
			],
			[
				'<datetime>2019-02-02 06:12:45</datetime>',
			],
			[
				'<datetime>6:12:45 02/02/2019</datetime>',
			],
			[
				'<datetime>February 2, 2019 06:12:45</datetime>',
			],
		];
	}

	/**
	 * @param string $input
	 * @param string $expected
	 *
	 * @covers \MediaWiki\Extension\DateTimeTools\DateTimeParser::toMachineReadable
	 * @dataProvider provideMachineReadable
	 * @return void
	 */
	public function testToMachineReadable( $input, $expected ) {
		$parser = new DateTimeParser();
		$this->assertSame( $expected, $parser->toMachineReadable( $parser->parseTimestamp( $input ) ) );
	}

	public static function provideMachineReadable() {
		return [
			'date only' => [ '2026-12-31', '2026-12-31' ],
			'date and time' => [ '2026-12-31 10:15', '2026-12-31T10:15:00Z' ],
			'with offset' => [ '2026-12-31T10:15:00+02:00', '2026-12-31T08:15:00Z' ],
		];
	}

	/**
	 * @covers \MediaWiki\Extension\DateTimeTools\DateTimeParser::toUtcTimestamp
	 * @covers \MediaWiki\Extension\DateTimeTools\DateTimeParser::toMachineReadable
	 * @return void
	 */
	public function testInputIsInTheWikiTimezone() {
		$timezone = date_default_timezone_get();
		// MediaWiki sets the default timezone to $wgLocaltimezone
		date_default_timezone_set( 'Europe/Berlin' );
		try {
			$parser = new DateTimeParser();
			$dt = $parser->parseTimestamp( '2026-12-31 10:15:30' );
			$this->assertSame( '20261231091530', $parser->toUtcTimestamp( $dt ) );
			$this->assertSame( '2026-12-31T09:15:30Z', $parser->toMachineReadable( $dt ) );
			$this->assertSame( '2026-12-31', $parser->toMachineReadable( $parser->parseTimestamp( '2026-12-31' ) ) );
		} finally {
			date_default_timezone_set( $timezone );
		}
	}

	/**
	 * @covers \MediaWiki\Extension\DateTimeTools\DateTimeParser::toUtcTimestamp
	 * @return void
	 */
	public function testToUtcTimestampKeepsTheSeconds() {
		$parser = new DateTimeParser();
		$this->assertSame(
			'20260305101530',
			$parser->toUtcTimestamp( $parser->parseTimestamp( '2026-03-05T10:15:30+00:00' ) )
		);
	}
}
