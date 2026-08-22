<?php

declare(strict_types=1);

namespace Modules\Core\Services;

/**
 * Marker base for module services. Business logic that doesn't belong on
 * a model or in a controller lives in a Service; this class exists so
 * shared service conventions (transactions, logging, ...) have one place
 * to land as they emerge, and so `module:make-service` has something to
 * extend by convention.
 */
abstract class Service {}
