<?php

namespace App\Libraries;

use RuntimeException;

/** Something went wrong that the user can act on. The message is shown to them. */
class TailorException extends RuntimeException
{
}
