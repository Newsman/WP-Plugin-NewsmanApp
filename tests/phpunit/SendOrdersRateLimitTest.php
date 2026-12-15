<?php
/**
 * Bulk order exports keep the NewsMAN rate limit of remarketing.saveOrders (30 calls a minute,
 * shared with remarketing.saveOrdersFromXML) without ever waiting during a page request.
 *
 * @package NewsmanApp for WordPress
 */

use Newsman\Export\Retriever\SendOrders;

/**
 * Class SendOrdersRateLimitTest
 */
class SendOrdersRateLimitTest extends NewsmanTestCase {
	/**
	 * Calls made to the fake NewsMAN API: endpoint and body.
	 *
	 * @var array
	 */
	private $calls = array();

	/**
	 * Whether the fake API refuses remarketing.saveOrders with the rate limit error (code 15).
	 *
	 * @var bool
	 */
	private $refuse = false;

	/**
	 * Limits of the order reads, in call order.
	 *
	 * @var array
	 */
	private $reads = array();

	/**
	 * Connect the plugin and fake the NewsMAN API.
	 */
	public function set_up() {
		parent::set_up();
		$this->require_woocommerce();
		$this->enable_api();
		update_option( 'newsman_developer_use_action_scheduler', 'on' );
		$this->calls  = array();
		$this->reads  = array();
		$this->refuse = false;
		delete_site_transient( $this->rate_limit_key() );
		as_unschedule_all_actions( 'newsman_export_orders' );
		add_filter( 'pre_http_request', array( $this, 'fake_newsman_api' ), 10, 3 );
		add_filter( 'newsman_export_retriever_send_orders_process_args_fetch', array( $this, 'record_read' ) );
		add_filter( 'newsman_export_retriever_send_orders_process_custom_orders_query', array( $this, 'record_query' ) );
	}

	/**
	 * Remove the fakes and the scheduled jobs.
	 */
	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'fake_newsman_api' ), 10 );
		remove_filter( 'newsman_export_retriever_send_orders_process_args_fetch', array( $this, 'record_read' ) );
		remove_filter( 'newsman_export_retriever_send_orders_process_custom_orders_query', array( $this, 'record_query' ) );
		remove_all_filters( 'newsman_export_retriever_send_orders_batch_size' );
		remove_all_filters( 'newsman_export_retriever_send_orders_read_page_size' );
		remove_all_filters( 'newsman_export_retriever_send_orders_rate_limit' );
		remove_all_filters( 'newsman_export_retriever_send_orders_scheduled_page_size' );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'newsman_export_orders' );
		}
		delete_site_transient( $this->rate_limit_key() );
		parent::tear_down();
	}

	/**
	 * Fake NewsMAN API.
	 *
	 * @param false|array $pre  Short-circuit value.
	 * @param array       $args Request arguments.
	 * @param string      $url  Request URL.
	 * @return array
	 */
	public function fake_newsman_api( $pre, $args, $url ) {
		unset( $pre );
		$endpoint      = preg_match( '#/([a-zA-Z]+\.[a-zA-Z]+)\.json#', $url, $m ) ? $m[1] : $url;
		$body          = isset( $args['body'] ) && is_string( $args['body'] ) ? json_decode( $args['body'], true ) : null;
		$this->calls[] = array( $endpoint, $body );

		if ( $this->refuse && 'remarketing.saveOrders' === $endpoint ) {
			return array(
				'headers'  => array(),
				'cookies'  => array(),
				'response' => array(
					'code'    => 400,
					'message' => 'Bad Request',
				),
				'body'     => '{"err":true,"message":"Api usage limit exceeded. For method remarketing.saveOrders max 30 calls \/ 60 are allowed.","code":15}',
			);
		}

		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'body'     => 'true',
		);
	}

	/**
	 * Record the limit of an order read (posts storage).
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public function record_read( $args ) {
		if ( isset( $args['limit'] ) && $args['limit'] > 0 ) {
			$this->reads[] = (int) $args['limit'];
		}
		return $args;
	}

	/**
	 * Record the limit of an order read (custom orders table).
	 *
	 * @param \WC_Order_Query $query Query.
	 * @return \WC_Order_Query
	 */
	public function record_query( $query ) {
		$this->reads[] = (int) $query->get( 'limit' );
		return $query;
	}

	/**
	 * The remarketing.saveOrders calls are refused from now on.
	 */
	private function refuse_save_orders() {
		$this->refuse = true;
	}

	/**
	 * Name of the transient of the rate limit of the test account (user ID 42).
	 *
	 * @return string
	 */
	private function rate_limit_key() {
		return 'newsman_save_orders_calls_' . substr( md5( '42' ), 0, 12 );
	}

	/**
	 * Bodies of the remarketing.saveOrders calls.
	 *
	 * @return array
	 */
	private function save_orders_calls() {
		$bodies = array();
		foreach ( $this->calls as $call ) {
			if ( 'remarketing.saveOrders' === $call[0] ) {
				$bodies[] = $call[1];
			}
		}
		return $bodies;
	}

	/**
	 * Create completed orders.
	 *
	 * @param int $count Number of orders.
	 * @return array Order IDs, oldest first.
	 */
	private function create_orders( $count ) {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Mug' );
		$product->set_regular_price( '10' );
		$product->save();

		$ids = array();
		for ( $i = 1; $i <= $count; $i++ ) {
			$order = wc_create_order();
			$order->add_product( $product, 1 );
			$order->set_billing_email( 'buyer' . $i . '@example.com' );
			$order->calculate_totals();
			$order->set_status( 'completed' );
			$order->save();
			$ids[] = (string) $order->get_id();
		}
		return $ids;
	}

	/**
	 * Keep the rate limit at some calls a minute.
	 *
	 * @param int $calls Calls; 0 turns it off.
	 */
	private function rate_limit( $calls ) {
		add_filter(
			'newsman_export_retriever_send_orders_rate_limit',
			function () use ( $calls ) {
				return array(
					'calls'   => $calls,
					'seconds' => 60,
				);
			}
		);
	}

	/**
	 * Orders per call and per database read.
	 *
	 * @param int $batch Orders per call.
	 * @param int $page  Orders per read.
	 */
	private function sizes( $batch, $page ) {
		add_filter(
			'newsman_export_retriever_send_orders_batch_size',
			function () use ( $batch ) {
				return $batch;
			}
		);
		add_filter(
			'newsman_export_retriever_send_orders_read_page_size',
			function () use ( $page ) {
				return $page;
			}
		);
	}

	/**
	 * The pending export jobs, by start time.
	 *
	 * @return array Each: `data` (the job's first argument) and `time` (timestamp).
	 */
	private function scheduled_jobs() {
		$actions = as_get_scheduled_actions(
			array(
				'hook'     => 'newsman_export_orders',
				'status'   => \ActionScheduler_Store::STATUS_PENDING,
				'per_page' => -1,
			)
		);
		$jobs    = array();
		foreach ( $actions as $action ) {
			$args   = $action->get_args();
			$jobs[] = array(
				'data' => $args[0],
				'time' => $action->get_schedule()->get_date()->getTimestamp(),
			);
		}
		usort(
			$jobs,
			function ( $a, $b ) {
				return $a['data']['start'] - $b['data']['start'];
			}
		);
		return $jobs;
	}

	/**
	 * The defaults: 1000 orders per call and per scheduled job, read 200 at a time, 20 calls a minute.
	 */
	public function test_defaults() {
		$retriever = new SendOrders();
		$this->assertSame( 1000, $retriever->get_batch_size() );
		$this->assertSame( 1000, $retriever->get_scheduled_page_size() );
		$this->assertSame( 200, SendOrders::READ_PAGE_SIZE );
		$this->assertSame( 3, $retriever->get_schedule_spacing() );
		$this->assertSame(
			array(
				'calls'   => 20,
				'seconds' => 60,
			),
			$retriever->get_rate_limit()
		);
	}

	/**
	 * One call carries a whole batch, while the orders are read a page at a time.
	 */
	public function test_one_call_per_batch_while_reading_small_pages() {
		$ids = $this->create_orders( 5 );
		$this->sizes( 3, 2 );
		$this->rate_limit( 0 );

		$retriever = ( new SendOrders() )->set_rate_limit_mode( SendOrders::RATE_LIMIT_MODE_SEND );
		$retriever->process(
			array(
				'start' => 0,
				'limit' => 10,
			)
		);

		$calls = $this->save_orders_calls();
		$this->assertCount( 2, $calls );
		$this->assertCount( 3, $calls[0]['orders'] );
		$this->assertCount( 2, $calls[1]['orders'] );
		$sent = array_map( 'strval', array_column( array_merge( $calls[0]['orders'], $calls[1]['orders'] ), 'order_no' ) );
		$this->assertSame( $ids, $sent );
		$this->assertSame( array( 2, 2, 2 ), $this->reads );
		$this->assertSame(
			array(
				'read'     => 5,
				'sent'     => 5,
				'deferred' => 0,
			),
			$retriever->get_last_counts()
		);
	}

	/**
	 * A scheduled job that reaches the rate limit schedules the rest for later instead of waiting.
	 */
	public function test_scheduled_job_defers_the_rest_when_the_limit_is_reached() {
		$ids = $this->create_orders( 5 );
		$this->sizes( 3, 10 );
		$this->rate_limit( 1 );

		$exporter = new class() extends SendOrders {
			/**
			 * Seconds it would have waited.
			 *
			 * @var array
			 */
			public $waits = array();

			/**
			 * Record instead of waiting.
			 *
			 * @param int $seconds Seconds.
			 */
			protected function wait_seconds( $seconds ) {
				$this->waits[] = $seconds;
			}
		};
		$exporter->set_rate_limit_mode( SendOrders::RATE_LIMIT_MODE_SCHEDULE );
		$before = time();
		$exporter->process(
			array(
				'start' => 0,
				'limit' => 10,
			)
		);

		$calls = $this->save_orders_calls();
		$this->assertCount( 1, $calls );
		$this->assertCount( 3, $calls[0]['orders'] );
		$this->assertSame( array(), $exporter->waits );
		$this->assertSame(
			array(
				'read'     => 5,
				'sent'     => 3,
				'deferred' => 2,
			),
			$exporter->get_last_counts()
		);

		$jobs = $this->scheduled_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 3, $jobs[0]['data']['start'] );
		$this->assertSame( 7, $jobs[0]['data']['limit'] );
		$this->assertArrayNotHasKey( 'attempt', $jobs[0]['data'] );
		$this->assertGreaterThan( $before, $jobs[0]['time'] );
		$this->assertLessThanOrEqual( time() + 60, $jobs[0]['time'] );

		// The scheduled job sends the two orders that are left once the minute has passed.
		delete_site_transient( $this->rate_limit_key() );
		( new \Newsman\Scheduler\Export\Orders() )->process( $jobs[0]['data'] );
		$calls = $this->save_orders_calls();
		$this->assertCount( 2, $calls );
		$this->assertSame( array_slice( $ids, 3 ), array_map( 'strval', array_column( $calls[1]['orders'], 'order_no' ) ) );
	}

	/**
	 * A call refused by NewsMAN for its rate limit is scheduled again a minute later, and the
	 * other jobs of the account stop calling for that minute.
	 */
	public function test_refusal_by_newsman_schedules_a_retry_a_minute_later() {
		$this->create_orders( 2 );
		$this->refuse_save_orders();

		$before = time();
		( new \Newsman\Scheduler\Export\Orders() )->process(
			array(
				'start' => 0,
				'limit' => 1000,
			)
		);

		$this->assertCount( 1, $this->save_orders_calls() );
		$jobs = $this->scheduled_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 0, $jobs[0]['data']['start'] );
		$this->assertSame( 1, $jobs[0]['data']['attempt'] );
		$this->assertGreaterThanOrEqual( $before + 60, $jobs[0]['time'] );
		$this->assertGreaterThan( 0, ( new SendOrders() )->get_rate_limit_wait() );

		// Another job of the same account in that minute does not call NewsMAN.
		$other = ( new SendOrders() )->set_rate_limit_mode( SendOrders::RATE_LIMIT_MODE_SCHEDULE );
		$other->process(
			array(
				'start' => 0,
				'limit' => 1000,
			)
		);
		$this->assertCount( 1, $this->save_orders_calls() );
		$this->assertSame( 2, $other->get_last_counts()['deferred'] );
	}

	/**
	 * After the last attempt the orders are given up and written to the log, not scheduled forever.
	 */
	public function test_refusals_stop_after_the_last_attempt() {
		$this->create_orders( 2 );
		$this->refuse_save_orders();

		( new \Newsman\Scheduler\Export\Orders() )->process(
			array(
				'start'   => 0,
				'limit'   => 1000,
				'attempt' => SendOrders::RATE_LIMIT_MAX_ATTEMPTS,
			)
		);

		$this->assertCount( 1, $this->save_orders_calls() );
		$this->assertSame( array(), $this->scheduled_jobs() );
	}

	/**
	 * WP-CLI waits for the rate limit and sends everything; it schedules nothing.
	 */
	public function test_cli_waits_instead_of_scheduling() {
		$this->create_orders( 3 );
		$this->sizes( 1, 10 );
		$this->rate_limit( 1 );

		$exporter = new class() extends SendOrders {
			/**
			 * Seconds it would have waited.
			 *
			 * @var array
			 */
			public $waits = array();

			/**
			 * Record instead of waiting.
			 *
			 * @param int $seconds Seconds.
			 */
			protected function wait_seconds( $seconds ) {
				$this->waits[] = $seconds;
			}
		};
		$exporter->set_rate_limit_mode( SendOrders::RATE_LIMIT_MODE_WAIT );
		$exporter->process(
			array(
				'start' => 0,
				'limit' => 10,
			)
		);

		$this->assertCount( 3, $this->save_orders_calls() );
		$this->assertCount( 2, $exporter->waits );
		$this->assertSame( array(), $this->scheduled_jobs() );
		$this->assertSame( 3, $exporter->get_last_counts()['sent'] );
	}

	/**
	 * The order saved at checkout or on a status change (remarketing.saveOrder, one order) is
	 * not held by the rate limit of the bulk export.
	 */
	public function test_single_order_save_is_not_limited() {
		$ids = $this->create_orders( 1 );
		update_option( 'newsman_useremarketing', 'on' );
		update_option( 'newsman_remarketingid', '42-1-abc-def' );
		set_site_transient(
			$this->rate_limit_key(),
			array(
				'calls'         => array(),
				'blocked_until' => time() + 60,
			),
			120
		);

		$start = microtime( true );
		$saved = ( new \Newsman\Scheduler\Order\Status\SaveOrder() )->order_save( (int) $ids[0], 'completed' );

		$this->assertTrue( $saved );
		$this->assertLessThan( 5, microtime( true ) - $start );
		$this->assertSame( array( 'remarketing.saveOrder' ), array_column( $this->calls, 0 ) );
	}

	/**
	 * A full export is split into jobs of the scheduled size that start a few seconds apart.
	 */
	public function test_schedule_all_spaces_the_jobs() {
		$this->create_orders( 5 );
		add_filter(
			'newsman_export_retriever_send_orders_scheduled_page_size',
			function () {
				return 2;
			}
		);

		$before = time();
		( new \Newsman\Scheduler\Export\Orders() )->schedule_all();

		$jobs = $this->scheduled_jobs();
		$this->assertSame( array( 0, 2, 4 ), array_column( array_column( $jobs, 'data' ), 'start' ) );
		$this->assertSame( array( 2, 2, 2 ), array_column( array_column( $jobs, 'data' ), 'limit' ) );
		$this->assertLessThanOrEqual( 1, abs( $jobs[1]['time'] - $jobs[0]['time'] - 3 ) );
		$this->assertLessThanOrEqual( 1, abs( $jobs[2]['time'] - $jobs[0]['time'] - 6 ) );
		$this->assertGreaterThanOrEqual( $before, $jobs[0]['time'] );
		$this->assertSame( array(), $this->save_orders_calls() );
	}

	/**
	 * The recurring pass uses the size of a scheduled job, not the 200 stored in its own arguments.
	 */
	public function test_recurring_pass_uses_the_job_size() {
		$this->create_orders( 3 );
		update_option( 'newsman_remarketingexportorders', 'on' );
		add_filter(
			'newsman_export_retriever_send_orders_scheduled_page_size',
			function () {
				return 2;
			}
		);

		( new \Newsman\Scheduler\Export\Recurring\Orders() )->process_recurring(
			array(
				'limit'        => 200,
				'date_created' => '2000-01-01',
			)
		);

		$jobs = $this->scheduled_jobs();
		$this->assertSame( array( 0, 2 ), array_column( array_column( $jobs, 'data' ), 'start' ) );
		$this->assertSame( array( 2, 2 ), array_column( array_column( $jobs, 'data' ), 'limit' ) );
	}
}
