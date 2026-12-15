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

namespace Newsman\Export\Retriever;

use Newsman\Export\Order\Mapper as OrderMapper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Export Retriever Send Orders
 *
 * @class \Newsman\Export\Retriever\SendOrders
 */
class SendOrders extends AbstractRetriever implements RetrieverInterface {
	/**
	 * Default batch page size
	 */
	public const DEFAULT_PAGE_SIZE = 200;

	/**
	 * Default batch API size: orders sent to NewsMAN in one remarketing.saveOrders call
	 */
	public const BATCH_SIZE = 1000;

	/**
	 * Orders read from the database at a time, so a large batch never loads all its orders at once
	 */
	public const READ_PAGE_SIZE = 200;

	/**
	 * Orders handled by one scheduled export job
	 */
	public const SCHEDULED_PAGE_SIZE = 1000;

	/**
	 * Default batch size of the WP-CLI send command
	 */
	public const CLI_PAGE_SIZE = 1000;

	/**
	 * Seconds between the start times of the scheduled export jobs
	 */
	public const SCHEDULE_SPACING = 3;

	/**
	 * Most remarketing.saveOrders calls made per NewsMAN account in RATE_LIMIT_SECONDS.
	 * NewsMAN allows 30 a minute, together with remarketing.saveOrdersFromXML; the rest
	 * is left for other shops or tools on the same account.
	 */
	public const RATE_LIMIT_CALLS = 20;

	/**
	 * Window of the rate limit, in seconds
	 */
	public const RATE_LIMIT_SECONDS = 60;

	/**
	 * NewsMAN API error code of a call refused by a rate limit
	 */
	public const RATE_LIMIT_API_ERROR_CODE = 15;

	/**
	 * How many times a batch refused by the NewsMAN rate limit is scheduled again
	 */
	public const RATE_LIMIT_MAX_ATTEMPTS = 10;

	/**
	 * When the rate limit is reached: schedule the rest for later (Action Scheduler, never waits)
	 */
	public const RATE_LIMIT_MODE_SCHEDULE = 'schedule';

	/**
	 * When the rate limit is reached: wait, then go on (WP-CLI only)
	 */
	public const RATE_LIMIT_MODE_WAIT = 'wait';

	/**
	 * When the rate limit is reached: send anyway (no Action Scheduler to schedule the rest)
	 */
	public const RATE_LIMIT_MODE_SEND = 'send';

	/**
	 * What to do when the rate limit is reached; null: schedule when Action Scheduler is allowed, else send
	 *
	 * @var null|string
	 */
	protected $rate_limit_mode = null;

	/**
	 * Order Mapper
	 *
	 * @var OrderMapper
	 */
	protected $order_mapper;

	/**
	 * Rows read and rows sent to NewsMAN by the last process() call.
	 *
	 * @var array
	 */
	protected $last_counts = array(
		'read'     => 0,
		'sent'     => 0,
		'deferred' => 0,
	);

	/**
	 * Class construct
	 */
	public function __construct() {
		parent::__construct();
		$this->order_mapper = new OrderMapper();
	}

	/**
	 * Process send orders retriever
	 *
	 * @param array    $data Data to filter entities, to save entities, other.
	 * @param null|int $blog_id WP blog ID.
	 * @return array
	 */
	public function process( $data = array(), $blog_id = null ) {
		$this->last_counts = array(
			'read'     => 0,
			'sent'     => 0,
			'deferred' => 0,
		);

		if ( isset( $data['order_id'] ) ) {
			if ( empty( $data['order_id'] ) ) {
				return array();
			}

			$this->logger->info(
				/* translators: 1: Order ID, 2: WordPress blog ID */
				sprintf( esc_html__( 'Send order %1$d, store ID %2$s', 'newsman' ), $data['order_id'], $blog_id )
			);

			if ( $this->is_different_blog( $blog_id ) ) {
				switch_to_blog( $blog_id );
			}
			$order = wc_get_order( $data['order_id'] );
			if ( $this->is_different_blog( $blog_id ) ) {
				restore_current_blog();
			}
			if ( empty( $order ) ) {
				return array();
			}
			$result = array( $this->process_order( $order, $blog_id ) );

			$this->logger->info(
				/* translators: 1: Order ID, 2: WordPress blog ID */
				sprintf( esc_html__( 'Sent order %1$d, store ID %2$s', 'newsman' ), $data['order_id'], $blog_id )
			);

			return $result;
		}

		$start        = ! empty( $data['start'] ) && $data['start'] > 0 ? (int) $data['start'] : 0;
		$limit        = empty( $data['limit'] ) ? self::DEFAULT_PAGE_SIZE : (int) $data['limit'];
		$cronlast     = ! empty( $data['cronlast'] ) && 'true' === $data['cronlast'] ? true : false;
		$date_created = empty( $data['date_created'] ) ? null : $data['date_created'];
		$pre_count    = empty( $data['pre_count'] ) ? null : $data['pre_count'];
		$attempt      = empty( $data['attempt'] ) ? 0 : (int) $data['attempt'];

		if ( $this->is_different_blog( $blog_id ) ) {
			switch_to_blog( $blog_id );
		}

		$this->logger->info(
			sprintf(
				/* translators: 1: Batch start, 2: Batch end, 3: WP blog ID, 4: Date created */
				esc_html__( 'Send orders %1$d, %2$d, blog ID %3$s, date %4$s', 'newsman' ),
				$start,
				$limit,
				$blog_id,
				$date_created
			)
		);

		if ( true === $cronlast && $limit > 0 ) {
			$count_all = ! empty( $pre_count ) ? (int) $pre_count : $this->get_count_orders( $blog_id, $date_created );
			$start     = max( 0, $count_all - $limit );
		}

		// A limit below 1 means every order from $start on.
		$end          = $limit > 0 ? $start + $limit : PHP_INT_MAX;
		$batch_size   = max( 1, (int) $this->get_batch_size() );
		$page_size    = max( 1, (int) apply_filters( 'newsman_export_retriever_send_orders_read_page_size', self::READ_PAGE_SIZE ) );
		$pending      = array();
		$offsets      = array();
		$offset       = $start;
		$count        = 0;
		$count_orders = 0;
		$read_total   = 0;
		$deferred     = 0;
		$api_results  = array();
		$read_all     = false;
		$stop         = false;

		// The orders are read a page at a time and sent in batches, so a large batch never holds
		// all its order objects in memory.
		while ( ! $stop ) {
			if ( ! $read_all ) {
				$size   = (int) min( $page_size, $end - $offset );
				$orders = $size > 0 ? $this->get_orders( $data, $offset, $size, false, $blog_id, $date_created, $pre_count ) : array();
				$read   = is_array( $orders ) ? count( $orders ) : 0;
				foreach ( (array) $orders as $index => $order ) {
					try {
						$pending[] = $this->process_order( $order, $blog_id );
						$offsets[] = $offset + $index;
						++$count_orders;
					} catch ( \Exception $e ) {
						$this->logger->log_exception( $e );
					}
				}
				unset( $orders );
				$offset     += $read;
				$read_total += $read;
				if ( $read < 1 || $read < $size || $offset >= $end ) {
					$read_all = true;
				}
			}

			// Full batches are sent while reading, the rest once everything is read.
			$pending_count = count( $pending );
			while ( $pending_count > 0 && ( $pending_count >= $batch_size || $read_all ) ) {
				$batch         = array_splice( $pending, 0, $batch_size );
				$pending_count = count( $pending );
				$first         = $offsets[0];
				$outcome       = $this->send_batch( $batch, $blog_id, $attempt );
				if ( 'deferred' === $outcome['status'] ) {
					// This batch and every order after it are sent later by a scheduled job.
					$this->schedule_rest(
						$first,
						PHP_INT_MAX === $end ? -1 : $end - $first,
						$blog_id,
						$date_created,
						$outcome['wait'],
						$outcome['attempt']
					);
					// The orders read and not sent, and at most the ones not read yet.
					$deferred = count( $batch ) + count( $pending );
					if ( ! $read_all && PHP_INT_MAX !== $end ) {
						$deferred += max( 0, $end - $offset );
					}
					$stop = true;
					break;
				}
				array_splice( $offsets, 0, count( $batch ) );
				if ( 'sent' === $outcome['status'] ) {
					$api_results[] = $outcome['result'];
					$count        += count( $batch );
				}
			}

			if ( $read_all && empty( $pending ) ) {
				$stop = true;
			}
		}

		$this->logger->info(
			sprintf(
				/* translators: 1: Batch start, 2: Batch end, 3: WP blog ID, 4: Date created */
				esc_html__( 'Sent orders %1$d, %2$d, blog ID %3$s, Date %4$s', 'newsman' ),
				$start,
				$limit,
				$blog_id,
				$date_created
			)
		);

		$this->last_counts = array(
			'read'     => $count_orders,
			'sent'     => $count,
			'deferred' => $deferred,
		);

		if ( $this->is_different_blog( $blog_id ) ) {
			restore_current_blog();
		}

		if ( 0 === $read_total ) {
			return array();
		}

		$status = sprintf(
			/* translators: 1: Sent orders count, 2: Total orders count */
			esc_html__( 'Sent to NewsMAN %1$d orders out of a total of %2$d.', 'newsman' ),
			$count,
			$count_orders
		);
		if ( $deferred > 0 ) {
			$status .= ' ' . esc_html__( 'The rate limit of NewsMAN was reached: the remaining orders are sent later in the background.', 'newsman' );
		}

		return array(
			'status'  => $status,
			'results' => $api_results,
		);
	}

	/**
	 * Rows read and rows sent to NewsMAN by the last process() call. A batch the
	 * NewsMAN API rejected counts as read and not sent. `deferred` is the number of
	 * orders scheduled for later because the NewsMAN rate limit was reached.
	 *
	 * @return array Keys `read`, `sent` and `deferred`.
	 */
	public function get_last_counts() {
		return $this->last_counts;
	}

	/**
	 * Get orders
	 *
	 * @param array       $data Data.
	 * @param int         $start Start.
	 * @param int         $limit Limit.
	 * @param bool        $cronlast Cron last.
	 * @param null|int    $blog_id WP blog ID.
	 * @param null|string $date_created Consider orders after date.
	 * @param null|int    $pre_count Pre count of orders.
	 * @return \WC_Order[]
	 */
	public function get_orders( $data, $start, $limit, $cronlast, $blog_id = null, $date_created = null, $pre_count = null ) {
		// phpcs:disable Squiz.PHP.CommentedOutCode.Found
		// $date_limit = $this->remarketing_config->get_order_date() . ' 00:00:00';
		// phpcs:enable Squiz.PHP.CommentedOutCode.Found
		$date_limit = '2000-01-01 00:00:00';
		if ( ! empty( $date_created ) ) {
			$date_limit = $date_created . ' 00:00:00';
		}
		$filtered_statuses = $this->get_filtered_statuses();

		if ( true === $cronlast ) {
			if ( ! empty( $pre_count ) ) {
				$count = $pre_count;
			} else {
				$count = $this->get_count_orders( $blog_id, $date_created );
			}
			$start = $count - $limit;
			if ( $start < 0 ) {
				$start = 0;
			}
		}

		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) &&
			\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			// Unique-key ascending order keeps LIMIT pages stable between
			// requests and makes the cronlast window ($count - $limit) select
			// the newest orders.
			$query = new \WC_Order_Query(
				array(
					'limit'        => $limit,
					'offset'       => $start,
					'status'       => $filtered_statuses,
					'date_created' => '>=' . $date_limit,
					'orderby'      => 'ID',
					'order'        => 'ASC',
				)
			);
			$query = apply_filters(
				'newsman_export_retriever_send_orders_process_custom_orders_query',
				$query,
				array(
					'data'         => $data,
					'blog_id'      => $blog_id,
					'date_created' => $date_limit,
				)
			);
			return $query->get_orders();
		} else {
			// Same deterministic order as the custom-orders-table branch.
			$args = array(
				'limit'        => $limit,
				'offset'       => $start,
				'status'       => $filtered_statuses,
				'date_created' => '>=' . $date_limit,
				'orderby'      => 'ID',
				'order'        => 'ASC',
			);
			$args = apply_filters(
				'newsman_export_retriever_send_orders_process_args_fetch',
				$args,
				array(
					'data'         => $data,
					'blog_id'      => $blog_id,
					'date_created' => $date_limit,
				)
			);
			return wc_get_orders( $args );
		}
	}

	/**
	 * Process order
	 *
	 * @param \WC_Order $order Order instance.
	 * @param null|int  $blog_id WP blog ID.
	 * @return array
	 */
	public function process_order( $order, $blog_id = null ) {
		$order_data      = $this->order_mapper->to_array( $order );
		$row             = $order_data['details'];
		$row['products'] = $order_data['products'];

		return apply_filters(
			'newsman_export_retriever_send_orders_process_order',
			$row,
			array(
				'order'   => $order,
				'blog_id' => $blog_id,
			)
		);
	}

	/**
	 * Get total count of subscribers
	 *
	 * @param null|int    $blog_id WP blog ID.
	 * @param null|string $date_created Consider orders after date.
	 * @return int|null
	 */
	public function get_count_orders( $blog_id = null, $date_created = null ) {
		if ( $this->is_different_blog( $blog_id ) ) {
			switch_to_blog( $blog_id );
		}

		// phpcs:disable Squiz.PHP.CommentedOutCode.Found
		// $date_limit = $this->remarketing_config->get_order_date() . ' 00:00:00';
		// phpcs:enable Squiz.PHP.CommentedOutCode.Found
		$date_limit = '2000-01-01 00:00:00';
		if ( ! empty( $date_created ) ) {
			$date_limit = $date_created . ' 00:00:00';
		}
		$filtered_statuses = $this->get_filtered_statuses();

		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) &&
			\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$query = new \WC_Order_Query(
				array(
					'limit'        => -1,
					'status'       => $filtered_statuses,
					'date_created' => '>=' . $date_limit,
					'return'       => 'ids',
				)
			);
			$query = apply_filters(
				'newsman_export_retriever_send_orders_process_custom_orders_count_query',
				$query,
				array(
					'blog_id'      => $blog_id,
					'date_created' => $date_limit,
				)
			);
			$count = count( $query->get_orders() );
		} else {
			$args = array(
				'limit'        => -1,
				'status'       => $filtered_statuses,
				'date_created' => '>=' . $date_limit,
				'return'       => 'ids',
			);

			$args = apply_filters(
				'newsman_export_retriever_send_orders_process_args_fetch',
				$args,
				array(
					'blog_id'      => $blog_id,
					'date_created' => $date_limit,
				)
			);

			$count = count( wc_get_orders( $args ) );
		}

		if ( $this->is_different_blog( $blog_id ) ) {
			restore_current_blog();
		}

		return $count;
	}

	/**
	 * Get order filtered statuses
	 *
	 * @return array
	 */
	public function get_filtered_statuses() {
		$all_statuses      = array_keys( wc_get_order_statuses() );
		$filtered_statuses = array_diff( $all_statuses, array( 'wc-checkout-draft' ) );
		return apply_filters( 'newsman_export_retriever_send_orders_filtered_statuses', $filtered_statuses );
	}

	/**
	 * Get batch size
	 *
	 * @return int
	 */
	public function get_batch_size() {
		$batch_size = self::BATCH_SIZE;
		return apply_filters( 'newsman_export_retriever_send_orders_batch_size', $batch_size );
	}

	/**
	 * Set what to do when the NewsMAN rate limit of remarketing.saveOrders is reached:
	 * RATE_LIMIT_MODE_SCHEDULE, RATE_LIMIT_MODE_WAIT (WP-CLI only) or RATE_LIMIT_MODE_SEND.
	 *
	 * @param null|string $mode Mode; null chooses by whether Action Scheduler is allowed.
	 * @return $this
	 */
	public function set_rate_limit_mode( $mode ) {
		$this->rate_limit_mode = $mode;
		return $this;
	}

	/**
	 * What to do when the NewsMAN rate limit of remarketing.saveOrders is reached
	 *
	 * @return string
	 */
	public function get_rate_limit_mode() {
		if ( null !== $this->rate_limit_mode ) {
			return $this->rate_limit_mode;
		}

		$action_scheduler = new \Newsman\Util\ActionScheduler();
		return $action_scheduler->is_allowed_single() ? self::RATE_LIMIT_MODE_SCHEDULE : self::RATE_LIMIT_MODE_SEND;
	}

	/**
	 * Orders handled by one scheduled export job
	 *
	 * @return int
	 */
	public function get_scheduled_page_size() {
		return max( 1, (int) apply_filters( 'newsman_export_retriever_send_orders_scheduled_page_size', self::SCHEDULED_PAGE_SIZE ) );
	}

	/**
	 * Seconds between the start times of the scheduled export jobs
	 *
	 * @return int
	 */
	public function get_schedule_spacing() {
		return max( 0, (int) apply_filters( 'newsman_export_retriever_send_orders_schedule_spacing', self::SCHEDULE_SPACING ) );
	}

	/**
	 * The rate limit kept for remarketing.saveOrders: most calls in a number of seconds.
	 * Calls below 1 turn it off.
	 *
	 * @return array Keys `calls` and `seconds`.
	 */
	public function get_rate_limit() {
		$limit = apply_filters(
			'newsman_export_retriever_send_orders_rate_limit',
			array(
				'calls'   => self::RATE_LIMIT_CALLS,
				'seconds' => self::RATE_LIMIT_SECONDS,
			)
		);

		return array(
			'calls'   => isset( $limit['calls'] ) ? (int) $limit['calls'] : 0,
			'seconds' => isset( $limit['seconds'] ) ? max( 1, (int) $limit['seconds'] ) : self::RATE_LIMIT_SECONDS,
		);
	}

	/**
	 * Seconds to wait before the next remarketing.saveOrders call of this NewsMAN account; 0 when it can go now.
	 *
	 * @param null|int $blog_id WP blog ID.
	 * @return int
	 */
	public function get_rate_limit_wait( $blog_id = null ) {
		$now   = time();
		$state = $this->get_rate_limit_state( $blog_id );
		if ( $state['blocked_until'] > $now ) {
			return $state['blocked_until'] - $now;
		}

		$limit = $this->get_rate_limit();
		if ( $limit['calls'] < 1 ) {
			return 0;
		}

		$calls = $this->get_recent_calls( $state['calls'], $now, $limit['seconds'] );
		if ( count( $calls ) < $limit['calls'] ) {
			return 0;
		}

		// The next call can go when enough of the counted calls have left the window.
		return max( 1, $calls[ count( $calls ) - $limit['calls'] ] + $limit['seconds'] - $now );
	}

	/**
	 * Send one batch of orders with remarketing.saveOrders, keeping the rate limit.
	 * It never waits unless the mode is RATE_LIMIT_MODE_WAIT (WP-CLI).
	 *
	 * @param array    $batch   Orders in the shape of remarketing.saveOrders.
	 * @param null|int $blog_id WP blog ID.
	 * @param int      $attempt How many times this batch was already refused by the NewsMAN rate limit.
	 * @return array Keys `status` (sent, failed or deferred), `result`, `wait` (seconds) and `attempt`.
	 */
	protected function send_batch( $batch, $blog_id, $attempt ) {
		$mode     = $this->get_rate_limit_mode();
		$refusals = 0;

		while ( true ) {
			$wait = $this->get_rate_limit_wait( $blog_id );
			if ( $wait > 0 && self::RATE_LIMIT_MODE_SCHEDULE === $mode ) {
				$this->logger->info(
					sprintf(
						/* translators: 1: Number of orders, 2: Seconds */
						esc_html__( 'Rate limit of remarketing.saveOrders reached: %1$d orders and the ones after them are scheduled in %2$d seconds', 'newsman' ),
						count( $batch ),
						$wait
					)
				);
				return array(
					'status'  => 'deferred',
					'result'  => null,
					'wait'    => $wait,
					'attempt' => $attempt,
				);
			}
			if ( $wait > 0 && self::RATE_LIMIT_MODE_WAIT === $mode ) {
				$this->logger->info(
					sprintf(
						/* translators: %d: Seconds */
						esc_html__( 'Rate limit of remarketing.saveOrders reached: waiting %d seconds', 'newsman' ),
						$wait
					)
				);
				$this->wait_seconds( $wait );
			}

			$this->record_rate_limit_call( $blog_id );
			try {
				$context = new \Newsman\Service\Context\Remarketing\SaveOrders();
				$context->set_blog_id( $blog_id )
					->set_list_id( $this->config->get_list_id() )
					->set_orders( $batch );

				$export = new \Newsman\Service\Remarketing\SaveOrders();
				return array(
					'status'  => 'sent',
					'result'  => $export->execute( $context ),
					'wait'    => 0,
					'attempt' => $attempt,
				);
			} catch ( \Exception $e ) {
				$this->logger->log_exception( $e );
				if ( self::RATE_LIMIT_API_ERROR_CODE !== (int) $e->getCode() ) {
					return array(
						'status'  => 'failed',
						'result'  => null,
						'wait'    => 0,
						'attempt' => $attempt,
					);
				}

				// NewsMAN refused the call for its rate limit (another shop or tool on the same
				// account may use it too): nobody calls it again for a whole window.
				$seconds = $this->get_rate_limit()['seconds'];
				$this->block_rate_limit( $blog_id, $seconds );

				if ( self::RATE_LIMIT_MODE_SCHEDULE === $mode && $attempt < self::RATE_LIMIT_MAX_ATTEMPTS ) {
					return array(
						'status'  => 'deferred',
						'result'  => null,
						'wait'    => $seconds,
						'attempt' => $attempt + 1,
					);
				}
				if ( self::RATE_LIMIT_MODE_WAIT === $mode && $refusals < 3 ) {
					++$refusals;
					continue;
				}

				$this->logger->error(
					sprintf(
						/* translators: %d: Number of orders */
						esc_html__( 'remarketing.saveOrders was refused by the rate limit of NewsMAN too many times: %d orders were not sent', 'newsman' ),
						count( $batch )
					)
				);
				return array(
					'status'  => 'failed',
					'result'  => null,
					'wait'    => 0,
					'attempt' => $attempt,
				);
			}
		}
	}

	/**
	 * Schedule the orders from $start on for a later export job
	 *
	 * @param int         $start        First order (offset) to send.
	 * @param int         $limit        Number of orders; -1 for every order from $start on.
	 * @param null|int    $blog_id      WP blog ID.
	 * @param null|string $date_created Consider orders after date.
	 * @param int         $wait         Seconds from now.
	 * @param int         $attempt      How many times NewsMAN refused these orders for its rate limit.
	 * @return void
	 */
	protected function schedule_rest( $start, $limit, $blog_id, $date_created, $wait, $attempt ) {
		$scheduler = new \Newsman\Scheduler\Export\Orders();
		$scheduler->schedule( $start, $limit, $blog_id, $date_created, null, time() + max( 1, (int) $wait ), $attempt );
	}

	/**
	 * Wait (WP-CLI only, never during a page request)
	 *
	 * @param int $seconds Seconds.
	 * @return void
	 */
	protected function wait_seconds( $seconds ) {
		sleep( max( 1, (int) $seconds ) );
	}

	/**
	 * Remember a remarketing.saveOrders call of this NewsMAN account
	 *
	 * @param null|int $blog_id WP blog ID.
	 * @return void
	 */
	protected function record_rate_limit_call( $blog_id ) {
		$limit = $this->get_rate_limit();
		if ( $limit['calls'] < 1 ) {
			return;
		}

		$now            = time();
		$state          = $this->get_rate_limit_state( $blog_id );
		$state['calls'] = $this->get_recent_calls( $state['calls'], $now, $limit['seconds'] );
		$state['calls'] = array_slice( $state['calls'], -$limit['calls'] );
		$state['calls'] = array_merge( $state['calls'], array( $now ) );
		set_site_transient( $this->get_rate_limit_key( $blog_id ), $state, $limit['seconds'] * 2 );
	}

	/**
	 * Stop the remarketing.saveOrders calls of this NewsMAN account for some seconds
	 *
	 * @param null|int $blog_id WP blog ID.
	 * @param int      $seconds Seconds.
	 * @return void
	 */
	protected function block_rate_limit( $blog_id, $seconds ) {
		$state                  = $this->get_rate_limit_state( $blog_id );
		$state['blocked_until'] = time() + (int) $seconds;
		set_site_transient( $this->get_rate_limit_key( $blog_id ), $state, (int) $seconds * 2 );
	}

	/**
	 * The calls counted for the rate limit of this NewsMAN account
	 *
	 * @param null|int $blog_id WP blog ID.
	 * @return array Keys `calls` (timestamps) and `blocked_until` (timestamp).
	 */
	protected function get_rate_limit_state( $blog_id ) {
		$state = get_site_transient( $this->get_rate_limit_key( $blog_id ) );
		if ( ! is_array( $state ) ) {
			$state = array();
		}

		return array(
			'calls'         => isset( $state['calls'] ) && is_array( $state['calls'] ) ? array_map( 'intval', $state['calls'] ) : array(),
			'blocked_until' => isset( $state['blocked_until'] ) ? (int) $state['blocked_until'] : 0,
		);
	}

	/**
	 * The calls still inside the window, oldest first
	 *
	 * @param array $calls   Timestamps.
	 * @param int   $now     Now.
	 * @param int   $seconds Window.
	 * @return array
	 */
	protected function get_recent_calls( $calls, $now, $seconds ) {
		$recent = array();
		foreach ( $calls as $call ) {
			if ( (int) $call > $now - $seconds ) {
				$recent[] = (int) $call;
			}
		}
		sort( $recent );
		return $recent;
	}

	/**
	 * Name of the transient that counts the calls of the NewsMAN account of the blog
	 *
	 * @param null|int $blog_id WP blog ID.
	 * @return string
	 */
	protected function get_rate_limit_key( $blog_id ) {
		return 'newsman_save_orders_calls_' . substr( md5( (string) $this->config->get_user_id( $blog_id ) ), 0, 12 );
	}
}
