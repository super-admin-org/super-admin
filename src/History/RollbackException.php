<?php

namespace SuperAdmin\Admin\History;

use RuntimeException;

/**
 * A rollback that cannot be done, with a message for the user.
 */
class RollbackException extends RuntimeException {}
