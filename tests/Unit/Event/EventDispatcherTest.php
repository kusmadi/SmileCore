<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Event;

use PHPUnit\Framework\TestCase;
use SmileCore\Container\Container;
use SmileCore\Event\Event;
use SmileCore\Event\EventDispatcher;
use SmileCore\Event\EventSubscriber;
use SmileCore\Exception\SmileException;

final class EventDispatcherTest extends TestCase
{
    protected function tearDown(): void
    {
        Event::forget();
        RecordingListener::$calls = [];
        RecordingSubscriber::$calls = [];
    }

    public function testRunsListenersInRegistrationOrderThenWildcard(): void
    {
        $dispatcher = new EventDispatcher();
        $calls = [];

        $dispatcher->listen(TestEvent::class, static function (TestEvent $event) use (&$calls): void {
            $calls[] = 'first:' . $event->name;
        });
        $dispatcher->listen(TestEvent::class, static function () use (&$calls): void {
            $calls[] = 'second';
        });
        $dispatcher->listen('*', static function () use (&$calls): void {
            $calls[] = 'wildcard';
        });

        $event = $dispatcher->dispatch(new TestEvent('budi'));

        self::assertInstanceOf(TestEvent::class, $event);
        self::assertSame(['first:budi', 'second', 'wildcard'], $calls);
    }

    public function testResolvesInvokableAndMethodListenersThroughTheContainer(): void
    {
        $dispatcher = new EventDispatcher(new Container());

        $dispatcher->listen(TestEvent::class, RecordingListener::class);
        $dispatcher->listen(TestEvent::class, RecordingMethodListener::class . '@handle');
        $dispatcher->listen(TestEvent::class, [RecordingMethodListener::class, 'handle']);

        $dispatcher->dispatch(new TestEvent('sari'));

        self::assertSame(['sari'], RecordingListener::$calls);
        self::assertSame(['sari', 'sari'], RecordingMethodListener::$calls);
    }

    public function testSubscriberRegistersItsListeners(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->subscribe(new RecordingSubscriber());

        $dispatcher->dispatch(new TestEvent('sub'));

        self::assertSame(['sub'], RecordingSubscriber::$calls);
    }

    public function testRecursiveDispatchFailsLoudly(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->listen(TestEvent::class, static function (TestEvent $event) use ($dispatcher): void {
            $dispatcher->dispatch($event);
        });

        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('kedalaman dispatch');

        $dispatcher->dispatch(new TestEvent('loop'));
    }

    public function testFacadeRequiresAConfiguredDispatcher(): void
    {
        $this->expectException(SmileException::class);

        Event::dispatch(new TestEvent('none'));
    }

    public function testFacadeDispatchesOnceConfigured(): void
    {
        $dispatcher = new EventDispatcher();
        $received = [];
        $dispatcher->listen(TestEvent::class, static function (TestEvent $event) use (&$received): void {
            $received[] = $event->name;
        });

        Event::useDispatcher($dispatcher);
        Event::dispatch(new TestEvent('facade'));

        self::assertSame(['facade'], $received);
    }

    public function testHasListenersIncludesWildcard(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->listen('*', static function (): void {
        });

        self::assertTrue($dispatcher->hasListeners(TestEvent::class));
    }
}

final class TestEvent
{
    public function __construct(public readonly string $name)
    {
    }
}

final class RecordingListener
{
    /**
     * @var list<string>
     */
    public static array $calls = [];

    public function __invoke(TestEvent $event): void
    {
        self::$calls[] = $event->name;
    }
}

final class RecordingMethodListener
{
    /**
     * @var list<string>
     */
    public static array $calls = [];

    public function handle(TestEvent $event): void
    {
        self::$calls[] = $event->name;
    }
}

final class RecordingSubscriber implements EventSubscriber
{
    /**
     * @var list<string>
     */
    public static array $calls = [];

    public function subscribe(EventDispatcher $dispatcher): void
    {
        $dispatcher->listen(TestEvent::class, static function (TestEvent $event): void {
            self::$calls[] = $event->name;
        });
    }
}
