<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $viewCache = trim((string) env('TEST_VIEW_COMPILED', ''));

        $app['config']->set('logging.default', 'errorlog');
        $app['config']->set('cache.default', 'array');

        if ($viewCache !== '') {
            $app['config']->set('view.compiled', $viewCache);
        }

        return $app;
    }
}
