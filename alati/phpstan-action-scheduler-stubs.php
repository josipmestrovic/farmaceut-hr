<?php
/**
 * Stubovi za Action Scheduler. WooCommerce ih učitava u runtimeu,
 * a PHPStan ih inače ne vidi.
 *
 * @package Farmaceut
 */

/**
 * @param string               $hook  Hook.
 * @param array<int,mixed>     $args  Args.
 * @param string               $group Group.
 * @return int|null
 */
function as_next_scheduled_action( $hook, $args = array(), $group = '' ) {
	unset( $hook, $args, $group );
	return null;
}

/**
 * @param int                  $timestamp Timestamp.
 * @param string               $hook      Hook.
 * @param array<int,mixed>     $args      Args.
 * @param string               $group     Group.
 * @return int
 */
function as_schedule_single_action( $timestamp, $hook, $args = array(), $group = '' ) {
	unset( $timestamp, $hook, $args, $group );
	return 0;
}

/**
 * @param int                  $timestamp Timestamp.
 * @param int                  $interval  Interval.
 * @param string               $hook      Hook.
 * @param array<int,mixed>     $args      Args.
 * @param string               $group     Group.
 * @return int
 */
function as_schedule_recurring_action( $timestamp, $interval, $hook, $args = array(), $group = '' ) {
	unset( $timestamp, $interval, $hook, $args, $group );
	return 0;
}
