<?php

namespace InternetGuru\LaravelCommon\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

// Its message is written for the visitor, so the error page shows it instead of the status's own text
class ShownHttpException extends HttpException {}
