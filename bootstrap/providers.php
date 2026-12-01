<?php

use Barryvdh\DomPDF\ServiceProvider;

return array_values(array_filter([
    // Named here rather than left to package discovery, because
    // bootstrap/cache/packages.php may be cached on deployment. Listed here it
    // works off the lock file alone; if discovery does find it too,
    // Application::register() hands back the instance it already made rather
    // than registering it twice.
    //
    // Guarded, because a provider that is named but not installed takes the
    // whole site down with it.
    class_exists(ServiceProvider::class) ? ServiceProvider::class : null,
]));
