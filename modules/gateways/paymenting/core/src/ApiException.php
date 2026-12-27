<?php
/**
 * Error from the Paymenting API (or the network). getErrorCode(): gateway code such as
 * AMOUNT_TOO_LOW, VALIDATION_ERROR, MAINTENANCE, RATE_LIMITED, or NETWORK / BAD_RESPONSE / NO_KEY.
 *
 * @package Paymenting
 */

namespace Paymenting\Core;

class ApiException extends \Exception
{
    /** @var string */
    private $errorCode;
    /** @var int */
    private $httpStatus;
    /** @var array */
    private $validation;

    /**
     * @param string $errorCode
     * @param string $message
     * @param int    $httpStatus
     * @param array  $validation
     */
    public function __construct($errorCode, $message, $httpStatus = 0, array $validation = array())
    {
        parent::__construct($message);
        $this->errorCode  = (string) $errorCode;
        $this->httpStatus = (int) $httpStatus;
        $this->validation = $validation;
    }

    /** @return string */
    public function getErrorCode()
    {
        return $this->errorCode;
    }

    /** @return int */
    public function getHttpStatus()
    {
        return $this->httpStatus;
    }

    /** @return array */
    public function getValidation()
    {
        return $this->validation;
    }

    /** Temporary problem: try again later (keep the order open). */
    public function isTemporary()
    {
        return in_array($this->errorCode, array('NETWORK', 'MAINTENANCE', 'RATE_LIMITED', 'TOO_MANY_REQUESTS', 'TOO_MANY_OPEN_PAYMENTS'), true);
    }
}
