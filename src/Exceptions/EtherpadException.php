<?php

namespace MichaelOrenda\Etherpad\Exceptions;

use Exception;

/**
 * Class EtherpadException
 *
 * Represents API or communication errors with the Etherpad server.
 */
class EtherpadException extends Exception
{
    /**
     * Create a new EtherpadException instance.
     *
     * @param string $message Error message from API or client
     * @param int $code Optional error code
     * @param Exception|null $previous Previous exception for chaining
     */
    public function __construct(string $message = "Etherpad API Error", int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
