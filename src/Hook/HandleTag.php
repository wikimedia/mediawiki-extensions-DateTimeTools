<?php

namespace MediaWiki\Extension\DateTimeTools\Hook;

use MediaWiki\Context\RequestContext;
use MediaWiki\Extension\DateTimeTools\DateTimeParser;
use MediaWiki\Hook\ParserFirstCallInitHook;
use MediaWiki\Html\Html;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\PPFrame;

class HandleTag implements ParserFirstCallInitHook {
	/** @var DateTimeParser */
	private $dateTimeParser;

	/**
	 * @var array
	 */
	private static $counter = [];

	/**
	 * @param DateTimeParser $parser
	 */
	public function __construct( DateTimeParser $parser ) {
		$this->dateTimeParser = $parser;
	}

	/**
	 * @inheritDoc
	 */
	public function onParserFirstCallInit( $parser ) {
		$parser->setHook( 'datetime', [ $this, 'handleTag' ] );
	}

	/**
	 * @param string $input
	 * @param array $args
	 * @param Parser $parser
	 * @param PPFrame $frame
	 *
	 * @return string
	 */
	public function handleTag( $input, array $args, Parser $parser, PPFrame $frame ) {
		if ( isset( static::$counter[spl_object_id( $parser )] ) ) {
			static::$counter[spl_object_id( $parser )]++;
		} else {
			static::$counter[spl_object_id( $parser )] = 0;
		}

		$dt = $this->dateTimeParser->parseTimestamp( $input );
		if ( !$dt ) {
			return 'Invalid date format';
		}
		$language = RequestContext::getMain()->getLanguage();
		if ( $this->dateTimeParser->isMidnight( $dt ) ) {
			// A date without a time is the same day everywhere: no timezone correction
			$formatted = $language->userDate(
				$dt->format( 'YmdHis' ), $parser->getUserIdentity(), [ 'timecorrection' => false ]
			);
		} else {
			// MediaWiki timestamps are UTC; the reader's timezone is applied when formatting
			$formatted = $language->userTimeAndDate(
				$this->dateTimeParser->toUtcTimestamp( $dt ), $parser->getUserIdentity()
			);
		}

		$parser->getOutput()->addModuleStyles( [ 'ext.dateTimeTools.styles' ] );
		return Html::element( 'time', [
			'class' => 'datetime',
			'datetime' => $this->dateTimeParser->toMachineReadable( $dt )
		], $formatted );
	}
}
