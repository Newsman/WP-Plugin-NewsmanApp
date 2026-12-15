<?php
/**
 * Plugin URI: https://github.com/Newsman/WP-Plugin-NewsmanApp
 * Title: Newsman remarketing class.
 * Author: Newsman
 * Author URI: https://newsman.com
 * License: GPLv2 or later
 *
 * @package NewsmanApp for WordPress
 */

namespace Newsman\Scheduler\Export;

use Newsman\Scheduler\AbstractScheduler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Scheduler Export WooCommerce Orders
 *
 * @class \Newsman\Scheduler\Export\Orders
 * @deprecated since 3.5.0
 */
class Orders extends AbstractScheduler {
	/**
	 * Background event hook export WooCommerce orders
	 */
	public const BACKGROUND_EVENT_HOOK = 'newsman_export_orders';

	/**
	 * Init WordPress and Woo Commerce hooks.
	 *
	 * @return void
	 */
	public function init_hooks() {
		if ( ! $this->action_scheduler->is_allowed_single() ) {
			return;
		}

		add_action( self::BACKGROUND_EVENT_HOOK, array( $this, 'process' ), 10, 2 );
	}

	/**
	 * Process scheduler
	 *
	 * @param array    $data Data to filter entities, to save entities, other.
	 * @param null|int $blog_id WP blog ID.
	 * @return bool
	 */
	public function process( $data = array(), $blog_id = null ) {
		try {
			$exporter = new \Newsman\Export\Retriever\SendOrders();
			// A scheduled job never waits for the rate limit: it schedules the rest instead.
			$exporter->set_rate_limit_mode( \Newsman\Export\Retriever\SendOrders::RATE_LIMIT_MODE_SCHEDULE );
			$exporter->process( $data, $blog_id );
			return true;
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Schedule all action
	 *
	 * @param null|int $limit Pagination limit; null: the size of a scheduled job.
	 * @param null|int $blog_id WP blog ID.
	 *
	 * @return bool
	 */
	public function schedule_all( $limit = null, $blog_id = null ) {
		$exporter = new \Newsman\Export\Retriever\SendOrders();
		$limit    = null === $limit ? $exporter->get_scheduled_page_size() : max( 1, (int) $limit );
		$spacing  = $exporter->get_schedule_spacing();
		$count    = $exporter->get_count_orders( $blog_id );
		if ( 0 >= $count ) {
			$this->logger->info( 'No orders to export' );
			return false;
		}

		$steps = ceil( $count / $limit );
		// The jobs start a few seconds apart, so they do not all call NewsMAN at once.
		$now = time();
		for ( $i = 0; $i < $steps; $i++ ) {
			$this->schedule( $i * $limit, $limit, $blog_id, null, $count, $now + $i * $spacing );
		}
		$this->logger->info( 'Scheduled ' . $steps . ' batches of orders to export, limit ' . $limit );
		return true;
	}

	/**
	 * Schedule action
	 *
	 * @param int         $start Pagination start.
	 * @param int         $limit Pagination limit.
	 * @param null|int    $blog_id WP blog ID.
	 * @param null|string $date_created Consider orders after date.
	 * @param null|string $pre_count Pre count of orders.
	 * @param null|int    $timestamp When the job runs; null: now.
	 * @param int         $attempt How many times NewsMAN refused these orders for its rate limit.
	 * @return void
	 */
	public function schedule( $start, $limit = 200, $blog_id = null, $date_created = null, $pre_count = null, $timestamp = null, $attempt = 0 ) {
		$data = array(
			'start'        => $start,
			'limit'        => $limit,
			'date_created' => $date_created,
			'pre_count'    => $pre_count,
		);
		if ( $attempt > 0 ) {
			$data['attempt'] = (int) $attempt;
		}

		as_schedule_single_action(
			null === $timestamp ? time() : (int) $timestamp,
			self::BACKGROUND_EVENT_HOOK,
			array(
				$data,
				$blog_id,
			),
			$this->action_scheduler->get_group_mass_export_orders()
		);
		$this->logger->info(
			'Scheduled export orders ' . $start . ',' . $limit . ' Site ID=' . $blog_id .
				' date=' . $date_created . ' pre count=' . $pre_count
		);
	}

	/**
	 * Get hooks events
	 *
	 * @return string[]
	 */
	public function get_hooks_events() {
		return array(
			self::BACKGROUND_EVENT_HOOK,
		);
	}
}
