<?php
declare(strict_types=1);

namespace Kristos80\Hooks\Tests\Unit;

use ArgumentCountError;
use Kristos80\Hook\Hook;
use Kristos80\Hook\Tests\TestCase;
use Kristos80\Hook\MissingTypeHintException;
use Kristos80\Hook\CircularDependencyException;
use Kristos80\Hook\InvalidPriorityException;

final class HookTest extends TestCase {

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     */
	public function test_filter_executes_in_priority_order(): void {
		$hook = new Hook();

		// Add filter with default priority (10)
		$hook->addFilter("test_filter", function(int $value) {
			if($value === 0) {
				return $value;
			}
			return $value + 1;
		});

		// Add filter with higher priority (9) - should run first
		$hook->addFilter("test_filter", function(int $value) {
			if($value > 0) {
				return $value + 1;
			}
			return $value;
		}, 9);

		$resultZero = $hook->applyFilter("test_filter", 0);
		$this->assertEquals(0, $resultZero);

		$resultOne = $hook->applyFilter("test_filter", 1);
		$this->assertEquals(3, $resultOne);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     */
	public function test_action_executes_callback(): void {
		$hook = new Hook();
		$executed = NULL;

		$hook->addAction("test_action", function() use (&$executed) {
			$executed = "test_action";
		});

		$hook->doAction("test_action");

		$this->assertEquals("test_action", $executed);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     */
	public function test_empty_filter_returns_null_on_empty_arguments(): void {
		$hook = new Hook();
		$result = $hook->applyFilter("nonexistent_filter");

		$this->assertNull($result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_empty_filter_returns_first_argument(): void {
		$hook = new Hook();
		$result = $hook->applyFilter("nonexistent_filter", "1");

		$this->assertEquals("1", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_insufficient_arguments_throws_php_error(): void {
		$hook = new Hook();

		$hook->addFilter("test_with_params", function(int $value, string $mode) {
			return $value;
		});

		$this->expectException(ArgumentCountError::class);
		$hook->applyFilter("test_with_params", 5);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_multiple_callbacks_at_same_priority(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value + 1;
		});

		$hook->addFilter("test_filter", function(int $value) {
			return $value * 2;
		});

		$result = $hook->applyFilter("test_filter", 5);
		// First callback: 5 + 1 = 6
		// Second callback: 6 * 2 = 12
		$this->assertEquals(12, $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_multiple_hook_names(): void {
		$hook = new Hook();
		$counter = 0;

		$hook->addAction([
			"hook_one",
			"hook_two",
			"hook_three",
		], function() use (&$counter) {
			$counter++;
		});

		$hook->doAction("hook_one");
		$hook->doAction("hook_two");
		$hook->doAction("hook_three");

		$this->assertEquals(3, $counter);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_sorted_flag_prevents_repeated_sorting(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value + 1;
		});

		$hook->addFilter("test_filter", function(int $value) {
			return $value + 1;
		}, 5);

		// First call should sort
		$result1 = $hook->applyFilter("test_filter", 0);
		$this->assertEquals(2, $result1);

		// Second call should NOT re-sort (reusing sorted callbacks)
		$result2 = $hook->applyFilter("test_filter", 0);
		$this->assertEquals(2, $result2);

		// Adding new callback(s) should mark as unsorted
		$hook->addFilter("test_filter", function(int $value) {
			return $value + 10;
		}, 9);

		$hook->addFilter("test_filter", function(int $value) {
			return $value * 5;
		}, 6);

		// Should re-sort and include new callback
		$result3 = $hook->applyFilter("test_filter", 0);
		$this->assertEquals(16, $result3);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_first_argument_is_separated_from_other_arguments(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value, int $constant) {
			return $value * $constant;
		}, 10);

		$hook->addFilter("test_filter", function(int $value, int $constant) {
			return $value + $constant;
		}, 1);

		$result = $hook->applyFilter("test_filter", 1, 5);
		$this->assertEquals(30, $result);
	}

	/**
	 * @return void
	 *     * @throws MissingTypeHintException
	 */
	public function test_circular_dependency_exception_is_triggered(): void {
		$hook = new Hook();

		$hook->addAction("test", function() use ($hook) {
			$hook->doAction("test");
		});

		$exception = NULL;
		try {
			$hook->doAction("test");
		} catch(CircularDependencyException $exception) {
		}

		$this->assertInstanceOf(CircularDependencyException::class, $exception);
	}

	/**
	 * @return void
	 *     * @throws MissingTypeHintException
	 */
	public function test_circular_dependency_detected_after_nested_hook_completes(): void {
		$hook = new Hook();
		$callCount = 0;

		$hook->addAction("outer", function() use ($hook, &$callCount) {
			$callCount++;
			// First call nested hook
			$hook->doAction("inner");
			// After inner completes, try to call outer again (should be circular)
			if($callCount === 1) {
				$hook->doAction("outer");
			}
		});

		$hook->addAction("inner", function() {
			// Just completes normally
		});

		$exception = NULL;
		try {
			$hook->doAction("outer");
		} catch(CircularDependencyException $exception) {
		}

		$this->assertInstanceOf(CircularDependencyException::class, $exception);
		// Verify it's the 'outer' hook that's detected as circular, not 'inner'
		$this->assertStringContainsString("'outer'", $exception->getMessage());
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_throws_exception_for_untyped_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function($value) {
			return $value;
		});

		$this->expectException(MissingTypeHintException::class);
		$this->expectExceptionMessage("parameter '\$value' without a type hint");
		$hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_passes_for_typed_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(string $value): string {
			return strtoupper($value);
		});

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("TEST", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_is_not_passed_to_callback(): void {
		$hook = new Hook();
		$receivedArgs = [];

		$hook->addFilter("test_filter", function(string $value, string $extra) use (&$receivedArgs): string {
			$receivedArgs = func_get_args();
			return $value . $extra;
		});

		$result = $hook->applyFilter("test_filter", "hello", "world", requireTypedParameters: TRUE);

		$this->assertEquals("helloworld", $result);
		$this->assertCount(2, $receivedArgs);
		$this->assertEquals([
			"hello",
			"world",
		], $receivedArgs);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_works_with_do_action(): void {
		$hook = new Hook();

		$hook->addAction("test_action", function($value) {
			// Untyped parameter
		});

		$this->expectException(MissingTypeHintException::class);
		$hook->doAction("test_action", "test", requireTypedParameters: TRUE);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_callbacks_work_normally_without_require_typed_parameters(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function($value) {
			return strtoupper($value);
		});

		// Should work fine without requireTypedParameters
		$result = $hook->applyFilter("test_filter", "test");
		$this->assertEquals("TEST", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_with_static_method_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", TypedCallbackHelper::class . "::transform");

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("TEST", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_with_array_callback(): void {
		$hook = new Hook();
		$helper = new TypedCallbackHelper();

		$hook->addFilter("test_filter",
			[
				$helper,
				"instanceTransform",
			]);

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("test_instance", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_multiple_hook_names_with_per_hook_priority(): void {
		$hook = new Hook();

		$hook->addFilter([
			"low_priority",
			"high_priority",
		],
			function(int $value) {
				return $value + 10;
			},
			[
				20,
				1,
			]);

		$hook->addFilter("low_priority", function(int $value) {
			return $value * 2;
		}, 10);

		$hook->addFilter("high_priority", function(int $value) {
			return $value * 2;
		}, 10);

		// low_priority: priority 10 runs first (*2 = 10), then priority 20 (+10 = 20)
		$this->assertEquals(20, $hook->applyFilter("low_priority", 5));

		// high_priority: priority 1 runs first (+10 = 15), then priority 10 (*2 = 30)
		$this->assertEquals(30, $hook->applyFilter("high_priority", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_priority_array_falls_back_to_first_index(): void {
		$hook = new Hook();

		// hook_a gets priority 3, hook_b gets priority 20, hook_c falls back to index 0 = priority 3
		$hook->addFilter([
			"hook_a",
			"hook_b",
			"hook_c",
		], function(int $value) {
			return $value + 100;
		}, [3]);

		$hook->addFilter("hook_c", function(int $value) {
			return $value * 2;
		}, 2);

		$hook->addFilter("hook_c", function(int $value) {
			return $value + 1;
		}, 10);

		$this->assertEquals(111, $hook->applyFilter("hook_c", 5));
	}

	/**
	 * @return void
	 */
	public function test_get_min_priority_returns_null_for_unregistered_hook(): void {
		$hook = new Hook();

		$this->assertNull($hook->getMinPriority("nonexistent"));
	}

	/**
	 * @return void
	 */
	public function test_get_max_priority_returns_null_for_unregistered_hook(): void {
		$hook = new Hook();

		$this->assertNull($hook->getMaxPriority("nonexistent"));
	}

	/**
	 * @return void
	 */
	public function test_get_min_and_max_priority_with_single_priority(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value;
		}, 5);

		$this->assertEquals(5, $hook->getMinPriority("test_filter"));
		$this->assertEquals(5, $hook->getMaxPriority("test_filter"));
	}

	/**
	 * @return void
	 */
	public function test_get_min_and_max_priority_with_multiple_priorities(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value;
		}, 3);

		$hook->addFilter("test_filter", function(int $value) {
			return $value;
		}, 20);

		$hook->addFilter("test_filter", function(int $value) {
			return $value;
		}, 7);

		$this->assertEquals(3, $hook->getMinPriority("test_filter"));
		$this->assertEquals(20, $hook->getMaxPriority("test_filter"));
	}

	/**
	 * @return void
	 */
	public function test_get_min_and_max_priority_are_independent_per_hook(): void {
		$hook = new Hook();

		$hook->addFilter("hook_a", function(int $value) {
			return $value;
		}, 1);

		$hook->addFilter("hook_a", function(int $value) {
			return $value;
		}, 50);

		$hook->addFilter("hook_b", function(int $value) {
			return $value;
		}, 10);

		$hook->addFilter("hook_b", function(int $value) {
			return $value;
		}, 30);

		$this->assertEquals(1, $hook->getMinPriority("hook_a"));
		$this->assertEquals(50, $hook->getMaxPriority("hook_a"));
		$this->assertEquals(10, $hook->getMinPriority("hook_b"));
		$this->assertEquals(30, $hook->getMaxPriority("hook_b"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_first_constant_runs_before_all_other_priorities(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value * 2;
		}, 1);

		$hook->addFilter("test_filter", function(int $value) {
			return $value + 100;
		}, Hook::FIRST);

		// FIRST runs first: 5 + 100 = 105, then priority 1: 105 * 2 = 210
		$this->assertEquals(210, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_last_constant_runs_after_all_other_priorities(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value + 100;
		}, Hook::LAST);

		$hook->addFilter("test_filter", function(int $value) {
			return $value * 2;
		}, 999);

		// Priority 999 runs first: 5 * 2 = 10, then LAST: 10 + 100 = 110
		$this->assertEquals(110, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_first_and_last_constants_together(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value) {
			return $value + 1;
		});

		$hook->addFilter("test_filter", function(int $value) {
			return $value * 3;
		}, Hook::FIRST);

		$hook->addFilter("test_filter", function(int $value) {
			return $value * -1;
		}, Hook::LAST);

		// FIRST: 5 * 3 = 15, default(10): 15 + 1 = 16, LAST: 16 * -1 = -16
		$this->assertEquals(-16, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 */
	public function test_first_and_last_constants_values(): void {
		$this->assertEquals(PHP_INT_MIN, Hook::FIRST);
		$this->assertEquals(PHP_INT_MAX, Hook::LAST);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 *     * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_with_function_string_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", "strtoupper");

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("TEST", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_with_class_string_array_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", [
			TypedCallbackHelper::class,
			"transform",
		]);

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("TEST", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_with_invokable_object_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", new InvokableTypedCallbackHelper());

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("test_invoked", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_reflection_cache_is_reused_across_invocations(): void {
		$hook = new Hook();
		$callCount = 0;

		$callback = function(string $value) use (&$callCount): string {
			$callCount++;
			return $value;
		};

		$hook->addFilter("test_filter", $callback);

		$hook->applyFilter("test_filter", "first", requireTypedParameters: TRUE);
		$hook->applyFilter("test_filter", "second", requireTypedParameters: TRUE);

		$this->assertEquals(2, $callCount);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_string_callback_is_marked_validated_after_passing_validation(): void {
		$hook = new Hook();
		$hook->addFilter("test_filter", "strtoupper");

		$hook->applyFilter("test_filter", "first", requireTypedParameters: TRUE);
		$hook->applyFilter("test_filter", "second", requireTypedParameters: TRUE);

		$prop = new \ReflectionProperty($hook, "validatedStringCallbacks");
		$this->assertTrue($prop->getValue($hook)["strtoupper"]);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_class_method_callback_is_marked_validated_after_passing_validation(): void {
		$hook = new Hook();
		$hook->addFilter("test_filter", [
			TypedCallbackHelper::class,
			"transform",
		]);

		$hook->applyFilter("test_filter", "first", requireTypedParameters: TRUE);
		$hook->applyFilter("test_filter", "second", requireTypedParameters: TRUE);

		$prop = new \ReflectionProperty($hook, "validatedClassMethods");
		$this->assertTrue($prop->getValue($hook)[TypedCallbackHelper::class]["transform"]);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_object_callback_is_marked_validated_after_passing_validation(): void {
		$hook = new Hook();
		$callback = new InvokableTypedCallbackHelper();
		$hook->addFilter("test_filter", $callback);

		$hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);

		$prop = new \ReflectionProperty($hook, "validatedObjects");
		$this->assertTrue($prop->getValue($hook)[spl_object_id($callback)]);
	}


	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_array_callbacks_with_same_method_name_on_different_classes_do_not_share_cache(): void {
		$hook = new Hook();

		$hook->addFilter("hook_typed", [
			TypedCallbackHelper::class,
			"transform",
		]);
		$hook->addFilter("hook_untyped", [
			UntypedCallbackHelper::class,
			"transform",
		]);

		$hook->applyFilter("hook_typed", "test", requireTypedParameters: TRUE);

		$this->expectException(MissingTypeHintException::class);
		$hook->applyFilter("hook_untyped", "test", requireTypedParameters: TRUE);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_array_callbacks_with_different_methods_on_same_class_do_not_share_cache(): void {
		$hook = new Hook();

		$hook->addFilter("hook_typed", [
			MixedCallbackHelper::class,
			"typedTransform",
		]);
		$hook->addFilter("hook_untyped", [
			MixedCallbackHelper::class,
			"untypedTransform",
		]);

		$hook->applyFilter("hook_typed", "test", requireTypedParameters: TRUE);

		$this->expectException(MissingTypeHintException::class);
		$hook->applyFilter("hook_untyped", "test", requireTypedParameters: TRUE);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_require_typed_parameters_throws_for_untyped_string_function(): void {
		$hook = new Hook();
		$hook->addFilter("test_filter",
			"Kristos80\\Hooks\\Tests\\Unit\\hooks_test_untyped_function");

		$this->expectException(MissingTypeHintException::class);
		$hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_string_callback_validation_skipped_when_marked_validated(): void {
		$hook = new Hook();
		$untypedFn = "Kristos80\\Hooks\\Tests\\Unit\\hooks_test_untyped_function";
		$hook->addFilter("test_filter", $untypedFn);

		$prop = new \ReflectionProperty($hook, "validatedStringCallbacks");
		$prop->setValue($hook, [
			$untypedFn => TRUE,
		]);

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("test", $result);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_class_method_callback_validation_skipped_when_marked_validated(): void {
		$hook = new Hook();
		$hook->addFilter("test_filter", [
			MixedCallbackHelper::class,
			"untypedTransform",
		]);

		$prop = new \ReflectionProperty($hook, "validatedClassMethods");
		$prop->setValue($hook, [
			MixedCallbackHelper::class => [
				"untypedTransform" => TRUE,
			],
		]);

		$result = $hook->applyFilter("test_filter", "test", requireTypedParameters: TRUE);
		$this->assertEquals("test", $result);
	}

	/**
	 * @return void
	 * @throws InvalidPriorityException
	 */
	public function test_add_filter_throws_when_priority_is_not_integer(): void {
		$hook = new Hook();

		$this->expectException(InvalidPriorityException::class);
		/** @phpstan-ignore-next-line */
		$hook->addFilter(["a", "b"], fn($v) => $v, [10, "high"]);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_removes_callback_at_default_priority(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback);

		$this->assertTrue($hook->removeFilter("test_filter", $callback));
		$this->assertEquals(5, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_leaves_other_callbacks_in_same_priority(): void {
		$hook = new Hook();

		$removed = function(int $value): int {
			return $value + 1;
		};

		$kept = function(int $value): int {
			return $value * 3;
		};

		$hook->addFilter("test_filter", $removed);
		$hook->addFilter("test_filter", $kept);

		$this->assertTrue($hook->removeFilter("test_filter", $removed));
		// Only the *3 callback survives: 5 * 3 = 15
		$this->assertEquals(15, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_only_targets_the_given_priority(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback, 5);
		$hook->addFilter("test_filter", $callback, 20);

		$this->assertTrue($hook->removeFilter("test_filter", $callback, 5));
		// The priority 20 registration still runs: 5 + 1 = 6
		$this->assertEquals(6, $hook->applyFilter("test_filter", 5));
		$this->assertEquals(20, $hook->getMinPriority("test_filter"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_with_null_priority_removes_every_registration(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback, 5);
		$hook->addFilter("test_filter", $callback, 20);

		$this->assertTrue($hook->removeFilter("test_filter", $callback, null));
		$this->assertEquals(5, $hook->applyFilter("test_filter", 5));
		$this->assertNull($hook->getMinPriority("test_filter"));
	}

	/**
	 * @return void
	 */
	public function test_remove_filter_returns_false_for_unregistered_hook(): void {
		$hook = new Hook();

		$this->assertFalse($hook->removeFilter("nonexistent", fn(int $value): int => $value));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_returns_false_when_priority_does_not_match(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback, 5);

		$this->assertFalse($hook->removeFilter("test_filter", $callback, 10));
		$this->assertEquals(6, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_returns_false_when_callback_does_not_match(): void {
		$hook = new Hook();

		$registered = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $registered);

		$this->assertFalse($hook->removeFilter("test_filter", fn(int $value): int => $value));
		$this->assertEquals(6, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_removes_duplicate_registrations_at_same_priority(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback);
		$hook->addFilter("test_filter", $callback);

		$this->assertTrue($hook->removeFilter("test_filter", $callback));
		$this->assertEquals(5, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_handles_multiple_hook_names_with_per_hook_priority(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter(["hook_a", "hook_b"], $callback, [5, 20]);

		$this->assertTrue($hook->removeFilter(["hook_a", "hook_b"], $callback, [5, 20]));
		$this->assertNull($hook->getMinPriority("hook_a"));
		$this->assertNull($hook->getMinPriority("hook_b"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_priority_array_falls_back_to_first_index(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter(["hook_a", "hook_b"], $callback, [7, 20]);
		$hook->addFilter("hook_c", $callback, 7);
		$hook->addFilter("hook_c", $callback, 99);

		// hook_c has no priority of its own and must fall back to index 0 = priority 7,
		// leaving its priority 99 registration untouched.
		$this->assertTrue($hook->removeFilter(["hook_a", "hook_b", "hook_c"], $callback, [7, 20]));
		$this->assertNull($hook->getMinPriority("hook_a"));
		$this->assertNull($hook->getMinPriority("hook_b"));
		$this->assertEquals(99, $hook->getMinPriority("hook_c"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_remove_filter_drops_internal_state_for_emptied_hook(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback, 20);
		// Dispatch once so the hook is recorded in the sorted-hooks marker set
		$hook->applyFilter("test_filter", 0);

		$this->assertTrue($hook->removeFilter("test_filter", $callback, 20));

		$filters = new \ReflectionProperty($hook, "filters");
		$sortedHooks = new \ReflectionProperty($hook, "sortedHooks");

		$this->assertArrayNotHasKey("test_filter", $filters->getValue($hook));
		$this->assertArrayNotHasKey("test_filter", $sortedHooks->getValue($hook));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 * @throws \ReflectionException
	 */
	public function test_remove_all_filters_drops_internal_state_for_emptied_hook(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 20);
		// Dispatch once so the hook is recorded in the sorted-hooks marker set
		$hook->applyFilter("test_filter", 0);

		$this->assertTrue($hook->removeAllFilters("test_filter", 20));

		$filters = new \ReflectionProperty($hook, "filters");
		$sortedHooks = new \ReflectionProperty($hook, "sortedHooks");

		$this->assertArrayNotHasKey("test_filter", $filters->getValue($hook));
		$this->assertArrayNotHasKey("test_filter", $sortedHooks->getValue($hook));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_honours_explicit_null_inside_priority_array(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("hook_a", $callback, 7);
		$hook->addFilter("hook_b", $callback, 99);

		// hook_a uses priority 7; hook_b's explicit null must not fall back to 7
		$this->assertTrue($hook->removeFilter(["hook_a", "hook_b"], $callback, [7, null]));
		$this->assertNull($hook->getMinPriority("hook_a"));
		$this->assertNull($hook->getMinPriority("hook_b"));
	}

	/**
	 * @return void
	 * @throws InvalidPriorityException
	 */
	public function test_remove_filter_throws_when_priority_is_not_integer_or_null(): void {
		$hook = new Hook();

		$this->expectException(InvalidPriorityException::class);
		$this->expectExceptionMessage("Priority must be an integer or null");
		/** @phpstan-ignore-next-line */
		$hook->removeFilter(["a", "b"], fn(int $value): int => $value, [10, "high"]);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_keeps_hook_registered_while_other_priorities_remain(): void {
		$hook = new Hook();

		$removed = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $removed, 5);
		$hook->addFilter("test_filter", function(int $value): int {
			return $value * 3;
		}, 20);

		$this->assertTrue($hook->removeFilter("test_filter", $removed, 5));
		$this->assertEquals(20, $hook->getMinPriority("test_filter"));
		$this->assertEquals(15, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_resets_sort_state_when_hook_is_emptied(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback, 20);
		// Dispatch once so the hook is marked as sorted
		$hook->applyFilter("test_filter", 0);

		$this->assertTrue($hook->removeFilter("test_filter", $callback, 20));

		// Re-register out of order: a stale sort marker would keep priority 20 first
		$hook->addFilter("test_filter", function(int $value): int {
			return $value * 2;
		}, 20);
		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 3;
		}, 5);

		// Priority 5 must run first: (5 + 3) * 2 = 16
		$this->assertEquals(16, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_matches_array_and_object_callbacks(): void {
		$hook = new Hook();
		$helper = new TypedCallbackHelper();
		$invokable = new InvokableTypedCallbackHelper();

		$hook->addFilter("hook_array", [$helper, "instanceTransform"]);
		$hook->addFilter("hook_static", [TypedCallbackHelper::class, "transform"]);
		$hook->addFilter("hook_string", "strtoupper");
		$hook->addFilter("hook_object", $invokable);

		$this->assertTrue($hook->removeFilter("hook_array", [$helper, "instanceTransform"]));
		$this->assertTrue($hook->removeFilter("hook_static", [TypedCallbackHelper::class, "transform"]));
		$this->assertTrue($hook->removeFilter("hook_string", "strtoupper"));
		$this->assertTrue($hook->removeFilter("hook_object", $invokable));

		$this->assertEquals("test", $hook->applyFilter("hook_array", "test"));
		$this->assertEquals("test", $hook->applyFilter("hook_static", "test"));
		$this->assertEquals("test", $hook->applyFilter("hook_string", "test"));
		$this->assertEquals("test", $hook->applyFilter("hook_object", "test"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_action_removes_registered_action(): void {
		$hook = new Hook();
		$calls = 0;

		$callback = function() use (&$calls): void {
			$calls++;
		};

		$hook->addAction("test_action", $callback);
		$hook->doAction("test_action");

		$this->assertTrue($hook->removeAction("test_action", $callback));

		$hook->doAction("test_action");
		$this->assertEquals(1, $calls);
	}

	/**
	 * @return void
	 */
	public function test_remove_action_returns_false_for_unregistered_hook(): void {
		$hook = new Hook();

		$this->assertFalse($hook->removeAction("nonexistent", function(): void {
		}));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_filter_during_dispatch_applies_to_the_next_dispatch(): void {
		$hook = new Hook();

		$late = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", function(int $value) use ($hook, $late): int {
			$hook->removeFilter("test_filter", $late, 20);

			return $value * 2;
		}, 5);
		$hook->addFilter("test_filter", $late, 20);

		// In-flight dispatch is unaffected: (5 * 2) + 1 = 11
		$this->assertEquals(11, $hook->applyFilter("test_filter", 5));
		// The removal takes effect on the next dispatch: 5 * 2 = 10
		$this->assertEquals(10, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_all_filters_clears_whole_hook(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 5);
		$hook->addFilter("test_filter", function(int $value): int {
			return $value * 3;
		}, 20);

		$this->assertTrue($hook->removeAllFilters("test_filter"));
		$this->assertNull($hook->getMinPriority("test_filter"));
		$this->assertNull($hook->getMaxPriority("test_filter"));
		$this->assertEquals(5, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_all_filters_clears_single_priority(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 5);
		$hook->addFilter("test_filter", function(int $value): int {
			return $value * 3;
		}, 20);

		$this->assertTrue($hook->removeAllFilters("test_filter", 5));
		$this->assertEquals(20, $hook->getMinPriority("test_filter"));
		$this->assertEquals(15, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_all_filters_clearing_last_priority_unregisters_hook(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 20);
		// Dispatch once so the hook is marked as sorted
		$hook->applyFilter("test_filter", 0);

		$this->assertTrue($hook->removeAllFilters("test_filter", 20));
		$this->assertNull($hook->getMinPriority("test_filter"));

		// Re-register out of order: a stale sort marker would keep priority 20 first
		$hook->addFilter("test_filter", function(int $value): int {
			return $value * 2;
		}, 20);
		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 3;
		}, 5);

		// Priority 5 must run first: (5 + 3) * 2 = 16
		$this->assertEquals(16, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 */
	public function test_remove_all_filters_returns_false_for_unregistered_hook(): void {
		$hook = new Hook();

		$this->assertFalse($hook->removeAllFilters("nonexistent"));
		$this->assertFalse($hook->removeAllFilters("nonexistent", 10));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_all_filters_returns_false_when_priority_is_empty(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 5);

		$this->assertFalse($hook->removeAllFilters("test_filter", 10));
		$this->assertEquals(6, $hook->applyFilter("test_filter", 5));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_all_actions_clears_hook(): void {
		$hook = new Hook();
		$calls = 0;

		$hook->addAction("test_action", function() use (&$calls): void {
			$calls++;
		});
		$hook->addAction("test_action", function() use (&$calls): void {
			$calls++;
		}, 20);

		$hook->doAction("test_action");
		$this->assertEquals(2, $calls);

		$this->assertTrue($hook->removeAllActions("test_action"));

		$hook->doAction("test_action");
		$this->assertEquals(2, $calls);
	}

	/**
	 * @return void
	 */
	public function test_has_filter_returns_false_for_unregistered_hook(): void {
		$hook = new Hook();

		$this->assertFalse($hook->hasFilter("nonexistent"));
		$this->assertFalse($hook->hasFilter("nonexistent", fn(int $value): int => $value));
		$this->assertFalse($hook->hasFilter("nonexistent", null, 10));
	}

	/**
	 * @return void
	 */
	public function test_has_filter_detects_any_registered_callback(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 5);

		$this->assertTrue($hook->hasFilter("test_filter"));
	}

	/**
	 * @return void
	 */
	public function test_has_filter_with_priority_only_inspects_that_priority(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		}, 5);

		$this->assertTrue($hook->hasFilter("test_filter", null, 5));
		$this->assertFalse($hook->hasFilter("test_filter", null, 10));
	}

	/**
	 * @return void
	 */
	public function test_has_filter_matches_a_specific_callback_across_priorities(): void {
		$hook = new Hook();

		$registered = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", function(int $value): int {
			return $value * 2;
		}, 5);
		$hook->addFilter("test_filter", $registered, 20);

		$this->assertTrue($hook->hasFilter("test_filter", $registered));
		$this->assertFalse($hook->hasFilter("test_filter", fn(int $value): int => $value));
	}

	/**
	 * @return void
	 */
	public function test_has_filter_matches_a_specific_callback_at_a_specific_priority(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback, 20);

		$this->assertTrue($hook->hasFilter("test_filter", $callback, 20));
		$this->assertFalse($hook->hasFilter("test_filter", $callback, 5));
	}

	/**
	 * @return void
	 */
	public function test_has_filter_reflects_removal(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback);
		$this->assertTrue($hook->hasFilter("test_filter", $callback));

		$hook->removeFilter("test_filter", $callback);
		$this->assertFalse($hook->hasFilter("test_filter", $callback));
		$this->assertFalse($hook->hasFilter("test_filter"));
	}

	/**
	 * @return void
	 */
	public function test_has_action_detects_registered_action(): void {
		$hook = new Hook();

		$callback = function(): void {
		};

		$hook->addAction("test_action", $callback, 5);

		$this->assertTrue($hook->hasAction("test_action"));
		$this->assertTrue($hook->hasAction("test_action", $callback));
		$this->assertTrue($hook->hasAction("test_action", $callback, 5));
		$this->assertFalse($hook->hasAction("test_action", $callback, 10));
		$this->assertFalse($hook->hasAction("other_action"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_did_filter_counts_dispatches(): void {
		$hook = new Hook();

		$hook->addFilter("test_filter", function(int $value): int {
			return $value + 1;
		});

		$this->assertEquals(0, $hook->didFilter("test_filter"));

		$hook->applyFilter("test_filter", 1);
		$this->assertEquals(1, $hook->didFilter("test_filter"));

		$hook->applyFilter("test_filter", 1);
		$hook->applyFilter("test_filter", 1);
		$this->assertEquals(3, $hook->didFilter("test_filter"));
	}

	/**
	 * @return void
	 */
	public function test_did_filter_returns_zero_for_hook_that_never_fired(): void {
		$hook = new Hook();

		$this->assertEquals(0, $hook->didFilter("nonexistent"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_did_filter_counts_dispatches_without_registered_callbacks(): void {
		$hook = new Hook();

		$hook->applyFilter("unlistened", 1);
		$hook->applyFilter("unlistened", 1);

		$this->assertEquals(2, $hook->didFilter("unlistened"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_did_filter_is_tracked_per_hook(): void {
		$hook = new Hook();

		$hook->applyFilter("hook_a", 1);
		$hook->applyFilter("hook_b", 1);
		$hook->applyFilter("hook_b", 1);

		$this->assertEquals(1, $hook->didFilter("hook_a"));
		$this->assertEquals(2, $hook->didFilter("hook_b"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_did_filter_survives_removal_of_callbacks(): void {
		$hook = new Hook();

		$callback = function(int $value): int {
			return $value + 1;
		};

		$hook->addFilter("test_filter", $callback);
		$hook->applyFilter("test_filter", 1);
		$hook->removeFilter("test_filter", $callback);

		$this->assertEquals(1, $hook->didFilter("test_filter"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_did_action_counts_dispatches(): void {
		$hook = new Hook();

		$hook->addAction("test_action", function(): void {
		});

		$hook->doAction("test_action");
		$hook->doAction("test_action");

		$this->assertEquals(2, $hook->didAction("test_action"));
	}

	/**
	 * @return void
	 */
	public function test_current_filter_returns_null_outside_dispatch(): void {
		$hook = new Hook();

		$this->assertNull($hook->currentFilter());
		$this->assertNull($hook->currentAction());
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_current_filter_returns_the_running_hook(): void {
		$hook = new Hook();
		$seen = NULL;

		$hook->addFilter("test_filter", function(int $value) use ($hook, &$seen): int {
			$seen = $hook->currentFilter();

			return $value;
		});

		$hook->applyFilter("test_filter", 1);

		$this->assertEquals("test_filter", $seen);
		// The stack is unwound once the dispatch completes
		$this->assertNull($hook->currentFilter());
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_current_filter_returns_the_innermost_hook_when_nested(): void {
		$hook = new Hook();
		$seen = [];

		$hook->addAction("outer", function() use ($hook, &$seen): void {
			$seen["before_inner"] = $hook->currentAction();
			$hook->doAction("inner");
			$seen["after_inner"] = $hook->currentAction();
		});

		$hook->addAction("inner", function() use ($hook, &$seen): void {
			$seen["inside_inner"] = $hook->currentAction();
		});

		$hook->doAction("outer");

		$this->assertEquals([
			"before_inner" => "outer",
			"inside_inner" => "inner",
			"after_inner" => "outer",
		], $seen);
	}

	/**
	 * @return void
	 */
	public function test_doing_filter_is_false_outside_dispatch(): void {
		$hook = new Hook();

		$this->assertFalse($hook->doingFilter());
		$this->assertFalse($hook->doingFilter("test_filter"));
		$this->assertFalse($hook->doingAction());
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_doing_filter_reports_the_running_hook(): void {
		$hook = new Hook();
		$seen = [];

		$hook->addFilter("test_filter", function(int $value) use ($hook, &$seen): int {
			$seen["any"] = $hook->doingFilter();
			$seen["self"] = $hook->doingFilter("test_filter");
			$seen["other"] = $hook->doingFilter("other_filter");

			return $value;
		});

		$hook->applyFilter("test_filter", 1);

		$this->assertEquals([
			"any" => TRUE,
			"self" => TRUE,
			"other" => FALSE,
		], $seen);
		$this->assertFalse($hook->doingFilter());
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_doing_action_matches_outer_hooks_of_a_nested_dispatch(): void {
		$hook = new Hook();
		$seen = [];

		$hook->addAction("outer", function() use ($hook): void {
			$hook->doAction("inner");
		});

		$hook->addAction("inner", function() use ($hook, &$seen): void {
			$seen["outer"] = $hook->doingAction("outer");
			$seen["inner"] = $hook->doingAction("inner");
			$seen["current"] = $hook->currentAction();
		});

		$hook->doAction("outer");

		// doingAction sees the whole stack, currentAction only its top
		$this->assertEquals([
			"outer" => TRUE,
			"inner" => TRUE,
			"current" => "inner",
		], $seen);
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 * @throws MissingTypeHintException
	 */
	public function test_remove_all_actions_clears_single_priority(): void {
		$hook = new Hook();
		$calls = [];

		$hook->addAction("test_action", function() use (&$calls): void {
			$calls[] = "early";
		}, 5);
		$hook->addAction("test_action", function() use (&$calls): void {
			$calls[] = "late";
		}, 20);

		$this->assertTrue($hook->removeAllActions("test_action", 5));

		$hook->doAction("test_action");
		$this->assertEquals(["late"], $calls);
	}

	/**
	 * Runs $register while capturing E_USER_DEPRECATED notices, so they are asserted
	 * on instead of failing the suite through failOnDeprecation.
	 *
	 * @param callable(): void $register
	 * @return array<int, string> The captured deprecation messages.
	 */
	private function captureDeprecations(callable $register): array {
		$messages = [];
		set_error_handler(function(int $errno, string $errstr) use (&$messages): bool {
			$messages[] = $errstr;
			return true;
		}, E_USER_DEPRECATED);
		try {
			$register();
		} finally {
			restore_error_handler();
		}
		return $messages;
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 */
	public function test_add_filter_with_accepted_args_emits_deprecation_and_still_registers(): void {
		$hook = new Hook();

		$messages = $this->captureDeprecations(function() use ($hook): void {
			$hook->addFilter("deprecated_args", fn(string $v): string => $v . "_ok", 10, 1);
		});

		$this->assertCount(1, $messages);
		$this->assertSame(
			"The \$acceptedArgs parameter of addFilter()/addAction() is ignored and will be removed in the next major version; stop passing it.",
			$messages[0],
		);
		$this->assertSame("x_ok", $hook->applyFilter("deprecated_args", "x"));
	}

	/**
	 * @return void
	 * @throws CircularDependencyException
	 */
	public function test_add_action_with_accepted_args_emits_deprecation_and_still_registers(): void {
		$hook = new Hook();
		$calls = 0;

		$messages = $this->captureDeprecations(function() use ($hook, &$calls): void {
			$hook->addAction("deprecated_args_action", function() use (&$calls): void {
				$calls++;
			}, 10, 2);
		});

		$this->assertCount(1, $messages);
		$hook->doAction("deprecated_args_action");
		$this->assertSame(1, $calls);
	}

	/**
	 * @return void
	 */
	public function test_add_filter_without_accepted_args_emits_no_deprecation(): void {
		$hook = new Hook();

		$messages = $this->captureDeprecations(function() use ($hook): void {
			$hook->addFilter("no_deprecation", fn(string $v): string => $v);
			$hook->addAction("no_deprecation_action", function(): void {});
			$hook->addFilter("explicit_zero", fn(string $v): string => $v, 10, 0);
		});

		$this->assertSame([], $messages);
	}

	/**
	 * Negative values are not the default either, so they must warn too.
	 *
	 * @return void
	 */
	public function test_add_filter_with_negative_accepted_args_emits_deprecation(): void {
		$hook = new Hook();

		$messages = $this->captureDeprecations(function() use ($hook): void {
			$hook->addFilter("negative_args", fn(string $v): string => $v, 10, -1);
		});

		$this->assertCount(1, $messages);
	}
}

class TypedCallbackHelper {

	public static function transform(string $value): string {
		return strtoupper($value);
	}

	public function instanceTransform(string $value): string {
		return $value . "_instance";
	}
}

class InvokableTypedCallbackHelper {

	public function __invoke(string $value): string {
		return $value . "_invoked";
	}
}

class UntypedCallbackHelper {

	public static function transform($value) {
		return $value;
	}
}

function hooks_test_untyped_function($value) {
	return $value;
}

class MixedCallbackHelper {

	public static function typedTransform(string $value): string {
		return strtoupper($value);
	}

	public static function untypedTransform($value) {
		return $value;
	}
}
