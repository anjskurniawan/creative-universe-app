<?php

// Named cold-process probe; never allow its inputs to select the worker DB.
foreach ([['0', 'P1 auth harness opt-in required.'], ['1', 'P1 auth harness requires the assigned fresh worker target.']] as [$optIn, $expected]) {
    putenv('P1_AUTH_HARNESS='.$optIn);
    putenv('P1_FIXTURE_SQLITE=fixture.sqlite');
    try {
        require __DIR__.'/P1AuthBootstrap.php';
        fwrite(STDERR, "P1 guard unexpectedly admitted a negative case.\n");
        exit(1);
    } catch (RuntimeException $error) {
        if ($error->getMessage() !== $expected
            || class_exists(Tests\Support\P1FixtureBootstrap::class, false)
            || class_exists(Illuminate\Routing\Router::class, false)) {
            fwrite(STDERR, "P1 guard failed before-bootstrap invariants.\n");
            exit(1);
        }
    }
}

fwrite(STDOUT, "P1 guard: no opt-in and wrong target rejected before fixture bootstrap.\n");
