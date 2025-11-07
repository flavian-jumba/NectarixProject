<?php

if (! function_exists('is_demo_environment')) {
    /**
     * Check if the application is running in demo environment.
     */
    function is_demo_environment(): bool
    {
        return config('app.demo_mode', false);
    }
}
