<?php

namespace MediaWiki\Extension\DateTimeTools;

use DateTime;
use DateTimeZone;

class DateTimeParser {

	/**
	 * @param string $text
	 *
	 * @return array
	 */
	public function parse( string $text ): array {
		$dates = [];
		$matches = [];
		preg_match_all( '/<datetime>(.*?)<\/datetime>/', $text, $matches, PREG_SET_ORDER );

		foreach ( $matches as $match ) {
			$dt = $this->parseTimestamp( $match[1] );
			if ( !$dt ) {
				continue;
			}
			$dates[] = [
				'text' => $match[0],
				'datetime' => $dt,
			];
		}
		return $dates;
	}

	/**
	 * @param string $ts
	 *
	 * @return ?DateTime
	 */
	public function parseTimestamp( string $ts ): ?DateTime {
		$ts = trim( $ts );
		$time = strtotime( $ts );
		if ( $time === false ) {
			return null;
		}
		$date = new DateTime();
		$date->setTimestamp( $time );
		return $date;
	}

	/**
	 * @param DateTime $dt
	 *
	 * @return bool
	 */
	public function isMidnight( DateTime $dt ) {
		return $dt->format( 'H:i:s' ) === '00:00:00';
	}

	/**
	 * MediaWiki timestamp (UTC) of a date and time. Input without an offset is in the wiki's
	 * timezone ($wgLocaltimezone), as parseTimestamp() reads it.
	 *
	 * @param DateTime $dt
	 *
	 * @return string e.g. "20190202061245"
	 */
	public function toUtcTimestamp( DateTime $dt ): string {
		return $this->toUtc( $dt )->format( 'YmdHis' );
	}

	/**
	 * Machine-readable value for the `datetime` attribute of a `<time>` element:
	 * the date alone at midnight, the date and time in UTC otherwise.
	 *
	 * @param DateTime $dt
	 *
	 * @return string e.g. "2019-02-02" or "2019-02-02T06:12:45Z"
	 */
	public function toMachineReadable( DateTime $dt ): string {
		if ( $this->isMidnight( $dt ) ) {
			return $dt->format( 'Y-m-d' );
		}
		return $this->toUtc( $dt )->format( 'Y-m-d\\TH:i:s\\Z' );
	}

	/**
	 * @param DateTime $dt
	 *
	 * @return DateTime
	 */
	private function toUtc( DateTime $dt ): DateTime {
		$utc = clone $dt;
		$utc->setTimezone( new DateTimeZone( 'UTC' ) );
		return $utc;
	}
}
