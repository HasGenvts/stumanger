<?php

namespace App\Exceptions;

use DomainException;

/** 选课被规则拦下：直接展示给学生的原因 */
class EnrollmentBlocked extends DomainException
{
}
